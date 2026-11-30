<?php

namespace Tests\Feature;

use App\Models\AsramaKamar;
use App\Models\DiniyahAbsensi;
use App\Models\DiniyahJadwal;
use App\Models\DiniyahMapel;
use App\Models\DiniyahNilai;
use App\Models\DiniyahPeriode;
use App\Models\DiniyahPeriodeLibur;
use App\Models\DiniyahPertemuan;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * MODUL DINIYAH (1 Okt 2026): mata pelajaran, nilai, absensi, rapor berbahasa Arab.
 *
 * Yang dijaga di sini sesuai keputusan Kepala Sekolah:
 *   - Kepala Diniyah menetapkan mapel + guru pengampu (dari daftar guru ATAU manual);
 *   - musyrif/musyrifah mengisi nilai & absensi HANYA untuk kamar binaannya;
 *   - guru pengampu boleh mengoreksi nilai mapel yang diampu;
 *   - absensi per pertemuan → rekap hadir/sakit/izin/alpa masuk rapor otomatis;
 *   - rapor berbahasa Arab dengan terjemahan kecil Indonesia, dan wali murid
 *     hanya melihat rapor anaknya sendiri (tanpa tombol cetak).
 */
class DiniyahTest extends TestCase
{
    use RefreshDatabase;

    // =================================================================
    //  Alat bantu data
    // =================================================================

    private function peran(array $peran = []): void
    {
        foreach (['Super Admin', 'Kepala Diniyah', 'Guru', 'Musyrif', 'Tata Usaha', 'Kepala Sekolah'] as $nama) {
            Role::findOrCreate($nama, 'web');
        }

        foreach ([
            'buka-menu-diniyah', 'kelola-mapel-diniyah', 'kelola-periode-diniyah',
            'nilai-diniyah', 'absensi-diniyah', 'cetak-rapor-diniyah',
        ] as $izin) {
            Permission::findOrCreate($izin, 'web');
        }

        foreach ($peran as $nama => $daftar) {
            Role::findByName($nama, 'web')->syncPermissions($daftar);
        }
    }

    private function kepalaDiniyah(): User
    {
        $u = User::create(['name' => 'Kepala Diniyah', 'email' => 'kadini@test.id', 'password' => bcrypt('rahasia')]);
        $u->assignRole('Kepala Diniyah');

        return $u;
    }

    private function musyrif(string $nama = 'Musyrif Uji', string $email = 'musyrif@test.id'): User
    {
        $u = User::create(['name' => $nama, 'email' => $email, 'password' => bcrypt('rahasia')]);
        $u->assignRole('Musyrif');

        return $u;
    }

    private function guruPengampu(): User
    {
        $u = User::create(['name' => 'Ustadz Pengampu', 'email' => 'pengampu@test.id', 'nipa' => 'YMA. 0912 039', 'password' => bcrypt('rahasia')]);
        $u->assignRole('Guru');

        return $u;
    }

    private function siswa(string $nama, string $kelas = 'X', ?string $namaArab = null, string $jk = 'Laki-laki'): Siswa
    {
        return Siswa::create([
            'nama_lengkap' => $nama,
            'nama_arab' => $namaArab,
            'nisn' => (string) random_int(1000000000, 1999999999),
            'kelas' => $kelas,
            'jk' => $jk,
            'status' => 'Aktif',
            'ttl' => 'Sampit 1 Januari 2010',
        ]);
    }

    private function kamar(User $musyrif, string $namaKamar = 'Bonang', string $kategori = 'putra'): AsramaKamar
    {
        return AsramaKamar::create([
            'nama_kamar' => $namaKamar,
            'kategori' => $kategori,
            'musyrif_id' => $musyrif->id,
            'kapasitas' => 10,
            'status' => 'aktif',
        ]);
    }

    private function periode(): DiniyahPeriode
    {
        return DiniyahPeriode::create([
            'nama' => 'Semester 1 · 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'semester' => 's1',
            'tahun_hijriah' => '1448 هـ',
            'terbuka' => true,
        ]);
    }

    // =================================================================
    //  1. Mata pelajaran ditetapkan Kepala Diniyah
    // =================================================================

    public function test_kepala_diniyah_menetapkan_mapel_dengan_guru_dari_daftar(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'kelola-mapel-diniyah', 'nilai-diniyah', 'cetak-rapor-diniyah']]);
        $guru = $this->guruPengampu();
        $this->siswa('Santri Kelas X');
        $this->siswa('Santri Kelas XI', 'XI');

        $this->actingAs($this->kepalaDiniyah())
            ->post(route('diniyah.mapel.simpan'), [
                'nama' => 'Bahasa Arab — Nahwu',
                'nama_arab' => 'النحو',
                'kelas' => ['X'],
                'guru_id' => $guru->id,
                'jp_pekan' => 2,
            ])
            ->assertRedirect();

        $mapel = DiniyahMapel::first();
        $this->assertNotNull($mapel);
        $this->assertSame('Bahasa Arab — Nahwu', $mapel->nama);
        $this->assertSame('النحو', $mapel->nama_arab);
        $this->assertSame($guru->id, $mapel->guru_id);
        $this->assertSame($guru->name, $mapel->guruTampil());
        $this->assertSame(['X'], $mapel->daftarKelas());

        // Daftar santri ditarik dari kelasnya, bukan diketik ulang.
        $this->assertCount(1, $mapel->santriIds());
    }

    public function test_guru_pengampu_boleh_diketik_manual(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'kelola-mapel-diniyah']]);

        $this->actingAs($this->kepalaDiniyah())
            ->post(route('diniyah.mapel.simpan'), [
                'nama' => 'Fiqih Ibadah',
                'kelas' => ['X', 'XI', 'XII'],
                'guru_nama' => 'Ustadz Abdullah',
                'guru_nipa' => 'YMA. 0001 002',
            ])
            ->assertRedirect();

        $mapel = DiniyahMapel::first();
        $this->assertNull($mapel->guru_id);
        $this->assertSame('Ustadz Abdullah', $mapel->guruTampil());
        $this->assertSame('YMA. 0001 002', $mapel->guruNipaTampil());
        $this->assertSame(['X', 'XI', 'XII'], $mapel->daftarKelas());
    }

    public function test_musyrif_tidak_boleh_menetapkan_mapel(): void
    {
        $this->peran(['Musyrif' => ['buka-menu-diniyah', 'nilai-diniyah', 'absensi-diniyah']]);

        $this->actingAs($this->musyrif())
            ->get(route('diniyah.mapel'))
            ->assertForbidden();
    }

    public function test_mapel_yang_sudah_ada_bisa_disunting(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'kelola-mapel-diniyah']]);
        $kepala = $this->kepalaDiniyah();
        $this->siswa('Santri Kelas Sepuluh', 'X');
        $this->siswa('Santri Kelas Sebelas', 'XI');

        $mapel = DiniyahMapel::create(['nama' => 'Nahwu', 'status' => 'aktif', 'jp_pekan' => 1, 'urutan' => 2]);
        DB::table('diniyah_mapel_kelas')->insert(['mapel_id' => $mapel->id, 'kelas' => 'X']);

        // Menu ubah membuka formulir yang sudah terisi data lama.
        $this->actingAs($kepala)->get(route('diniyah.mapel', ['ubah' => $mapel->id]))
            ->assertOk()
            ->assertSee('Ubah mata pelajaran — Nahwu')
            ->assertSee('value="Nahwu"', false)
            ->assertSee('Simpan perubahan');

        // Tombol ubah tersedia di daftar (desktop & kartu HP).
        $this->actingAs($kepala)->get(route('diniyah.mapel'))
            ->assertOk()
            ->assertSee(route('diniyah.mapel', ['ubah' => $mapel->id]) . '#form-mapel', false);

        $this->actingAs($kepala)->put(route('diniyah.mapel.perbarui', $mapel->id), [
            'nama' => 'Nahwu Shorof',
            'nama_arab' => 'النحو',
            'kelas' => ['X', 'XI'],
            'guru_nama' => 'Ustadz Baru',
            'guru_nipa' => 'YMA. 0001 001',
            'jp_pekan' => 2,
            'urutan' => 5,
            'status' => 'aktif',
        ])->assertRedirect(route('diniyah.mapel'));

        $mapel->refresh();
        $this->assertSame('Nahwu Shorof', $mapel->nama);
        $this->assertSame('النحو', $mapel->nama_arab);
        $this->assertSame(2, $mapel->jp_pekan);
        $this->assertSame(5, $mapel->urutan);
        $this->assertSame(['X', 'XI'], $mapel->daftarKelas());
        $this->assertSame('Ustadz Baru', $mapel->guruTampil());

        // Menyunting tidak boleh diam-diam mengaktifkan kembali mapel nonaktif.
        $mapel->update(['status' => 'nonaktif']);

        $this->actingAs($kepala)->put(route('diniyah.mapel.perbarui', $mapel->id), [
            'nama' => 'Nahwu Shorof',
            'kelas' => ['X'],
            'status' => 'nonaktif',
        ])->assertRedirect();

        $this->assertSame('nonaktif', $mapel->fresh()->status);
    }

    // =================================================================
    //  2. Nilai: musyrif mengisi, guru pengampu mengoreksi
    // =================================================================

    public function test_musyrif_hanya_menilai_santri_kamar_binaannya(): void
    {
        $this->peran(['Musyrif' => ['buka-menu-diniyah', 'nilai-diniyah', 'absensi-diniyah']]);
        $musyrif = $this->musyrif();
        $kamar = $this->kamar($musyrif);
        $periode = $this->periode();

        $milikSendiri = $this->siswa('Santri Binaan Saya', 'X');
        $orangLain = $this->siswa('Santri Kamar Lain', 'X');

        DB::table('asrama_members')->insert([
            ['kamar_id' => $kamar->id, 'student_id' => $milikSendiri->id, 'tanggal_masuk' => now()->toDateString()],
        ]);

        $mapel = DiniyahMapel::create(['nama' => 'Nahwu', 'status' => 'aktif', 'urutan' => 1]);
        DB::table('diniyah_mapel_kelas')->insert(['mapel_id' => $mapel->id, 'kelas' => 'X']);

        $this->actingAs($musyrif)
            ->post(route('diniyah.nilai.simpan'), [
                'periode_id' => $periode->id,
                'mapel_id' => $mapel->id,
                'nilai' => [$milikSendiri->id => 88, $orangLain->id => 95],
            ])
            ->assertRedirect();

        // Nilai santri binaan tersimpan…
        $this->assertDatabaseHas('diniyah_nilai', ['siswa_id' => $milikSendiri->id, 'nilai' => 88, 'penilai_id' => $musyrif->id]);
        // …nilai santri kamar lain DIABAIKAN.
        $this->assertDatabaseMissing('diniyah_nilai', ['siswa_id' => $orangLain->id]);

        // Halaman nilai hanya memuat santri binaannya.
        $this->actingAs($musyrif)->get(route('diniyah.nilai', ['mapel' => $mapel->id]))
            ->assertOk()
            ->assertSee('Santri Binaan Saya')
            ->assertDontSee('Santri Kamar Lain');
    }

    public function test_guru_pengampu_mengoreksi_nilai_dan_tercatat(): void
    {
        $this->peran(['Guru' => ['buka-menu-diniyah', 'nilai-diniyah']]);
        $guru = $this->guruPengampu();
        $periode = $this->periode();
        $santri = $this->siswa('Santri Dinilai', 'X');

        $mapel = DiniyahMapel::create(['nama' => 'Nahwu', 'status' => 'aktif', 'guru_id' => $guru->id]);
        DB::table('diniyah_mapel_kelas')->insert(['mapel_id' => $mapel->id, 'kelas' => 'X']);

        $this->actingAs($guru)
            ->post(route('diniyah.nilai.simpan'), [
                'periode_id' => $periode->id,
                'mapel_id' => $mapel->id,
                'nilai' => [$santri->id => 91],
                'catatan' => [$santri->id => 'Perlu latihan i\'rab'],
            ])
            ->assertRedirect();

        $baris = DiniyahNilai::first();
        $this->assertSame(91, $baris->nilai);
        $this->assertSame($guru->id, $baris->dikoreksi_oleh);
        $this->assertNotNull($baris->dikoreksi_pada);
        $this->assertSame('Perlu latihan i\'rab', $baris->catatan);
    }

    // =================================================================
    //  3. Absensi per pertemuan → rekap otomatis
    // =================================================================

    public function test_absensi_pertemuan_dan_rekap_masuk_rapor(): void
    {
        $this->peran(['Musyrif' => ['buka-menu-diniyah', 'nilai-diniyah', 'absensi-diniyah']]);
        $musyrif = $this->musyrif();
        $kamar = $this->kamar($musyrif);
        $periode = $this->periode();

        $santri = $this->siswa('Santri Absensi', 'X');
        DB::table('asrama_members')->insert(['kamar_id' => $kamar->id, 'student_id' => $santri->id, 'tanggal_masuk' => now()->toDateString()]);

        $mapel = DiniyahMapel::create(['nama' => 'Nahwu', 'status' => 'aktif']);
        DB::table('diniyah_mapel_kelas')->insert(['mapel_id' => $mapel->id, 'kelas' => 'X']);

        // catat pertemuan
        $this->actingAs($musyrif)
            ->post(route('diniyah.absensi.pertemuan'), [
                'mapel_id' => $mapel->id,
                'tanggal' => now()->toDateString(),
                'jam_ke' => 3,
                'materi' => 'Bab Isim & Fi\'il',
            ])
            ->assertRedirect();

        $pertemuan = DiniyahPertemuan::first();
        $this->assertNotNull($pertemuan);
        $this->assertSame('Bab Isim & Fi\'il', $pertemuan->materi);

        // isi kehadiran
        $this->actingAs($musyrif)
            ->post(route('diniyah.absensi.simpan'), [
                'pertemuan_id' => $pertemuan->id,
                'status' => [$santri->id => 'sakit'],
                'keterangan' => [$santri->id => 'demam'],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('diniyah_absensi', ['siswa_id' => $santri->id, 'status' => 'sakit', 'keterangan' => 'demam']);

        // rekap terhitung otomatis
        $rekap = DiniyahAbsensi::rekapSiswa($santri->id, $periode->id);
        $this->assertSame(1, $rekap['sakit']);
        $this->assertSame(1, $rekap['total']);

        // pertemuan sama tidak dibuat dua kali (unique mapel+tanggal+jam)
        $this->actingAs($musyrif)->post(route('diniyah.absensi.pertemuan'), [
            'mapel_id' => $mapel->id,
            'tanggal' => now()->toDateString(),
            'jam_ke' => 3,
            'materi' => 'ulangan',
        ]);
        $this->assertSame(1, DiniyahPertemuan::count());
    }

    // =================================================================
    //  4. Rapor berbahasa Arab + terjemahan kecil
    // =================================================================

    public function test_rapor_diniyah_berbahasa_arab_dengan_terjemahan_dan_rekap(): void
    {
        $this->peran(['Super Admin' => ['buka-menu-diniyah', 'cetak-rapor-diniyah']]);
        $periode = $this->periode();
        $santri = $this->siswa('Ahmad Dahlan', 'X', 'أحمد دحلان');

        $mapel = DiniyahMapel::create(['nama' => 'Bahasa Arab — Nahwu', 'nama_arab' => 'النحو', 'status' => 'aktif', 'urutan' => 1]);
        DB::table('diniyah_mapel_kelas')->insert(['mapel_id' => $mapel->id, 'kelas' => 'X']);

        DiniyahNilai::create([
            'periode_id' => $periode->id, 'mapel_id' => $mapel->id, 'siswa_id' => $santri->id,
            'nilai' => 88, 'catatan' => 'Aktif bertanya',
        ]);

        $pertemuan = DiniyahPertemuan::create([
            'periode_id' => $periode->id, 'mapel_id' => $mapel->id,
            'tanggal' => now()->toDateString(), 'jam_ke' => 1,
        ]);
        DiniyahAbsensi::create(['pertemuan_id' => $pertemuan->id, 'siswa_id' => $santri->id, 'status' => 'izin']);

        $superAdmin = User::create(['name' => 'Super Admin', 'email' => 'sa@test.id', 'password' => bcrypt('rahasia')]);
        $superAdmin->assignRole('Super Admin');

        $jawaban = $this->actingAs($superAdmin)->get(route('diniyah.rapor.cetak', ['siswa' => $santri->id]));

        $jawaban->assertOk()
            ->assertSee('كشف الدرجات', false)          // judul Arab
            ->assertSee('النحو', false)                // nama mapel Arab
            ->assertSee('المادة الدراسية', false)      // label Arab
            ->assertSee('Mata pelajaran')              // terjemahan kecil Indonesia
            ->assertSee('أحمد دحلان', false)           // transliterasi nama
            ->assertSee('Ahmad Dahlan')                // nama latin
            ->assertSee('سجلّ الحضور والغياب', false)  // rekap kehadiran
            ->assertSee('الحصول في الدراسة', false)     // judul bagian 1 (hasil belajar)
            ->assertSee('<span class="nomor">أ</span>', false)   // penanda bagian: abjad dalam kotak kecil
            ->assertSee('<span class="nomor">ب</span>', false)
            ->assertSee('Izin')

            // Tanpa kop sekolah & tanpa tanda tangan Kepala Sekolah / wali santri:
            // cukup Kepala Kulliyyat Diiniyyah.
            ->assertDontSee('Kepala Sekolah')
            ->assertDontSee('Wali santri')
            ->assertDontSee('Catatan guru')
            ->assertDontSee('Catatan pembina')
            ->assertDontSee('Terisi')
            ->assertDontSee('Dihasilkan otomatis')
            ->assertSee('Kepala Kulliyyat Diiniyyah');

        // Nilai & predikat + rekap hadir dihitung dari absensi.
        // Angka rapor memakai angka Hindi (٨٨ = 88), bukan angka Latin.
        $this->assertStringContainsString('٨٨', $jawaban->getContent());
        $this->assertStringNotContainsString('>88<', $jawaban->getContent());
        $this->assertStringContainsString('جَيِّد جِدًّا', $jawaban->getContent());

        // NISN & tahun ajaran juga angka Hindi (tidak ada deret angka Latin di isi rapor).
        $this->assertDoesNotMatchRegularExpression('/>[0-9]{4,}</', $jawaban->getContent());
    }

    public function test_wali_murid_melihat_rapor_diniyah_anaknya_tanpa_tombol_cetak(): void
    {
        $periode = $this->periode();
        $anak = $this->siswa('Ahmad Dahlan', 'X', 'أحمد دحلان');
        $anak->update(['nisn' => '0093905443']);
        $lain = $this->siswa('Zulfa Anak Lain', 'X');

        $mapel = DiniyahMapel::create(['nama' => 'Bahasa Arab — Nahwu', 'nama_arab' => 'النحو', 'status' => 'aktif']);
        DB::table('diniyah_mapel_kelas')->insert(['mapel_id' => $mapel->id, 'kelas' => 'X']);

        DiniyahNilai::create(['periode_id' => $periode->id, 'mapel_id' => $mapel->id, 'siswa_id' => $anak->id, 'nilai' => 90]);

        $this->post('/ortu/masuk', ['nisn' => '0093905443', 'sandi' => '01012010'])
            ->assertRedirect(route('ortu.dasbor'));

        $this->get(route('ortu.rapor.diniyah'))
            ->assertOk()
            ->assertSee('Ahmad Dahlan')
            ->assertDontSee('Zulfa Anak Lain')
            ->assertSee('كشف الدرجات', false)          // tetap berbahasa Arab
            ->assertDontSee('window.print()')          // wali murid tidak bisa mencetak
            ->assertSee('Untuk dilihat saja');
    }

    public function test_halaman_diniyah_terbuka_untuk_kepala_diniyah(): void
    {
        $this->peran([
            'Kepala Diniyah' => ['buka-menu-diniyah', 'kelola-mapel-diniyah', 'kelola-periode-diniyah', 'nilai-diniyah', 'absensi-diniyah', 'cetak-rapor-diniyah'],
        ]);
        $kepala = $this->kepalaDiniyah();
        $this->periode();
        $this->siswa('Santri Kelas X', 'X');

        foreach ([
            route('diniyah.mapel'),
            route('diniyah.nilai'),
            route('diniyah.absensi'),
            route('diniyah.periode'),
            route('diniyah.rapor'),
        ] as $jalur) {
            $this->actingAs($kepala)->get($jalur)->assertOk();
        }
    }

    public function test_tanpa_izin_tidak_bisa_membuka_modul_diniyah(): void
    {
        $this->peran(['Guru' => ['buka-menu-diniyah']]);
        $guru = $this->guruPengampu();

        // Punya izin masuk menu, tapi belum punya izin menetapkan mapel.
        $this->actingAs($guru)->get(route('diniyah.mapel'))->assertForbidden();
        $this->actingAs($guru)->get(route('diniyah.nilai'))->assertForbidden();
        $this->actingAs($guru)->get(route('diniyah.rapor'))->assertOk();

        // Tanpa izin sama sekali: tidak bisa membuka apa pun.
        $orangLuas = User::create(['name' => 'Tanpa Izin', 'email' => 'kosong@test.id', 'password' => bcrypt('rahasia')]);
        $this->actingAs($orangLuas)->get(route('diniyah.rapor'))->assertForbidden();
    }

    // =================================================================
    //  5. Periode
    // =================================================================

    public function test_hanya_satu_periode_terbuka(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'kelola-periode-diniyah']]);
        $kepala = $this->kepalaDiniyah();

        $satu = DiniyahPeriode::create(['nama' => 'Semester 2', 'semester' => 's2', 'terbuka' => true]);
        $dua = DiniyahPeriode::create(['nama' => 'Semester 1', 'semester' => 's1', 'terbuka' => false]);

        $this->actingAs($kepala)->patch(route('diniyah.periode.buka', $dua->id))->assertRedirect();

        $this->assertFalse($satu->fresh()->terbuka);
        $this->assertTrue($dua->fresh()->terbuka);
        $this->assertSame($dua->id, DiniyahPeriode::terbukaSekarang()->id);
    }

    // =================================================================
    //  6. Rekap semester: seluruh absensi, pertemuan terlewat, koreksi
    // =================================================================

    /** Menyiapkan periode + mapel kelas X + pertemuan; mengembalikan [periode, mapel, santri...]. */
    private function bahanRekap(int $jumlahSantri = 2, int $jumlahPertemuan = 2): array
    {
        $periode = $this->periode();
        $mapel = DiniyahMapel::create(['nama' => 'Nahwu', 'status' => 'aktif', 'urutan' => 1]);
        DB::table('diniyah_mapel_kelas')->insert(['mapel_id' => $mapel->id, 'kelas' => 'X']);

        $santri = [];

        for ($i = 1; $i <= $jumlahSantri; $i++) {
            $santri[] = $this->siswa('Santri Rekap ' . $i, 'X');
        }

        $pertemuan = [];

        for ($i = 1; $i <= $jumlahPertemuan; $i++) {
            $pertemuan[] = DiniyahPertemuan::create([
                'periode_id' => $periode->id,
                'mapel_id' => $mapel->id,
                'tanggal' => now()->subDays($i)->toDateString(),
                'jam_ke' => $i,
                'materi' => 'Materi ke-' . $i,
            ]);
        }

        return [$periode, $mapel, $santri, $pertemuan];
    }

    public function test_rekap_semester_menampilkan_semua_pertemuan_dan_yang_belum_lengkap(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'absensi-diniyah']]);
        [$periode, $mapel, $santri, $pertemuan] = $this->bahanRekap(2, 2);

        // Pertemuan 1 lengkap, pertemuan 2 belum diisi sama sekali.
        foreach ($santri as $s) {
            DiniyahAbsensi::create(['pertemuan_id' => $pertemuan[0]->id, 'siswa_id' => $s->id, 'status' => 'hadir']);
        }

        $jawaban = $this->actingAs($this->kepalaDiniyah())->get(route('diniyah.absensi.rekap'));

        $jawaban->assertOk()
            ->assertSee('Rekap Absensi Diniyah')
            ->assertSee($pertemuan[1]->tanggal->format('d/m/Y'))
            ->assertDontSee($pertemuan[0]->tanggal->format('d/m/Y'))
            ->assertSee('Belum lengkap')
            ->assertSee('Santri Rekap 1');

        // Angka ringkasan: pertemuan tercatat 2, satu pertemuan belum lengkap.
        $isi = $jawaban->getContent();
        $this->assertStringContainsString('Belum lengkap', $isi);
    }

    public function test_pertemuan_belum_diisi_tidak_dihitung_alpa(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'absensi-diniyah']]);
        [$periode, $mapel, $santri, $pertemuan] = $this->bahanRekap(1, 2);

        DiniyahAbsensi::create(['pertemuan_id' => $pertemuan[0]->id, 'siswa_id' => $santri[0]->id, 'status' => 'hadir']);

        // Hanya baris yang benar-benar disimpan; tidak ada alpa otomatis.
        $this->assertDatabaseCount('diniyah_absensi', 1);
        $this->assertDatabaseMissing('diniyah_absensi', ['siswa_id' => $santri[0]->id, 'status' => 'alpa']);

        $rekap = DiniyahAbsensi::rekapSiswa($santri[0]->id, $periode->id);
        $this->assertSame(1, $rekap['total']);
        $this->assertSame(0, $rekap['alpa']);

        // Di halaman rekap santri itu tampil "1 dari 2" sebagai belum diisi.
        $this->actingAs($this->kepalaDiniyah())->get(route('diniyah.absensi.rekap'))
            ->assertOk()
            ->assertSee('1 dari 2');
    }

    public function test_musyrif_hanya_melihat_santri_binaan_di_rekap(): void
    {
        $this->peran(['Musyrif' => ['buka-menu-diniyah', 'absensi-diniyah']]);
        $musyrif = $this->musyrif();
        $kamar = $this->kamar($musyrif);
        $periode = $this->periode();

        $binaan = $this->siswa('Santri Binaan Saya', 'X');
        $lain = $this->siswa('Santri Kamar Lain', 'X');

        DB::table('asrama_members')->insert([
            ['kamar_id' => $kamar->id, 'student_id' => $binaan->id, 'tanggal_masuk' => now()->toDateString()],
        ]);

        $mapel = DiniyahMapel::create(['nama' => 'Nahwu', 'status' => 'aktif']);
        DB::table('diniyah_mapel_kelas')->insert(['mapel_id' => $mapel->id, 'kelas' => 'X']);

        DiniyahPertemuan::create([
            'periode_id' => $periode->id,
            'mapel_id' => $mapel->id,
            'tanggal' => now()->toDateString(),
            'jam_ke' => 1,
        ]);

        $this->actingAs($musyrif)->get(route('diniyah.absensi.rekap'))
            ->assertOk()
            ->assertSee('Santri Binaan Saya')
            ->assertDontSee('Santri Kamar Lain');

        // Rincian santri di luar kamar binaan ditolak.
        $this->actingAs($musyrif)->get(route('diniyah.absensi.rekap.siswa', $lain->id))
            ->assertForbidden();
    }

    public function test_koreksi_status_dan_hapus_catatan_dari_halaman_rekap_santri(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'absensi-diniyah']]);
        [$periode, $mapel, $santri, $pertemuan] = $this->bahanRekap(1, 2);

        $catatan = DiniyahAbsensi::create([
            'pertemuan_id' => $pertemuan[0]->id,
            'siswa_id' => $santri[0]->id,
            'status' => 'alpa',
        ]);

        $kepala = $this->kepalaDiniyah();

        $this->actingAs($kepala)
            ->get(route('diniyah.absensi.rekap.siswa', $santri[0]->id))
            ->assertOk()
            ->assertSee('Rincian per pertemuan')
            ->assertSee('belum diisi');

        // Salah input: alpa → seharusnya sakit, sekaligus isi pertemuan kedua.
        $this->actingAs($kepala)
            ->post(route('diniyah.absensi.rekap.simpan', $santri[0]->id), [
                'status' => [
                    $pertemuan[0]->id => 'sakit',
                    $pertemuan[1]->id => 'hadir',
                ],
                'keterangan' => [
                    $pertemuan[0]->id => 'demam',
                ],
            ])
            ->assertRedirect();

        $this->assertSame('sakit', $catatan->fresh()->status);
        $this->assertSame('demam', $catatan->fresh()->keterangan);
        $this->assertDatabaseHas('diniyah_absensi', ['pertemuan_id' => $pertemuan[1]->id, 'siswa_id' => $santri[0]->id, 'status' => 'hadir']);

        // Catatan yang salah bisa dikosongkan (kembali "belum diisi").
        $this->actingAs($kepala)
            ->post(route('diniyah.absensi.rekap.simpan', $santri[0]->id), [
                'status' => [$pertemuan[0]->id => ''],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('diniyah_absensi', ['pertemuan_id' => $pertemuan[0]->id, 'siswa_id' => $santri[0]->id]);
        $this->assertDatabaseCount('diniyah_absensi', 1);
    }

    public function test_isi_cepat_melengkapi_tanpa_menimpa_dan_tanpa_duplikat(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'absensi-diniyah']]);
        [$periode, $mapel, $santri, $pertemuan] = $this->bahanRekap(2, 1);

        // Satu santri sudah tercatat alpa — jangan ditimpa menjadi hadir.
        DiniyahAbsensi::create(['pertemuan_id' => $pertemuan[0]->id, 'siswa_id' => $santri[0]->id, 'status' => 'alpa']);

        $kepala = $this->kepalaDiniyah();

        $this->actingAs($kepala)->post(route('diniyah.absensi.lengkapi'), [
            'pertemuan_id' => $pertemuan[0]->id,
            'status' => 'hadir',
        ])->assertRedirect();

        $this->assertDatabaseCount('diniyah_absensi', 2);
        $this->assertDatabaseHas('diniyah_absensi', ['siswa_id' => $santri[0]->id, 'status' => 'alpa']);
        $this->assertDatabaseHas('diniyah_absensi', ['siswa_id' => $santri[1]->id, 'status' => 'hadir']);

        // Ditekan lagi: tidak menambah baris kembar.
        $this->actingAs($kepala)->post(route('diniyah.absensi.lengkapi'), [
            'pertemuan_id' => $pertemuan[0]->id,
            'status' => 'hadir',
        ])->assertRedirect();

        $this->assertDatabaseCount('diniyah_absensi', 2);
    }

    public function test_ekspor_rekap_csv(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'absensi-diniyah']]);
        [$periode, $mapel, $santri, $pertemuan] = $this->bahanRekap(1, 1);

        DiniyahAbsensi::create(['pertemuan_id' => $pertemuan[0]->id, 'siswa_id' => $santri[0]->id, 'status' => 'izin']);

        $jawaban = $this->actingAs($this->kepalaDiniyah())->get(route('diniyah.absensi.rekap.ekspor'));

        $jawaban->assertOk();
        $this->assertStringContainsString('text/csv', (string) $jawaban->headers->get('Content-Type'));

        $isi = $jawaban->getContent();
        $this->assertStringContainsString('Nama santri,Kelas,Hadir,Sakit,Izin,Alpa', $isi);
        $this->assertStringContainsString('Santri Rekap 1', $isi);
        $this->assertStringContainsString(',0,0,1,0', $isi); // hadir 0, sakit 0, izin 1, alpa 0
    }

    public function test_tanpa_izin_absensi_tidak_bisa_membuka_rekap(): void
    {
        $this->peran(['Guru' => ['buka-menu-diniyah']]);
        $guru = $this->guruPengampu();
        $this->periode();

        $this->actingAs($guru)->get(route('diniyah.absensi.rekap'))->assertForbidden();
    }

    // =================================================================
    //  7. Kalender semester + jadwal mingguan → target & pertemuan nyata
    // =================================================================

    /** Periode dua pekan mulai Senin pekan ini, dengan satu hari libur. */
    private function periodeDuaPekan(): array
    {
        $mulai = now()->startOfWeek();
        $selesai = $mulai->copy()->addDays(13);

        $periode = DiniyahPeriode::create([
            'nama'            => 'Semester Uji Kalender',
            'semester'        => 's1',
            'tahun_ajaran'    => '2026/2027',
            'terbuka'         => true,
            'tanggal_mulai'   => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
        ]);

        $libur = DiniyahPeriodeLibur::create([
            'periode_id' => $periode->id,
            'tanggal'    => $mulai->copy()->addDays(7)->toDateString(), // Senin pekan ke-2
            'keterangan' => 'libur uji',
        ]);

        return [$periode, $mulai, $selesai, $libur];
    }

    public function test_target_pertemuan_dihitung_dari_jadwal_dan_kalender(): void
    {
        [$periode, $mulai] = $this->periodeDuaPekan();

        $berjadwal = DiniyahMapel::create(['nama' => 'Nahwu', 'status' => 'aktif']);
        DiniyahJadwal::create(['mapel_id' => $berjadwal->id, 'hari' => 1, 'jam_ke' => 1]); // Senin
        DiniyahJadwal::create(['mapel_id' => $berjadwal->id, 'hari' => 3, 'jam_ke' => 2]); // Rabu

        // Senin pekan 1, Rabu pekan 1, Senin pekan 2 (LIBUR), Rabu pekan 2 = 3.
        $this->assertSame(3, $periode->targetPertemuan($berjadwal));
        $this->assertSame(2, $periode->pekanEfektif());
        $this->assertSame(13, count($periode->tanggalEfektif()));

        // Mapel tanpa jadwal = target 0: sistem tidak menebak, jadwal diisi dulu.
        $tanpaJadwal = DiniyahMapel::create(['nama' => 'Fiqih', 'status' => 'aktif', 'jp_pekan' => 2]);
        $this->assertSame(0, $periode->targetPertemuan($tanpaJadwal));

        // Tanpa kalender, target 0 (tidak menebak).
        $polos = DiniyahPeriode::create(['nama' => 'Tanpa Kalender', 'semester' => 's2']);
        $this->assertFalse($polos->punyaKalender());
        $this->assertSame(0, $polos->targetPertemuan($berjadwal));
    }

    public function test_susun_pertemuan_dari_jadwal_melewati_libur_dan_aman_diulang(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'kelola-mapel-diniyah', 'absensi-diniyah']]);
        $kepala = $this->kepalaDiniyah();
        [$periode, $mulai] = $this->periodeDuaPekan();

        $mapel = DiniyahMapel::create(['nama' => 'Nahwu', 'status' => 'aktif']);
        DB::table('diniyah_mapel_kelas')->insert(['mapel_id' => $mapel->id, 'kelas' => 'X']);

        $this->actingAs($kepala)->post(route('diniyah.jadwal.simpan'), [
            'mapel_id' => $mapel->id, 'hari' => 1, 'jam_ke' => 1,
        ])->assertRedirect();

        $this->actingAs($kepala)->post(route('diniyah.jadwal.simpan'), [
            'mapel_id' => $mapel->id, 'hari' => 3, 'jam_ke' => 2,
        ])->assertRedirect();

        // JP/pekan mengikuti jumlah slot.
        $this->assertSame(2, $mapel->fresh()->jp_pekan);

        $this->actingAs($kepala)->post(route('diniyah.jadwal.susun'), ['periode' => $periode->id])
            ->assertRedirect(route('diniyah.jadwal'));

        $this->assertSame(3, DiniyahPertemuan::where('periode_id', $periode->id)->count());
        // Senin pekan kedua libur → tidak dibuat.
        $this->assertDatabaseMissing('diniyah_pertemuan', [
            'mapel_id' => $mapel->id,
            'tanggal'  => $mulai->copy()->addDays(7)->toDateString(),
        ]);
        $this->assertNotNull(DiniyahPertemuan::where('periode_id', $periode->id)->first()->jadwal_id);

        // Dijalankan lagi: tidak menambah baris kembar.
        $this->actingAs($kepala)->post(route('diniyah.jadwal.susun'), ['periode' => $periode->id])
            ->assertRedirect();
        $this->assertSame(3, DiniyahPertemuan::where('periode_id', $periode->id)->count());

        // Pertemuan yang sudah berisi absensi tidak disentuh.
        $pertemuan = DiniyahPertemuan::where('periode_id', $periode->id)->first();
        $santri = $this->siswa('Santri Kalender', 'X');
        DiniyahAbsensi::create(['pertemuan_id' => $pertemuan->id, 'siswa_id' => $santri->id, 'status' => 'izin']);

        $this->actingAs($kepala)->post(route('diniyah.jadwal.susun'), ['periode' => $periode->id]);
        $this->assertDatabaseHas('diniyah_absensi', ['pertemuan_id' => $pertemuan->id, 'siswa_id' => $santri->id, 'status' => 'izin']);
    }

    public function test_susun_pertemuan_ditolak_bila_kalender_kosong(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'kelola-mapel-diniyah', 'absensi-diniyah']]);
        $kepala = $this->kepalaDiniyah();
        $periode = DiniyahPeriode::create(['nama' => 'Tanpa Kalender', 'semester' => 's2', 'terbuka' => true]);
        DiniyahMapel::create(['nama' => 'Nahwu', 'status' => 'aktif']);

        $this->actingAs($kepala)->post(route('diniyah.jadwal.susun'), ['periode' => $periode->id])
            ->assertSessionHas('error');

        $this->assertSame(0, DiniyahPertemuan::count());
    }

    public function test_pertemuan_mendatang_tidak_dihitung_belum_diisi(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'absensi-diniyah']]);
        [$periode, $mapel, $santri, $pertemuan] = $this->bahanRekap(1, 1);

        // Pertemuan kemarin sudah diisi lengkap; pertemuan 3 hari lagi belum bisa diisi.
        DiniyahAbsensi::create(['pertemuan_id' => $pertemuan[0]->id, 'siswa_id' => $santri[0]->id, 'status' => 'hadir']);

        $depan = DiniyahPertemuan::create([
            'periode_id' => $periode->id,
            'mapel_id' => $mapel->id,
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam_ke' => 5,
        ]);

        $this->actingAs($this->kepalaDiniyah())->get(route('diniyah.absensi.rekap'))
            ->assertOk()
            ->assertSee('Semua pertemuan pada saringan ini sudah lengkap')
            ->assertDontSee($depan->tanggal->format('d/m/Y'));
    }

    public function test_rapot_menulis_jumlah_pertemuan_dan_tidak_tercatat(): void
    {
        $this->peran(['Super Admin' => ['buka-menu-diniyah', 'cetak-rapor-diniyah']]);
        [$periode, $mapel, $santri, $pertemuan] = $this->bahanRekap(1, 2);

        DiniyahAbsensi::create(['pertemuan_id' => $pertemuan[0]->id, 'siswa_id' => $santri[0]->id, 'status' => 'hadir']);

        $superAdmin = User::create(['name' => 'Super Admin', 'email' => 'sa2@test.id', 'password' => bcrypt('rahasia')]);
        $superAdmin->assignRole('Super Admin');

        $jawaban = $this->actingAs($superAdmin)->get(route('diniyah.rapor.cetak', ['siswa' => $santri[0]->id]));

        $jawaban->assertOk()
            ->assertDontSee('Tidak tercatat')
            ->assertSee('Jumlah pertemuan');

        // 2 pertemuan terjadwal, 1 tercatat → tidak tercatat 1 (hanya di data, tidak dicetak).
        $this->assertStringNotContainsString('غير مُسجَّل', $jawaban->getContent());
    }

    public function test_jadwal_hanya_untuk_pengelola_mapel(): void
    {
        $this->peran([
            'Musyrif' => ['buka-menu-diniyah', 'absensi-diniyah', 'nilai-diniyah'],
            'Kepala Diniyah' => ['buka-menu-diniyah', 'kelola-mapel-diniyah'],
        ]);
        $this->periode();

        $this->actingAs($this->musyrif())->get(route('diniyah.jadwal'))->assertForbidden();
        $this->actingAs($this->kepalaDiniyah())->get(route('diniyah.jadwal'))->assertOk();
    }

    public function test_isi_jadwal_borongan_sekaligus(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'kelola-mapel-diniyah']]);
        $kepala = $this->kepalaDiniyah();

        $nahwu = DiniyahMapel::create(['nama' => 'Nahwu', 'status' => 'aktif']);
        $fiqih = DiniyahMapel::create(['nama' => 'Fiqih', 'status' => 'aktif']);

        $kirim = [
            'mapel_id' => [$nahwu->id => $nahwu->id, $fiqih->id => $fiqih->id],
            'hari'     => [$nahwu->id => 2, $fiqih->id => ''],
            'jam_ke'   => [$nahwu->id => 3, $fiqih->id => ''],
        ];

        $this->actingAs($kepala)->post(route('diniyah.jadwal.borongan'), $kirim)->assertRedirect();

        // Hanya baris yang diisi yang dibuat; JP/pekan ikut jumlah slot.
        $this->assertSame(1, DiniyahJadwal::count());
        $this->assertDatabaseHas('diniyah_jadwal', ['mapel_id' => $nahwu->id, 'hari' => 2, 'jam_ke' => 3]);
        $this->assertSame(1, $nahwu->fresh()->jp_pekan);
        $this->assertNull($fiqih->fresh()->jp_pekan);

        // Dikirim ulang: tidak menambah slot kembar.
        $this->actingAs($kepala)->post(route('diniyah.jadwal.borongan'), $kirim)->assertSessionHas('success');
        $this->assertSame(1, DiniyahJadwal::count());
    }

    public function test_jadwal_per_kelas_memisahkan_daftar_hadir(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'kelola-mapel-diniyah', 'absensi-diniyah']]);
        $kepala = $this->kepalaDiniyah();
        [$periode, $mulai] = $this->periodeDuaPekan();

        $santriXI = $this->siswa('Santri Kelas Sebelas', 'XI');
        $santriXII = $this->siswa('Santri Kelas Duabelas', 'XII');

        $mapel = DiniyahMapel::create(['nama' => 'Hadist', 'status' => 'aktif']);
        DB::table('diniyah_mapel_kelas')->insert([
            ['mapel_id' => $mapel->id, 'kelas' => 'XI'],
            ['mapel_id' => $mapel->id, 'kelas' => 'XII'],
        ]);

        // Satu mapel, dua tingkat, hari & jam berbeda.
        $this->actingAs($kepala)->post(route('diniyah.jadwal.simpan'), [
            'mapel_id' => $mapel->id, 'kelas' => 'XI', 'hari' => 1, 'jam_ke' => 1,
        ])->assertRedirect();

        $this->actingAs($kepala)->post(route('diniyah.jadwal.simpan'), [
            'mapel_id' => $mapel->id, 'kelas' => 'XII', 'hari' => 3, 'jam_ke' => 2,
        ])->assertRedirect();

        // Target terpisah per tingkat (Senin pekan-2 libur).
        $this->assertSame(1, $periode->targetPertemuan($mapel, null, 'XI'));
        $this->assertSame(2, $periode->targetPertemuan($mapel, null, 'XII'));

        $this->actingAs($kepala)->post(route('diniyah.jadwal.susun'), ['periode' => $periode->id])->assertRedirect();

        $this->assertSame(3, DiniyahPertemuan::where('periode_id', $periode->id)->count());

        // Daftar hadir pertemuan kelas XI hanya memuat santri XI.
        $pertemuanXI = DiniyahPertemuan::where('periode_id', $periode->id)->where('kelas', 'XI')->first();
        $this->assertNotNull($pertemuanXI);

        $this->actingAs($kepala)
            ->get(route('diniyah.absensi', ['mapel' => $mapel->id, 'kelas' => 'XI', 'pertemuan' => $pertemuanXI->id]))
            ->assertOk()
            ->assertSee('Santri Kelas Sebelas')
            ->assertDontSee('Santri Kelas Duabelas');

        // Mengisi absensi kelas XI tidak boleh menyentuh santri XII.
        $this->actingAs($kepala)->post(route('diniyah.absensi.simpan'), [
            'pertemuan_id' => $pertemuanXI->id,
            'status' => [$santriXII->id => 'alpa'],
        ])->assertRedirect();

        $this->assertDatabaseMissing('diniyah_absensi', ['siswa_id' => $santriXII->id]);
    }

    // =================================================================
    //  8. Alur kerja pengisian absensi (daftar kerja, isi cepat, lanjut)
    // =================================================================

    /** Mapel kelas X + 2 santri + 2 sesi lewat + 1 sesi mendatang. */
    private function bahanKerjaAbsensi(): array
    {
        $periode = $this->periode();
        $mapel = DiniyahMapel::create(['nama' => 'Nahwu', 'status' => 'aktif', 'urutan' => 1]);
        DB::table('diniyah_mapel_kelas')->insert(['mapel_id' => $mapel->id, 'kelas' => 'X']);

        $santri = [$this->siswa('Santri Kerja A', 'X'), $this->siswa('Santri Kerja B', 'X')];

        $lewat = [];
        $lewat[] = DiniyahPertemuan::create([
            'periode_id' => $periode->id, 'mapel_id' => $mapel->id, 'kelas' => 'X',
            'tanggal' => now()->subDays(7)->toDateString(), 'jam_ke' => 1,
        ]);
        $lewat[] = DiniyahPertemuan::create([
            'periode_id' => $periode->id, 'mapel_id' => $mapel->id, 'kelas' => 'X',
            'tanggal' => now()->subDays(1)->toDateString(), 'jam_ke' => 2,
        ]);

        $depan = DiniyahPertemuan::create([
            'periode_id' => $periode->id, 'mapel_id' => $mapel->id, 'kelas' => 'X',
            'tanggal' => now()->addDays(3)->toDateString(), 'jam_ke' => 1,
        ]);

        return [$periode, $mapel, $santri, $lewat, $depan];
    }

    public function test_daftar_kerja_absensi_menampilkan_progres_per_kelas(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'absensi-diniyah']]);
        [$periode, $mapel, $santri, $lewat, $depan] = $this->bahanKerjaAbsensi();
        $kepala = $this->kepalaDiniyah();

        $jawaban = $this->actingAs($kepala)->get(route('diniyah.absensi'));

        $jawaban->assertOk()
            ->assertSee('Daftar yang perlu diisi')
            ->assertSee('Nahwu')
            ->assertSee('sesi belum diisi')
            ->assertSee('Cara mengisi paling cepat');

        // Setelah satu sesi diisi lengkap, hitungannya ikut berubah.
        foreach ($santri as $s) {
            DiniyahAbsensi::create(['pertemuan_id' => $lewat[0]->id, 'siswa_id' => $s->id, 'status' => 'hadir']);
        }

        $this->actingAs($kepala)->get(route('diniyah.absensi'))
            ->assertOk()
            ->assertSee('1 sesi belum diisi');
    }

    public function test_isi_cepat_semua_hadir_hanya_sesi_lewat_dan_tidak_menimpa(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'absensi-diniyah']]);
        [$periode, $mapel, $santri, $lewat, $depan] = $this->bahanKerjaAbsensi();

        // Satu catatan lama: alpa — jangan ditimpa menjadi hadir.
        DiniyahAbsensi::create(['pertemuan_id' => $lewat[0]->id, 'siswa_id' => $santri[0]->id, 'status' => 'alpa']);

        $kepala = $this->kepalaDiniyah();

        $this->actingAs($kepala)->post(route('diniyah.absensi.semuaHadir'), [
            'mapel_id' => $mapel->id, 'kelas' => 'X',
        ])->assertRedirect(route('diniyah.absensi', ['mapel' => $mapel->id, 'kelas' => 'X']));

        // 2 sesi lewat × 2 santri = 4 baris; sesi mendatang tidak disentuh.
        $this->assertSame(4, DiniyahAbsensi::count());
        $this->assertDatabaseHas('diniyah_absensi', ['pertemuan_id' => $lewat[0]->id, 'siswa_id' => $santri[0]->id, 'status' => 'alpa']);
        $this->assertDatabaseHas('diniyah_absensi', ['pertemuan_id' => $lewat[1]->id, 'siswa_id' => $santri[1]->id, 'status' => 'hadir']);
        $this->assertDatabaseMissing('diniyah_absensi', ['pertemuan_id' => $depan->id]);

        // Dijalankan lagi: tidak menambah dan tidak menimpa.
        $this->actingAs($kepala)->post(route('diniyah.absensi.semuaHadir'), [
            'mapel_id' => $mapel->id, 'kelas' => 'X',
        ])->assertRedirect();

        $this->assertSame(4, DiniyahAbsensi::count());
        $this->assertDatabaseHas('diniyah_absensi', ['pertemuan_id' => $lewat[0]->id, 'siswa_id' => $santri[0]->id, 'status' => 'alpa']);
    }

    public function test_simpan_absensi_lanjut_ke_sesi_berikutnya(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'absensi-diniyah']]);
        [$periode, $mapel, $santri, $lewat, $depan] = $this->bahanKerjaAbsensi();
        $kepala = $this->kepalaDiniyah();

        // Isi sesi pertama + minta lanjut → harus diarahkan ke sesi kedua (yang belum terisi).
        $this->actingAs($kepala)->post(route('diniyah.absensi.simpan'), [
            'pertemuan_id' => $lewat[0]->id,
            'status' => [$santri[0]->id => 'hadir', $santri[1]->id => 'hadir'],
            'lanjut' => 1,
        ])->assertRedirect(route('diniyah.absensi', [
            'mapel' => $mapel->id, 'kelas' => 'X', 'pertemuan' => $lewat[1]->id,
        ]));

        // Sesi kedua diisi juga → tidak ada sesi berikutnya, kembali ke halaman yang sama.
        $this->actingAs($kepala)->post(route('diniyah.absensi.simpan'), [
            'pertemuan_id' => $lewat[1]->id,
            'status' => [$santri[0]->id => 'hadir', $santri[1]->id => 'hadir'],
            'lanjut' => 1,
        ])->assertRedirect();

        $this->assertSame(4, DiniyahAbsensi::count());
    }

    // =================================================================
    //  MAPEL PUTRA / PUTRI — supaya rapor tidak menampilkan mapel dobel
    // =================================================================

    /** Bantu: satu mapel + kelas sasarannya. */
    private function mapelUntuk(string $nama, string $untuk, string $kelas = 'X', string $guru = ''): DiniyahMapel
    {
        $mapel = DiniyahMapel::create([
            'nama' => $nama,
            'status' => 'aktif',
            'urutan' => 1,
            'untuk' => $untuk,
            'guru_nama' => $guru ?: null,
        ]);
        DB::table('diniyah_mapel_kelas')->insert(['mapel_id' => $mapel->id, 'kelas' => $kelas]);

        return $mapel;
    }

    public function test_mapel_putra_putri_hanya_tampil_untuk_kelompoknya(): void
    {
        $periode = $this->periode();

        $putra = $this->siswa('Ahmad Fauzan', 'X');
        $putri = $this->siswa('Aisyah Zahra', 'X', null, 'Perempuan');

        $nahwuPutra = $this->mapelUntuk('NAHWU', 'putra', 'X', 'Fahrizal, M.Pd');
        $nahwuPutri = $this->mapelUntuk('NAHWU', 'putri', 'X', "Afifah Qori'ah Zauqy, S.Pd");

        // Daftar santri mengikuti jenis kelamin.
        $this->assertSame([$putra->id], $nahwuPutra->santriIds());
        $this->assertSame([$putri->id], $nahwuPutri->santriIds());

        // Rapor: satu baris NAHWU saja, dan yang dipakai baris kelompoknya.
        $raporPutra = DiniyahNilai::untukRapor($putra->id, $periode->id);
        $this->assertCount(1, $raporPutra['baris']);
        $this->assertSame($nahwuPutra->id, $raporPutra['baris'][0]['mapel']->id);

        $raporPutri = DiniyahNilai::untukRapor($putri->id, $periode->id);
        $this->assertCount(1, $raporPutri['baris']);
        $this->assertSame($nahwuPutri->id, $raporPutri['baris'][0]['mapel']->id);
    }

    public function test_mapel_kembar_tanpa_kelompok_tetap_satu_baris_dan_nilai_tidak_hilang(): void
    {
        $periode = $this->periode();
        $santri = $this->siswa('Santri Kembar', 'X');

        $pertama = $this->mapelUntuk('FIQIH', 'semua');
        $kedua = $this->mapelUntuk('FIQIH', 'semua');

        // Nilai tersimpan di baris kedua → baris itulah yang dipakai (nilai tidak hilang).
        DiniyahNilai::create([
            'siswa_id' => $santri->id,
            'mapel_id' => $kedua->id,
            'periode_id' => $periode->id,
            'nilai' => 90,
        ]);

        $hasil = DiniyahNilai::untukRapor($santri->id, $periode->id);
        $this->assertCount(1, $hasil['baris']);
        $this->assertSame(90, $hasil['baris'][0]['nilai']);
        $this->assertSame(1, $hasil['jumlah_mapel']);
    }

    public function test_halaman_mapel_menyimpan_kelompok_putra_putri(): void
    {
        $this->peran(['Kepala Diniyah' => ['buka-menu-diniyah', 'kelola-mapel-diniyah']]);
        $kepala = $this->kepalaDiniyah();
        $this->siswa('Santri Kelas Sepuluh', 'X');

        $this->actingAs($kepala)->post(route('diniyah.mapel.simpan'), [
            'nama' => 'Nahwu',
            'kelas' => ['X'],
            'untuk' => 'putri',
            'urutan' => 3,
        ])->assertRedirect();

        $mapel = DiniyahMapel::where('nama', 'Nahwu')->firstOrFail();
        $this->assertSame('putri', $mapel->untuk);

        // Formulir ubah menampilkan pilihannya.
        $this->actingAs($kepala)->get(route('diniyah.mapel', ['ubah' => $mapel->id]))
            ->assertOk()
            ->assertSee('Berlaku untuk santri')
            ->assertSee('Putri saja');
    }
}
