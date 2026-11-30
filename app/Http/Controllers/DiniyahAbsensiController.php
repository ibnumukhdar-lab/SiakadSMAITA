<?php

namespace App\Http\Controllers;

use App\Models\DiniyahAbsensi;
use App\Models\DiniyahMapel;
use App\Models\DiniyahPeriode;
use App\Models\DiniyahPertemuan;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * ABSENSI KAJIAN DINIYAH (1 Okt 2026)
 * =====================================================================
 * Keputusan Kepala Sekolah: absensi dicatat PER PERTEMUAN kajian
 * (tanggal + mapel + jam ke) dan rekapnya (hadir/sakit/izin/alpa) masuk rapor
 * otomatis — bukan diketik manual.
 *
 * Alur pakai: pilih mapel → catat pertemuan baru (tanggal, jam ke, materi) →
 * tandai status tiap santri. Ada tombol "semua hadir" supaya pengisian cepat,
 * lalu tinggal mengubah yang tidak hadir.
 *
 * Musyrif/musyrifah hanya melihat santri kamar binaannya; guru pengampu &
 * Kepala Diniyah melihat seluruh kelas mapel.
 */
class DiniyahAbsensiController extends Controller
{
    public function index(Request $request)
    {
        $pengguna = ($request->user() ?? auth()->user());
        $periode = DiniyahPeriode::aktifSekarang();
        $hariIni = now()->startOfDay();

        // Santri yang boleh disentuh pengguna, per (mapel, kelas).
        $mapelSemua = DiniyahMapel::aktif()->with('kelas')->orderBy('urutan')->orderBy('nama')->get();
        $santriMK = [];

        foreach ($mapelSemua as $m) {
            foreach ($m->daftarKelas() as $k) {
                $ids = $m->santriUntukPengguna($pengguna, $k);

                if ($ids !== []) {
                    $santriMK[$m->id][$k] = $ids;
                }
            }
        }

        // Semua pertemuan pada periode untuk mapel yang relevan.
        $pertemuanSemua = DiniyahPertemuan::whereIn('mapel_id', array_keys($santriMK) ?: [0])
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->orderBy('tanggal')
            ->orderBy('jam_ke')
            ->get();

        $idSantriSemua = [];

        foreach ($santriMK as $perKelas) {
            foreach ($perKelas as $ids) {
                foreach ($ids as $id) {
                    $idSantriSemua[$id] = true;
                }
            }
        }

        // Berapa santri (dalam wewenang pengguna) yang sudah tercatat per sesi.
        $tercatatSesi = [];

        if ($pertemuanSemua->isNotEmpty() && $idSantriSemua !== []) {
            $baris = DB::table('diniyah_absensi')
                ->whereIn('pertemuan_id', $pertemuanSemua->pluck('id')->all())
                ->whereIn('siswa_id', array_keys($idSantriSemua))
                ->selectRaw('pertemuan_id, COUNT(*) as j')
                ->groupBy('pertemuan_id')
                ->get();

            foreach ($baris as $b) {
                $tercatatSesi[$b->pertemuan_id] = (int) $b->j;
            }
        }

        // Daftar kerja: satu baris per (mapel, kelas) yang bisa diisi pengguna.
        $kerja = [];

        foreach ($santriMK as $mapelId => $perKelas) {
            $mapel = $mapelSemua->firstWhere('id', $mapelId);

            foreach ($perKelas as $kelas => $ids) {
                $jumlah = count($ids);

                $sesiKelas = $pertemuanSemua->filter(fn ($p) => $p->mapel_id === $mapelId
                    && ($p->kelas === '' || $p->kelas === (string) $kelas))->values();

                $lewat = $sesiKelas->filter(fn ($p) => $p->tanggal->lte($hariIni));
                $lengkap = $lewat->filter(fn ($p) => ($tercatatSesi[$p->id] ?? 0) >= $jumlah)->count();

                $kerja[] = (object) [
                    'mapel'   => $mapel,
                    'kelas'   => (string) $kelas,
                    'santri'  => $jumlah,
                    'sesi'    => $sesiKelas->count(),
                    'lewat'   => $lewat->count(),
                    'lengkap' => $lengkap,
                    'kurang'  => $lewat->count() - $lengkap,
                    'persen'  => $lewat->count() > 0 ? (int) round($lengkap / $lewat->count() * 100) : null,
                ];
            }
        }

        usort($kerja, fn ($a, $b) => [(int) ($a->mapel->urutan ?? 0), $a->mapel->nama, $a->kelas]
            <=> [(int) ($b->mapel->urutan ?? 0), $b->mapel->nama, $b->kelas]);

        // Mapel & kelas yang dipilih (harus termasuk daftar kerja pengguna).
        $mapelId = (int) $request->input('mapel', 0);
        $kelas = trim((string) $request->input('kelas', ''));

        if ($mapelId < 1 || ! isset($santriMK[$mapelId][$kelas])) {
            $mapelId = 0;
            $kelas = '';
        }

        $terpilih = $mapelId > 0 ? $mapelSemua->firstWhere('id', $mapelId) : null;

        $sesiList = collect();

        if ($terpilih) {
            $sesiList = $pertemuanSemua->filter(fn ($p) => $p->mapel_id === $mapelId
                && ($p->kelas === '' || $p->kelas === $kelas))->values();
        }

        $pertemuanId = (int) $request->input('pertemuan', 0);
        $pertemuan = $pertemuanId > 0 ? $sesiList->firstWhere('id', $pertemuanId) : null;

        if ($terpilih && ! $pertemuan) {
            // Bawaan: sesi paling awal yang sudah lewat dan belum lengkap; kalau tidak ada, sesi terakhir.
            $butuh = count($santriMK[$mapelId][$kelas] ?? []);
            $pertemuan = $sesiList->first(fn ($p) => $p->tanggal->lte($hariIni) && ($tercatatSesi[$p->id] ?? 0) < $butuh)
                ?? $sesiList->last();
        }

        $santriIds = $terpilih ? ($santriMK[$mapelId][$kelas] ?? []) : [];
        $daftar = collect();

        if ($pertemuan && $santriIds !== []) {
            $santri = Siswa::whereIn('id', $santriIds)
                ->orderByRaw("CASE kelas WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap', 'nama_arab', 'kelas']);

            $tersimpan = DiniyahAbsensi::where('pertemuan_id', $pertemuan->id)->get()->keyBy('siswa_id');

            $daftar = $santri->map(fn ($s) => (object) [
                'siswa'      => $s,
                'status'     => $tersimpan[$s->id]->status ?? 'hadir',
                'keterangan' => $tersimpan[$s->id]->keterangan ?? null,
                'pernah'     => isset($tersimpan[$s->id]),
            ]);
        }

        // Sesi berikutnya yang belum lengkap (untuk tombol "Simpan & lanjut").
        $sesiBerikut = null;

        if ($pertemuan) {
            $butuh = count($santriIds);
            $sesiBerikut = $sesiList->first(fn ($p) => $p->id !== $pertemuan->id
                && $p->tanggal->lte($hariIni)
                && ($tercatatSesi[$p->id] ?? 0) < $butuh);
        }

        return view('diniyah.absensi', [
            'periode'      => $periode,
            'mapelSemua'   => $mapelSemua,
            'santriMK'     => $santriMK,
            'kerja'        => $kerja,
            'terpilih'     => $terpilih,
            'kelas'        => $kelas,
            'sesiList'     => $sesiList,
            'pertemuan'    => $pertemuan,
            'daftar'       => $daftar,
            'statusList'   => DiniyahAbsensi::STATUS,
            'rekap'        => $pertemuan ? $pertemuan->rekap() : null,
            'tercatatSesi' => $tercatatSesi,
            'sudahTercatat' => $pertemuan ? DiniyahAbsensi::where('pertemuan_id', $pertemuan->id)->count() : 0,
            'sesiBerikut'  => $sesiBerikut,
            'hariIni'      => $hariIni,
        ]);
    }

    /** Catat pertemuan baru (tanggal + jam ke + materi). */
    public function simpanPertemuan(Request $request)
    {
        $request->validate([
            'mapel_id'  => 'required|integer|exists:diniyah_mapels,id',
            'tanggal'   => 'required|date',
            'jam_ke'    => 'nullable|integer|min:1|max:20',
            'materi'    => 'nullable|string|max:180',
            'kelas'     => 'nullable|string|max:20',
        ]);

        $mapel = DiniyahMapel::findOrFail($request->input('mapel_id'));
        $periode = DiniyahPeriode::aktifSekarang();

        $kelas = trim((string) $request->input('kelas'));
        $kelas = in_array($kelas, $mapel->daftarKelas(), true) ? $kelas : '';

        $pertemuan = DiniyahPertemuan::firstOrCreate(
            [
                'mapel_id' => $mapel->id,
                'kelas'    => $kelas,
                'tanggal'  => $request->input('tanggal'),
                'jam_ke'   => $request->input('jam_ke') ?: null,
            ],
            [
                'periode_id'     => $periode?->id,
                'materi'         => trim((string) $request->input('materi')) ?: null,
                'guru_pengampu'  => $mapel->guruTampil(),
                'dicatat_oleh'   => auth()->id(),
            ]
        );

        if (! $pertemuan->wasRecentlyCreated) {
            $pertemuan->update(['materi' => trim((string) $request->input('materi')) ?: $pertemuan->materi]);
        }

        return redirect()->route('diniyah.absensi', ['mapel' => $mapel->id, 'pertemuan' => $pertemuan->id])
            ->with('success', 'Pertemuan ' . $pertemuan->tanggal->format('d/m/Y') . ' — ' . $mapel->nama . ' siap diisi absensinya.');
    }

    /** Simpan kehadiran seluruh santri pada satu pertemuan. */
    public function simpanAbsensi(Request $request)
    {
        $pengguna = ($request->user() ?? auth()->user());

        $request->validate([
            'pertemuan_id' => 'required|integer|exists:diniyah_pertemuan,id',
            'status'       => 'nullable|array',
            'status.*'     => 'in:hadir,sakit,izin,alpa',
            'keterangan'   => 'nullable|array',
            'keterangan.*' => 'nullable|string|max:150',
        ]);

        $pertemuan = DiniyahPertemuan::with('mapel')->findOrFail($request->input('pertemuan_id'));
        $boleh = $pertemuan->mapel->santriUntukPengguna($pengguna, (string) $pertemuan->kelas);

        if (! $pengguna->bolehSemuaDiniyah() && $boleh === []) {
            abort(403, 'Anda tidak berhak mengisi absensi mapel ini.');
        }

        $jumlah = 0;

        DB::transaction(function () use ($request, $pertemuan, $pengguna, $boleh, &$jumlah) {
            foreach ($request->input('status', []) as $siswaId => $status) {
                $siswaId = (int) $siswaId;

                // $boleh sudah memuat batas wewenang (kamar binaan) DAN kelas pertemuan.
                if (! in_array($siswaId, $boleh, true)) {
                    continue;
                }

                $keterangan = $request->input('keterangan.' . $siswaId);

                DiniyahAbsensi::updateOrCreate(
                    ['pertemuan_id' => $pertemuan->id, 'siswa_id' => $siswaId],
                    ['status' => $status ?: 'hadir', 'keterangan' => $keterangan ? trim((string) $keterangan) : null]
                );

                $jumlah++;
            }
        });

        $pesan = 'Absensi ' . $pertemuan->mapel->nama . ' (' . $pertemuan->tanggal->format('d/m/Y') . ') tersimpan: ' . $jumlah . ' santri.';

        if ($request->boolean('lanjut')) {
            $berikut = $this->sesiBerikutnya($pertemuan, $pengguna);

            if ($berikut) {
                return redirect()->route('diniyah.absensi', [
                    'mapel'     => $pertemuan->mapel_id,
                    'kelas'     => (string) $pertemuan->kelas,
                    'pertemuan' => $berikut->id,
                ])->with('success', $pesan . ' Lanjut ke sesi ' . $berikut->tanggal->format('d/m/Y') . '.');
            }

            $pesan .= ' Semua sesi kelas ini sudah terisi.';
        }

        return back()->with('success', $pesan);
    }

    /**
     * ISI CEPAT SELURUH SESI: tandai "hadir" untuk semua santri dalam wewenang
     * pengguna pada sesi-sesi yang SUDAH LEWAT dan belum terisi. Hanya menambah
     * baris yang belum ada — catatan yang sudah diisi tidak ditimpa.
     */
    public function isiSemuaHadir(Request $request)
    {
        $pengguna = ($request->user() ?? auth()->user());

        $request->validate([
            'mapel_id' => 'required|integer|exists:diniyah_mapels,id',
            'kelas'    => 'required|string|max:20',
        ]);

        $mapel = DiniyahMapel::findOrFail($request->input('mapel_id'));
        $kelas = (string) $request->input('kelas');
        $santri = $mapel->santriUntukPengguna($pengguna, $kelas);

        if ($santri === []) {
            abort(403, 'Tidak ada santri dalam wewenang Anda pada kelas ini.');
        }

        $periode = DiniyahPeriode::aktifSekarang();

        $pertemuan = DiniyahPertemuan::where('mapel_id', $mapel->id)
            ->where(fn ($q) => $q->where('kelas', '')->orWhere('kelas', $kelas))
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->whereDate('tanggal', '<=', now()->toDateString())
            ->orderBy('tanggal')
            ->orderBy('jam_ke')
            ->get();

        $sesiTerisi = 0;
        $barisBaru = 0;

        DB::transaction(function () use ($pertemuan, $santri, &$sesiTerisi, &$barisBaru) {
            foreach ($pertemuan as $p) {
                $sudah = DiniyahAbsensi::where('pertemuan_id', $p->id)
                    ->whereIn('siswa_id', $santri)
                    ->pluck('siswa_id')
                    ->all();

                $kurang = array_values(array_diff($santri, $sudah));

                if ($kurang === []) {
                    continue;
                }

                $sekarang = now();
                DB::table('diniyah_absensi')->insert(array_map(fn ($id) => [
                    'pertemuan_id' => $p->id,
                    'siswa_id'     => $id,
                    'status'       => 'hadir',
                    'keterangan'   => null,
                    'created_at'   => $sekarang,
                    'updated_at'   => $sekarang,
                ], $kurang));

                $sesiTerisi++;
                $barisBaru += count($kurang);
            }
        });

        $pesan = $sesiTerisi === 0
            ? 'Tidak ada yang perlu diisi — semua sesi ' . $mapel->nama . ' kelas ' . $kelas . ' sudah lengkap untuk santri Anda.'
            : 'Isi cepat selesai: ' . $sesiTerisi . ' sesi dilengkapi, ' . $barisBaru . ' catatan hadir ditambahkan. Santri yang sudah punya catatan tidak ditimpa.';

        return redirect()
            ->route('diniyah.absensi', ['mapel' => $mapel->id, 'kelas' => $kelas])
            ->with('success', $pesan);
    }

    /** Sesi lewat berikutnya yang masih belum lengkap untuk pengguna ini. */
    private function sesiBerikutnya(DiniyahPertemuan $dari, $pengguna): ?DiniyahPertemuan
    {
        $mapel = $dari->mapel;
        $kelas = (string) $dari->kelas;
        $santri = $mapel->santriUntukPengguna($pengguna, $kelas);
        $butuh = count($santri);

        if ($butuh === 0) {
            return null;
        }

        $sesi = DiniyahPertemuan::where('mapel_id', $mapel->id)
            ->where(fn ($q) => $q->where('kelas', '')->orWhere('kelas', $kelas))
            ->when($dari->periode_id, fn ($q) => $q->where('periode_id', $dari->periode_id))
            ->whereDate('tanggal', '<=', now()->toDateString())
            ->orderBy('tanggal')
            ->orderBy('jam_ke')
            ->get()
            ->filter(fn ($p) => $p->id !== $dari->id)
            ->values();

        // Dahulukan sesi setelah sesi ini, lalu baru yang sebelumnya (kalau ada yang terlewat).
        $urut = $sesi->sortBy(fn ($p) => [
            $p->tanggal->lt($dari->tanggal) ? 1 : 0,
            $p->tanggal->toDateString(),
            (int) $p->jam_ke,
        ])->values();

        foreach ($urut as $p) {
            $n = DiniyahAbsensi::where('pertemuan_id', $p->id)->whereIn('siswa_id', $santri)->count();

            if ($n < $butuh) {
                return $p;
            }
        }

        return null;
    }

    // =================================================================
    //  REKAP SEMESTER
    //  -----------------------------------------------------------------
    //  Halaman rekap melihat SELURUH pertemuan satu periode sekaligus:
    //  ringkasan, daftar pertemuan yang absensinya belum lengkap (untuk
    //  dilengkapi bila lupa mengisi), dan rekap per santri yang bisa dirinci
    //  serta dikoreksi satu per satu.
    //
    //  Aturan yang dipegang: santri pada pertemuan yang BELUM disimpan
    //  dihitung sebagai "belum diisi" — BUKAN alpa. Rapor tetap memakai baris
    //  yang benar-benar tersimpan, sehingga kesalahan administrasi tidak
    //  menghukum santri.
    // =================================================================

    /** Halaman rekap satu semester. */
    public function rekap(Request $request)
    {
        return view('diniyah.rekap', $this->susunRekap($request));
    }

    /** Rincian absensi SATU santri pada satu periode + tempat koreksi. */
    public function rekapSiswa(Request $request, int $id)
    {
        $pengguna = ($request->user() ?? auth()->user());
        $santri = Siswa::findOrFail($id);
        $this->pastikanBolehSantri($pengguna, $santri);

        [$periode, $periodes] = $this->periodeTerpilih($request);

        $semuaMapel = DiniyahMapel::aktif()->with('kelas')->orderBy('urutan')->orderBy('nama')->get();
        $mapelSantri = $semuaMapel
            ->filter(fn ($m) => in_array($santri->id, $m->santriUntukPengguna($pengguna), true))
            ->values();

        $mapelId = (int) $request->input('mapel', 0);
        $terpilih = $mapelId ? $mapelSantri->firstWhere('id', $mapelId) : null;
        $dipakai = $terpilih ? collect([$terpilih]) : $mapelSantri;

        $efektif = $periode?->tanggalEfektif() ?? [];
        $targetSemester = 0;

        foreach ($dipakai as $m) {
            $targetSemester += $periode ? $periode->targetPertemuan($m, $efektif, (string) $santri->kelas) : 0;
        }

        $pertemuan = $dipakai->isEmpty() ? collect() : DiniyahPertemuan::with('mapel')
            ->whereIn('mapel_id', $dipakai->pluck('id')->all())
            ->where(fn ($q) => $q->where('kelas', '')->orWhere('kelas', (string) $santri->kelas))
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_ke')
            ->get();

        $pertemuanIds = $pertemuan->pluck('id')->all();
        $tersimpan = $pertemuanIds === [] ? collect() : DiniyahAbsensi::whereIn('pertemuan_id', $pertemuanIds)
            ->where('siswa_id', $santri->id)
            ->get()
            ->keyBy('pertemuan_id');

        $baris = $pertemuan->map(fn ($p) => (object) [
            'pertemuan'  => $p,
            'status'     => $tersimpan[$p->id]->status ?? '',
            'keterangan' => $tersimpan[$p->id]->keterangan ?? null,
        ]);

        if ($request->boolean('kosong')) {
            $baris = $baris->filter(fn ($b) => $b->status === '')->values();
        }

        $hitung = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0];

        foreach ($tersimpan as $catat) {
            if (array_key_exists($catat->status, $hitung)) {
                $hitung[$catat->status]++;
            }
        }

        $tercatat = array_sum($hitung);
        $harus = $pertemuan->filter(fn ($p) => $p->tanggal->lte(now()->startOfDay()))->count();

        return view('diniyah.rekap-siswa', [
            'santri'      => $santri,
            'periode'     => $periode,
            'periodes'    => $periodes,
            'mapelList'   => $mapelSantri,
            'terpilih'    => $terpilih,
            'baris'       => $baris,
            'statusList'  => DiniyahAbsensi::STATUS,
            'hitung'      => $hitung,
            'tercatat'    => $tercatat,
            'harus'       => $harus,
            'belum'       => max(0, $harus - $tercatat),
            'persen'      => $tercatat > 0 ? (int) round($hitung['hadir'] / $tercatat * 100) : null,
            'targetSemester' => $targetSemester,
            'hanyaKosong' => $request->boolean('kosong'),
        ]);
    }

    /** Simpan koreksi status/keterangan per pertemuan untuk satu santri. */
    public function simpanRekapSiswa(Request $request, int $id)
    {
        $pengguna = ($request->user() ?? auth()->user());
        $santri = Siswa::findOrFail($id);
        $this->pastikanBolehSantri($pengguna, $santri);

        $request->validate([
            'status'       => 'nullable|array',
            'status.*'     => 'nullable|in:hadir,sakit,izin,alpa',
            'keterangan'   => 'nullable|array',
            'keterangan.*' => 'nullable|string|max:150',
        ]);

        $berubah = 0;
        $ditolak = 0;

        DB::transaction(function () use ($request, $pengguna, $santri, &$berubah, &$ditolak) {
            foreach ((array) $request->input('status', []) as $pertemuanId => $status) {
                $pertemuan = DiniyahPertemuan::with('mapel')->find((int) $pertemuanId);

                if (! $pertemuan) {
                    $ditolak++;

                    continue;
                }

                // Santri hanya boleh disentuh pada mapel yang memang memuat dirinya
                // dan masih dalam wewenang pengguna (musyrif = kamar binaannya).
                if (! in_array($santri->id, $pertemuan->mapel->santriUntukPengguna($pengguna, (string) $pertemuan->kelas), true)) {
                    $ditolak++;

                    continue;
                }

                $keterangan = trim((string) $request->input('keterangan.' . $pertemuanId));
                $ada = DiniyahAbsensi::where('pertemuan_id', $pertemuan->id)
                    ->where('siswa_id', $santri->id)
                    ->first();

                // Status dikosongkan = catatan dihapus (kembali "belum diisi").
                if ($status === null || $status === '') {
                    if ($ada) {
                        $ada->delete();
                        $berubah++;
                    }

                    continue;
                }

                if ($ada && $ada->status === $status && (string) $ada->keterangan === $keterangan) {
                    continue;
                }

                DiniyahAbsensi::updateOrCreate(
                    ['pertemuan_id' => $pertemuan->id, 'siswa_id' => $santri->id],
                    ['status' => $status, 'keterangan' => $keterangan !== '' ? $keterangan : null]
                );

                $berubah++;
            }
        });

        $pesan = $berubah === 0
            ? 'Tidak ada perubahan yang perlu disimpan.'
            : $berubah . ' baris absensi diperbarui.';

        if ($ditolak > 0) {
            $pesan .= ' ' . $ditolak . ' baris dilewati karena di luar wewenang Anda.';
        }

        return redirect()
            ->route('diniyah.absensi.rekap.siswa', ['id' => $santri->id] + $request->only(['periode', 'mapel', 'kosong']))
            ->with('success', $pesan);
    }

    /**
     * Lengkapi satu pertemuan yang belum diisi: santri yang BELUM punya catatan
     * diisi sekaligus (bawaan "hadir"), catatan yang sudah ada tidak ditimpa.
     */
    public function isiCepat(Request $request)
    {
        $pengguna = ($request->user() ?? auth()->user());

        $request->validate([
            'pertemuan_id' => 'required|integer|exists:diniyah_pertemuan,id',
            'status'       => 'nullable|in:hadir,sakit,izin,alpa',
        ]);

        $pertemuan = DiniyahPertemuan::with('mapel')->findOrFail($request->input('pertemuan_id'));
        $boleh = $pertemuan->mapel->santriUntukPengguna($pengguna, (string) $pertemuan->kelas);

        if (! $pengguna->bolehSemuaDiniyah() && $boleh === []) {
            abort(403, 'Anda tidak berhak mengisi absensi mapel ini.');
        }

        $status = $request->input('status') ?: 'hadir';
        $sudah = DiniyahAbsensi::where('pertemuan_id', $pertemuan->id)->pluck('siswa_id')->all();
        $baru = array_values(array_diff($boleh, $sudah));

        if ($baru !== []) {
            $sekarang = now();
            $sisip = array_map(fn ($siswaId) => [
                'pertemuan_id' => $pertemuan->id,
                'siswa_id'     => $siswaId,
                'status'       => $status,
                'keterangan'   => null,
                'created_at'   => $sekarang,
                'updated_at'   => $sekarang,
            ], $baru);

            DB::table('diniyah_absensi')->insert($sisip);
        }

        if ($baru === []) {
            return back()->with('success', 'Pertemuan ' . $pertemuan->tanggal->format('d/m/Y') . ' — ' . $pertemuan->mapel->nama . ' sudah lengkap; tidak ada yang perlu diisi.');
        }

        return back()->with('success', 'Pertemuan ' . $pertemuan->tanggal->format('d/m/Y') . ' — ' . $pertemuan->mapel->nama . ' dilengkapi: ' . count($baru) . ' santri ditandai ' . (DiniyahAbsensi::STATUS[$status] ?? $status) . '.');
    }

    /** Ekspor rekap semester ke CSV (bisa dibuka Excel). */
    public function rekapEkspor(Request $request)
    {
        $data = $this->susunRekap($request);

        $teks = "\xEF\xBB\xBF";
        $teks .= "Nama santri,Kelas,Hadir,Sakit,Izin,Alpa,Tercatat,Pertemuan,Berlalu,Belum diisi,% Hadir,Target semester\n";

        foreach ($data['santriRingkas'] as $b) {
            $teks .= implode(',', [
                '"' . str_replace('"', '""', $b->siswa->nama_lengkap) . '"',
                $b->siswa->kelas,
                $b->hadir,
                $b->sakit,
                $b->izin,
                $b->alpa,
                $b->tercatat,
                $b->harus,
                $b->target,
                $b->belum,
                $b->persen === null ? '' : $b->persen,
            ]) . "\n";
        }

        $nama = 'rekap-absensi-diniyah-' . ($data['periode'] ? \Illuminate\Support\Str::slug($data['periode']->label()) : 'semua-periode') . '.csv';

        return response()->make($teks, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $nama . '"',
        ]);
    }

    // -----------------------------------------------------------------
    //  Alat bantu rekap
    // -----------------------------------------------------------------

    /** Periode terpilih dari permintaan (bawaan: periode aktif). */
    private function periodeTerpilih(Request $request): array
    {
        $periodes = DiniyahPeriode::orderByDesc('id')->get();
        $periode = null;

        if ($request->filled('periode')) {
            $periode = $periodes->firstWhere('id', (int) $request->input('periode'));
        }

        $periode = $periode ?: DiniyahPeriode::aktifSekarang() ?: $periodes->first();

        return [$periode, $periodes];
    }

    /**
     * Satu sumber angka untuk halaman rekap DAN ekspor CSV.
     * Semua pengelompokan dikerjakan di PHP (bukan fungsi SQL khusus MySQL)
     * supaya sama hasilnya di MySQL produksi maupun SQLite saat diuji.
     */
    private function susunRekap(Request $request): array
    {
        $pengguna = ($request->user() ?? auth()->user());
        [$periode, $periodes] = $this->periodeTerpilih($request);

        $semuaMapel = DiniyahMapel::aktif()->with('kelas')->orderBy('urutan')->orderBy('nama')->get();
        $santriPerMapel = [];

        foreach ($semuaMapel as $m) {
            $santriPerMapel[$m->id] = $m->santriUntukPengguna($pengguna);
        }

        // Target pertemuan per mapel × kelas = jadwal mingguan × kalender.
        $efektif = $periode?->tanggalEfektif() ?? [];

        $idSemua = [];
        foreach ($santriPerMapel as $daftarId) {
            foreach ($daftarId as $idSiswa) {
                $idSemua[$idSiswa] = true;
            }
        }

        $petaKelas = $idSemua === [] ? [] : Siswa::whereIn('id', array_keys($idSemua))->pluck('kelas', 'id')->all();
        $kelasAda = array_values(array_unique(array_filter($petaKelas)));

        $targetMK = [];

        foreach ($semuaMapel as $m) {
            $targetMK[$m->id][''] = $periode ? $periode->targetPertemuan($m, $efektif) : 0;

            foreach ($kelasAda as $k) {
                $targetMK[$m->id][$k] = $periode ? $periode->targetPertemuan($m, $efektif, (string) $k) : 0;
            }
        }

        // Pengelola melihat semua mapel; musyrif hanya mapel yang ada santri binaannya.
        $mapelList = ($pengguna && $pengguna->bolehSemuaDiniyah())
            ? $semuaMapel->values()
            : $semuaMapel->filter(fn ($m) => $santriPerMapel[$m->id] !== [])->values();

        $mapelId = (int) $request->input('mapel', 0);
        $terpilih = $mapelId ? $mapelList->firstWhere('id', $mapelId) : null;
        $dipakai = $terpilih ? collect([$terpilih]) : $mapelList;
        $dipakaiIds = $dipakai->pluck('id')->all();

        $pertemuan = $dipakaiIds === [] ? collect() : DiniyahPertemuan::with('mapel')
            ->whereIn('mapel_id', $dipakaiIds)
            ->when($periode, fn ($q) => $q->where('periode_id', $periode->id))
            ->orderBy('tanggal')
            ->orderBy('jam_ke')
            ->get();

        $pertemuanIds = $pertemuan->pluck('id')->all();

        // Hitungan per pertemuan: satu query, lalu dikelompokkan di PHP.
        $perPertemuan = [];

        if ($pertemuanIds !== []) {
            $baris = DB::table('diniyah_absensi')
                ->whereIn('pertemuan_id', $pertemuanIds)
                ->selectRaw('pertemuan_id, status, COUNT(*) as j')
                ->groupBy('pertemuan_id', 'status')
                ->get();

            foreach ($baris as $b) {
                $perPertemuan[$b->pertemuan_id][$b->status] = (int) $b->j;
            }
        }

        $daftarPertemuan = $pertemuan->map(function ($p) use ($perPertemuan, $santriPerMapel, $petaKelas) {
            $hitung = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0];
            $h = $perPertemuan[$p->id] ?? [];

            foreach ($h as $status => $j) {
                if (array_key_exists($status, $hitung)) {
                    $hitung[$status] = $j;
                }
            }

            return (object) [
                'id'       => $p->id,
                'tanggal'  => $p->tanggal,
                'jam_ke'   => $p->jam_ke,
                'materi'   => $p->materi,
                'mapel'    => $p->mapel,
                'hitung'   => $hitung,
                'tercatat' => array_sum($hitung),
                'harus'    => $this->jumlahSantriKelas($santriPerMapel[$p->mapel_id] ?? [], (string) $p->kelas, $petaKelas),
                'kelas'    => (string) $p->kelas,
                'lewat'    => $p->tanggal->lte(now()->startOfDay()),
            ];
        });

        // Yang "belum lengkap" hanya pertemuan yang tanggalnya sudah lewat —
        // pertemuan mendatang memang belum bisa diisi.
        $kurang = $daftarPertemuan
            ->filter(fn ($p) => $p->lewat && $p->harus > 0 && $p->tercatat < $p->harus)
            ->reverse()
            ->values();

        // Himpunan santri pada mapel yang sedang dilihat.
        $idSantri = [];

        foreach ($dipakai as $m) {
            foreach ($santriPerMapel[$m->id] as $idSiswa) {
                $idSantri[$idSiswa] = true;
            }
        }

        $idSantri = array_keys($idSantri);
        $kelas = trim((string) $request->input('kelas', ''));
        $cari = trim((string) $request->input('q', ''));

        $santri = collect();
        $kelasOpsi = [];

        if ($idSantri !== []) {
            $santri = Siswa::whereIn('id', $idSantri)
                ->orderByRaw("CASE kelas WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap', 'kelas']);

            $kelasOpsi = $this->urutKelas($santri->pluck('kelas')->filter()->unique()->all());

            if ($kelas !== '') {
                $santri = $santri->where('kelas', $kelas)->values();
            }

            if ($cari !== '') {
                $santri = $santri->filter(fn ($s) => mb_stripos((string) $s->nama_lengkap, $cari) !== false)->values();
            }
        }

        $perSantri = [];

        if ($pertemuanIds !== [] && $santri->isNotEmpty()) {
            $baris = DB::table('diniyah_absensi')
                ->whereIn('pertemuan_id', $pertemuanIds)
                ->whereIn('siswa_id', $santri->pluck('id')->all())
                ->selectRaw('siswa_id, status, COUNT(*) as j')
                ->groupBy('siswa_id', 'status')
                ->get();

            foreach ($baris as $b) {
                $perSantri[$b->siswa_id][$b->status] = (int) $b->j;
            }
        }

        // Pertemuan yang sudah lewat, dikelompokkan per mapel & kelas.
        $perMK = [];

        foreach ($pertemuan as $p) {
            if ($p->tanggal->gt(now()->startOfDay())) {
                continue;
            }

            $kunci = (string) $p->kelas === '' ? '*' : (string) $p->kelas;
            $perMK[$p->mapel_id][$kunci] = ($perMK[$p->mapel_id][$kunci] ?? 0) + 1;
        }

        $santriRingkas = $santri->map(function ($s) use ($dipakai, $santriPerMapel, $perMK, $perSantri, $targetMK) {
            $harus = 0;
            $target = 0;
            $kelasSantri = (string) $s->kelas;

            foreach ($dipakai as $m) {
                if (! in_array($s->id, $santriPerMapel[$m->id], true)) {
                    continue;
                }

                $harus += (int) ($perMK[$m->id]['*'] ?? 0) + (int) ($perMK[$m->id][$kelasSantri] ?? 0);
                $target += (int) ($targetMK[$m->id][$kelasSantri] ?? 0);
            }

            $h = $perSantri[$s->id] ?? [];
            $hadir = (int) ($h['hadir'] ?? 0);
            $sakit = (int) ($h['sakit'] ?? 0);
            $izin = (int) ($h['izin'] ?? 0);
            $alpa = (int) ($h['alpa'] ?? 0);
            $tercatat = $hadir + $sakit + $izin + $alpa;

            return (object) [
                'siswa'    => $s,
                'hadir'    => $hadir,
                'sakit'    => $sakit,
                'izin'     => $izin,
                'alpa'     => $alpa,
                'tercatat' => $tercatat,
                'harus'    => $harus,
                'target'   => $target,
                'belum'    => max(0, $harus - $tercatat),
                'persen'   => $tercatat > 0 ? (int) round($hadir / $tercatat * 100) : null,
            ];
        })->values();

        $punyaPersen = $santriRingkas->filter(fn ($b) => $b->persen !== null);

        $targetTotal = 0;

        foreach ($dipakai as $m) {
            $targetTotal += (int) ($targetMK[$m->id][''] ?? 0);
        }

        $tersusun = $daftarPertemuan->count();
        $totalHadir = (int) $santriRingkas->sum('hadir');
        $totalHarus = (int) $santriRingkas->sum('harus');

        return [
            'periode'        => $periode,
            'periodes'       => $periodes,
            'mapelList'      => $mapelList,
            'terpilih'       => $terpilih,
            'kelasOpsi'      => $kelasOpsi,
            'kelas'          => $kelas,
            'cari'           => $cari,
            'pertemuan'      => $daftarPertemuan,
            'kurang'         => $kurang,
            'santriRingkas'  => $santriRingkas,
            'statusList'     => DiniyahAbsensi::STATUS,
            'saringan'       => array_filter([
                'periode' => $periode?->id,
                'mapel'   => $terpilih?->id,
            ]),
            'ringkasan'      => [
                'pertemuan'     => $tersusun,
                'kurang'        => $kurang->count(),
                'santri'        => $santriRingkas->count(),
                'selKosong'     => (int) $santriRingkas->sum('belum'),
                'target'        => $targetTotal,
                'belumTersusun' => max(0, $targetTotal - $tersusun),
                'rataHadir'     => $punyaPersen->isEmpty() ? null : (int) round($punyaPersen->avg('persen')),
                'rataTerjadwal' => $totalHarus > 0 ? (int) round($totalHadir / $totalHarus * 100) : null,
            ],
        ];
    }

    /** Urutkan daftar kelas: X, XI, XII, lalu sisanya menurut abjad. */
    private function urutKelas(array $daftar): array
    {
        $urutan = ['X' => 1, 'XI' => 2, 'XII' => 3];

        usort($daftar, function ($a, $b) use ($urutan) {
            $ka = $urutan[$a] ?? 99;
            $kb = $urutan[$b] ?? 99;

            return $ka === $kb ? strcmp((string) $a, (string) $b) : $ka <=> $kb;
        });

        return $daftar;
    }

    /** Jumlah santri pada satu kelas dari daftar id (kelas kosong = semua). */
    private function jumlahSantriKelas(array $ids, string $kelas, array $petaKelas): int
    {
        if ($kelas === '') {
            return count($ids);
        }

        $jumlah = 0;

        foreach ($ids as $id) {
            if ((string) ($petaKelas[$id] ?? '') === $kelas) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /** Tolak akses bila santri di luar wewenang pengguna (musyrif = kamar binaan). */
    private function pastikanBolehSantri(?User $pengguna, Siswa $santri): void
    {
        if ($pengguna && $pengguna->bolehSemuaDiniyah()) {
            return;
        }

        foreach (DiniyahMapel::aktif()->get() as $mapel) {
            if (in_array($santri->id, $mapel->santriUntukPengguna($pengguna), true)) {
                return;
            }
        }

        abort(403, 'Absensi santri ini di luar wewenang Anda.');
    }
}
