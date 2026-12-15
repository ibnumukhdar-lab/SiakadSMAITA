<?php

namespace App\Support;

use App\Models\DiniyahMapel;
use App\Models\DiniyahNilai;
use App\Models\DiniyahPeriode;
use App\Models\Siswa;
use Illuminate\Support\Collection;

/**
 * PERHITUNGAN LEDGER NILAI DINIYAH PER ANGKATAN (9 Des 2026)
 * =====================================================================
 * Aturan yang disetujui pemilik:
 *  1. ANGKATAN tidak diketik: pakai `siswas.thn_masuk` bila terisi; kalau
 *     kosong diturunkan dari tingkat + tahun awal tahun ajaran
 *     (X → awal, XI → awal−1, XII → awal−2). Madrasah ini TA-nya "2026/2027"
 *     sehingga kelas XI pada TA itu = angkatan 2025.
 *  2. Mapel yang dihitung = mapel AKTIF yang berlaku untuk kelas santri,
 *     dengan penyaringan putra/putri dan perapatan nama kembar (sama seperti
 *     rapor: satu nama mapel tidak boleh muncul dua kali).
 *  3. Cara hitung:
 *       - `nol`     : jumlah nilai ÷ SEMUA mapel kelas (yang kosong = 0).
 *                     Ini bawaan; tujuannya mendorong guru melengkapi nilai.
 *       - `abaikan` : jumlah nilai ÷ mapel yang TERISI saja.
 *     Kolom "terisi x/y" selalu ditampilkan supaya angka tidak menyesatkan.
 *  4. PERINGKAT dihitung di dalam angkatan, model kompetisi (1,2,2,4).
 *     Pemecah seri: rata-rata → jumlah mapel terisi → nama A–Z.
 */
class LedgerDiniyah
{
    public const CARA_NOL = 'nol';

    public const CARA_ABAIKAN = 'abaikan';

    /** Tingkat → urutan (dipakai untuk menurunkan angkatan). */
    public const TINGKAT = ['X' => 1, 'XI' => 2, 'XII' => 3];

    /** Tahun awal tahun ajaran dari teks "2026/2027". */
    public static function tahunAwal(?DiniyahPeriode $periode): ?int
    {
        $ta = (string) ($periode?->tahun_ajaran ?? '');

        return preg_match('/(\d{4})/', $ta, $m) ? (int) $m[1] : null;
    }

    /** Angkatan seorang santri: thn_masuk bila ada, kalau tidak diturunkan. */
    public static function angkatan(Siswa $siswa, ?DiniyahPeriode $periode): string
    {
        $masuk = preg_replace('/\D/', '', (string) $siswa->thn_masuk);

        if (is_string($masuk) && strlen($masuk) === 4) {
            return $masuk;
        }

        $kelas = strtoupper(trim((string) $siswa->kelas));
        $tingkat = self::TINGKAT[$kelas] ?? null;
        $awal = self::tahunAwal($periode);

        if ($tingkat !== null && $awal !== null) {
            return (string) ($awal - ($tingkat - 1));
        }

        return 'Tidak diketahui';
    }

    /** Daftar angkatan yang ada beserta jumlah santrinya (untuk saringan). */
    public static function daftarAngkatan(?DiniyahPeriode $periode): array
    {
        $hasil = [];

        foreach (self::siswaAktif() as $s) {
            $ang = self::angkatan($s, $periode);
            $hasil[$ang] = ($hasil[$ang] ?? 0) + 1;
        }

        krsort($hasil, SORT_STRING);

        return $hasil;
    }

    /**
     * Hitung seluruh angkatan (atau satu angkatan bila $angkatan diisi).
     *
     * @return array{grup: array<string, array>, total_santri: int}
     */
    public static function hitung(?DiniyahPeriode $periode, string $cara = self::CARA_NOL, ?string $angkatan = null): array
    {
        $cara = $cara === self::CARA_ABAIKAN ? self::CARA_ABAIKAN : self::CARA_NOL;

        $kelompok = [];

        foreach (self::siswaAktif() as $s) {
            $ang = self::angkatan($s, $periode);

            if ($angkatan !== null && $angkatan !== '' && $ang !== $angkatan) {
                continue;
            }

            $kelompok[$ang][] = $s;
        }

        krsort($kelompok, SORT_STRING);

        $mapelPerKelas = self::mapelPerKelas();
        $nilai = self::nilaiPerSiswa($periode);

        $grup = [];
        $total = 0;

        foreach ($kelompok as $ang => $daftarSantri) {
            $baris = [];

            foreach ($daftarSantri as $s) {
                $baris[] = self::barisSantri($s, $periode, $cara, $mapelPerKelas, $nilai);
            }

            self::beriPeringkat($baris);

            $grup[(string) $ang] = [
                'angkatan' => (string) $ang,
                'baris'    => $baris,
                'mapel'    => self::mapelGabungan($daftarSantri, $mapelPerKelas),
                'ringkas'  => self::ringkas($baris),
            ];

            $total += count($baris);
        }

        return ['grup' => $grup, 'total_santri' => $total];
    }

    /** Baris siap tampil untuk satu santri. */
    private static function barisSantri(Siswa $s, ?DiniyahPeriode $periode, string $cara, array $mapelPerKelas, Collection $nilai): array
    {
        $kelas = strtoupper(trim((string) $s->kelas));
        $mapel = self::mapelSiswa($mapelPerKelas[$kelas] ?? [], $s, $nilai);

        $tersimpan = $nilai[$s->id] ?? collect();

        $jumlah = 0;
        $terisi = 0;
        $rincian = [];

        foreach ($mapel as $m) {
            $n = $tersimpan[$m->id] ?? null;
            $rincian[$m->id] = $n === null ? null : (int) $n;

            if ($n !== null) {
                $jumlah += (int) $n;
                $terisi++;
            }
        }

        $jumlahMapel = count($mapel);
        $rata = null;

        if ($jumlahMapel > 0) {
            $penyebut = $cara === self::CARA_ABAIKAN ? $terisi : $jumlahMapel;
            $rata = $penyebut > 0 ? (int) round($jumlah / $penyebut) : 0;
        }

        return [
            'siswa_id'     => (int) $s->id,
            'nama'         => (string) $s->nama_lengkap,
            'nama_arab'    => $s->nama_arab,
            'nisn'         => $s->nisn,
            'kelas'        => (string) $s->kelas,
            'angkatan'     => self::angkatan($s, $periode),
            'jumlah_mapel' => $jumlahMapel,
            'terisi'       => $terisi,
            'jumlah_nilai' => $jumlah,
            'rata'         => $rata,
            'predikat'     => DiniyahArab::predikatArab($rata),
            'predikat_id'  => DiniyahArab::predikatIndonesia($rata),
            'lengkap'      => $jumlahMapel > 0 && $terisi === $jumlahMapel,
            'peringkat'    => null,
            'rincian'      => $rincian,
        ];
    }

    /** Mapel aktif per kelas (belum disaring jenis kelamin). */
    private static function mapelPerKelas(): array
    {
        $hasil = [];

        foreach (DiniyahMapel::aktif()->with('kelas')->orderBy('urutan')->orderBy('nama')->get() as $m) {
            foreach ($m->daftarKelas() as $k) {
                $hasil[strtoupper($k)][] = $m;
            }
        }

        return $hasil;
    }

    /**
     * Mapel yang berlaku untuk satu santri: saring putra/putri lalu rapatkan
     * nama kembar — yang sudah punya nilai didahulukan (sama dengan rapor).
     */
    private static function mapelSiswa(array $daftar, Siswa $s, Collection $nilai): array
    {
        $tersimpan = $nilai[$s->id] ?? collect();
        $rapat = [];

        foreach ($daftar as $m) {
            if (! $m->berlakuUntuk($s->jk)) {
                continue;
            }

            $kunci = mb_strtolower(trim((string) $m->nama));

            if (! isset($rapat[$kunci])) {
                $rapat[$kunci] = $m;

                continue;
            }

            if (isset($tersimpan[$m->id]) && ! isset($tersimpan[$rapat[$kunci]->id])) {
                $rapat[$kunci] = $m;
            }
        }

        return collect($rapat)->sortBy(fn ($m) => sprintf('%05d|%s', (int) $m->urutan, $m->nama))->values()->all();
    }

    /** Nilai semua santri pada periode, dikelompokkan per siswa. */
    private static function nilaiPerSiswa(?DiniyahPeriode $periode): Collection
    {
        if (! $periode) {
            return collect();
        }

        return DiniyahNilai::query()
            ->where('periode_id', $periode->id)
            ->whereNotNull('nilai')
            ->get(['siswa_id', 'mapel_id', 'nilai'])
            ->groupBy('siswa_id')
            ->map(fn ($rows) => $rows->pluck('nilai', 'mapel_id'));
    }

    private static function siswaAktif(): Collection
    {
        return Siswa::query()
            ->whereNull('deleted_at')
            ->where('status', 'Aktif')
            ->whereIn('kelas', array_keys(self::TINGKAT))
            ->orderByRaw("CASE kelas WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'nama_arab', 'nisn', 'kelas', 'jk', 'thn_masuk']);
    }

    /** Urutkan + beri peringkat kompetisi (1,2,2,4). */
    private static function beriPeringkat(array &$baris): void
    {
        usort($baris, function (array $a, array $b) {
            if ($a['rata'] === null && $b['rata'] === null) {
                return strcmp($a['nama'], $b['nama']);
            }

            if ($a['rata'] === null) {
                return 1;
            }

            if ($b['rata'] === null) {
                return -1;
            }

            if ($a['rata'] !== $b['rata']) {
                return $b['rata'] <=> $a['rata'];
            }

            if ($a['terisi'] !== $b['terisi']) {
                return $b['terisi'] <=> $a['terisi'];
            }

            return strcmp($a['nama'], $b['nama']);
        });

        $posisi = 0;
        $sebelumRata = null;
        $sebelumTerisi = null;
        $sebelumRank = null;

        foreach ($baris as $i => $b) {
            $posisi = $i + 1;

            if ($b['rata'] === null) {
                $baris[$i]['peringkat'] = null;

                continue;
            }

            if ($b['rata'] === $sebelumRata && $b['terisi'] === $sebelumTerisi) {
                $baris[$i]['peringkat'] = $sebelumRank;
            } else {
                $baris[$i]['peringkat'] = $posisi;
                $sebelumRank = $posisi;
            }

            $sebelumRata = $b['rata'];
            $sebelumTerisi = $b['terisi'];
        }
    }

    /** Daftar mapel gabungan satu angkatan (kolom mode rinci). */
    private static function mapelGabungan(array $daftarSantri, array $mapelPerKelas): array
    {
        $unik = [];

        foreach ($daftarSantri as $s) {
            $kelas = strtoupper(trim((string) $s->kelas));

            foreach ($mapelPerKelas[$kelas] ?? [] as $m) {
                if (! $m->berlakuUntuk($s->jk)) {
                    continue;
                }

                $kunci = mb_strtolower(trim((string) $m->nama));
                $unik[$kunci] = $m;
            }
        }

        $daftar = collect($unik)->sortBy(fn ($m) => sprintf('%05d|%s', (int) $m->urutan, $m->nama))->values();

        return $daftar->map(fn ($m) => [
            'id'        => (int) $m->id,
            'nama'      => (string) $m->nama,
            'nama_arab' => $m->nama_arab,
        ])->all();
    }

    /** Ringkasan satu angkatan. */
    private static function ringkas(array $baris): array
    {
        $rata = array_values(array_filter(array_column($baris, 'rata'), fn ($v) => $v !== null));

        $sebaran = [];

        foreach ($baris as $b) {
            if ($b['predikat']) {
                $sebaran[$b['predikat']] = ($sebaran[$b['predikat']] ?? 0) + 1;
            }
        }

        return [
            'santri'         => count($baris),
            'rata'           => $rata === [] ? null : round(array_sum($rata) / count($rata), 1),
            'tertinggi'      => $rata === [] ? null : max($rata),
            'terendah'       => $rata === [] ? null : min($rata),
            'belum_lengkap'  => count(array_filter($baris, fn ($b) => ! $b['lengkap'])),
            'sebaran'        => $sebaran,
        ];
    }

    /** Ubah snapshot tersimpan menjadi bentuk yang sama dengan hasil hitung. */
    public static function dariSnapshot($ledger): array
    {
        $baris = [];

        foreach ($ledger->baris as $b) {
            $baris[] = [
                'siswa_id'     => (int) $b->siswa_id,
                'nama'         => (string) $b->nama,
                'nama_arab'    => $b->siswa?->nama_arab,
                'nisn'         => $b->siswa?->nisn,
                'kelas'        => (string) $b->kelas,
                'angkatan'     => (string) $ledger->angkatan,
                'jumlah_mapel' => (int) $b->jumlah_mapel,
                'terisi'       => (int) $b->terisi,
                'jumlah_nilai' => (int) $b->jumlah_nilai,
                'rata'         => $b->rata,
                'predikat'     => $b->predikat,
                'predikat_id'  => $b->predikat_id,
                'lengkap'      => (int) $b->jumlah_mapel > 0 && (int) $b->terisi === (int) $b->jumlah_mapel,
                'peringkat'    => $b->peringkat,
                'rincian'      => (array) ($b->rincian ?? []),
            ];
        }

        return [
            'angkatan' => (string) $ledger->angkatan,
            'baris'    => $baris,
            'mapel'    => [],
            'ringkas'  => [
                'santri'        => (int) $ledger->jumlah_santri,
                'rata'          => $ledger->rata_rata,
                'tertinggi'     => $ledger->tertinggi,
                'terendah'      => null,
                'belum_lengkap' => (int) $ledger->belum_lengkap,
                'sebaran'       => [],
            ],
            'terkunci'   => true,
            'ledger'     => $ledger,
        ];
    }
}
