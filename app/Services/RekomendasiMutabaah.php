<?php

namespace App\Services;

use App\Models\PenilaianKriteria;
use App\Models\PenilaianPeriode;
use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Rekomendasi skor bagian C (Mutabaah / Pembiasaan Amalan Sunnah) berdasarkan
 * catatan poin Student Root siswa pada periode penilaian berjalan.
 *
 * Hanya MEMBERI SARAN (tidak mengubah nilai): musyrif tetap memutuskan dan
 * menekan tombol "Pakai" bila setuju.
 */
class RekomendasiMutabaah
{
    /** Kata kunci per kelompok amalan (dicocokkan ke catatan poin SR). */
    private const ATURAN = [
        'tahajud' => ['tahajud', 'tahajjud', 'tahajut', 'qiyamul', 'qiyam'],
        'dhuha' => ['dhuha', 'duha'],
        'puasa' => ['puasa', 'shaum'],
        'tilawah' => ['tilawah', 'tadarus', 'murajaah', 'murojaah', 'muraja', 'tasmi', 'al-qur', 'alqur', 'quran', "qur'an"],
        'dzikir' => ['dzikir', 'zikir', 'wirid', 'rotibul', 'ratibul', 'wirdul', 'istighfar', "ma'tsurat", 'masurat'],
        'rawatib' => ['rawatib', 'qobliyah', 'qabliyah', 'qobliah', 'badiyah', "ba'diyah", 'ba`diyah'],
        'sedekah' => ['sedekah', 'shodaqoh', 'shadaqah', 'infak', 'infaq', 'donasi', 'berbagi'],
        'membantu' => ['membantu guru', 'membantu orang tua', 'membantu orangtua', 'membantu ustadz', 'membantu musyrif', 'membantu teman', 'membawakan'],
    ];

    /** Label frekuensi untuk skor 1-5 (sama dengan form mutabaah). */
    private const LABEL_SKOR = [
        1 => 'Jarang',
        2 => 'Jarang',
        3 => 'Mulai Sering',
        4 => 'Terbiasa',
        5 => 'Istiqomah',
    ];

    /**
     * @return array<int, array{skor:int,label:string,jumlah:int,rincian:string}>
     *         kunci = id PenilaianKriteria (jenis mutabaah)
     */
    public static function untukSiswa(Siswa $siswa, ?PenilaianPeriode $periode): array
    {
        $kriteria = PenilaianKriteria::daftarAktif('mutabaah');
        if ($kriteria->isEmpty()) {
            return [];
        }

        [$mulai, $selesai] = self::rentangTanggal($periode);

        $entri = DB::table('sr_point_entries as e')
            ->leftJoin('sr_point_criteria as c', 'c.id', '=', 'e.criteria_id')
            ->where('e.student_id', $siswa->id)
            ->whereNull('e.deleted_at')
            ->where('e.poin', '>', 0)
            ->whereBetween('e.tanggal_kejadian', [$mulai->toDateString(), $selesai->toDateString()])
            ->get(['e.catatan', 'c.nama_perilaku']);

        if ($entri->isEmpty()) {
            return [];
        }

        $hitungan = [];

        foreach ($entri as $e) {
            $catatan = self::normal((string) ($e->catatan ?? ''));
            $nama = self::normal((string) ($e->nama_perilaku ?? ''));
            $label = trim(preg_replace('/\s+/', ' ', (string) ($e->catatan ?: $e->nama_perilaku)) ?: 'Catatan SR');

            foreach (self::ATURAN as $grup => $kataKunci) {
                if ($grup === 'membantu') {
                    $cocok = str_contains($nama, 'membantu guru');
                    if (! $cocok && $catatan !== '') {
                        foreach ($kataKunci as $kata) {
                            if (str_contains($catatan, $kata)) {
                                $cocok = true;
                                break;
                            }
                        }
                    }
                } else {
                    // Amalan spesifik hanya dibaca dari catatan; catatan kosong dilewati
                    // supaya tidak salah tebak (kriteria SR "sunnah ekstra" sangat umum).
                    if ($catatan === '') {
                        continue;
                    }
                    $cocok = false;
                    foreach ($kataKunci as $kata) {
                        if (str_contains($catatan, $kata)) {
                            $cocok = true;
                            break;
                        }
                    }
                }

                if (! $cocok) {
                    continue;
                }

                $hitungan[$grup]['jumlah'] = ($hitungan[$grup]['jumlah'] ?? 0) + 1;
                $hitungan[$grup]['rincian'][$label] = ($hitungan[$grup]['rincian'][$label] ?? 0) + 1;
            }
        }

        $hasil = [];
        foreach ($kriteria as $k) {
            $grup = self::grupPertanyaan($k->pertanyaan);
            if (! $grup || empty($hitungan[$grup]['jumlah'])) {
                continue;
            }

            $jumlah = $hitungan[$grup]['jumlah'];
            $skor = $jumlah >= 12 ? 5 : ($jumlah >= 6 ? 4 : ($jumlah >= 3 ? 3 : 2));

            $rincian = $hitungan[$grup]['rincian'];
            arsort($rincian);
            $bagian = [];
            foreach (array_slice($rincian, 0, 3, true) as $nama => $banyak) {
                $bagian[] = $nama . ' ' . $banyak . '×';
            }

            $hasil[$k->id] = [
                'skor' => $skor,
                'label' => self::LABEL_SKOR[$skor],
                'jumlah' => $jumlah,
                'rincian' => implode(', ', $bagian),
            ];
        }

        return $hasil;
    }

    /** Tentukan kelompok amalan dari teks pertanyaan mutabaah. */
    public static function grupPertanyaan(string $pertanyaan): ?string
    {
        $teks = self::normal($pertanyaan);

        foreach (self::ATURAN as $grup => $kataKunci) {
            foreach ($kataKunci as $kata) {
                if (str_contains($teks, $kata)) {
                    return $grup;
                }
            }
        }

        // Pertanyaan buatan admin yang lebih umum (mis. "Membantu orang lain").
        if (str_contains($teks, 'membantu')) {
            return 'membantu';
        }

        return null;
    }

    /** Rentang tanggal periode penilaian (pakai tanggal periode, atau semester dari nama/TA). */
    private static function rentangTanggal(?PenilaianPeriode $periode): array
    {
        if ($periode && $periode->tanggal_awal && $periode->tanggal_akhir) {
            return [
                Carbon::parse($periode->tanggal_awal)->startOfDay(),
                Carbon::parse($periode->tanggal_akhir)->endOfDay(),
            ];
        }

        $nama = (string) ($periode->nama ?? '');
        $ta = (string) ($periode->tahun_ajaran ?? '');

        if (preg_match('/(\d{4})\s*\/\s*(\d{4})/', $ta, $m)) {
            $tahunAwal = (int) $m[1];
            $semesterDua = (bool) preg_match('/semester\s*2/i', $nama);

            if ($semesterDua) {
                return [
                    Carbon::create($tahunAwal + 1, 1, 1)->startOfDay(),
                    Carbon::create($tahunAwal + 1, 6, 30)->endOfDay(),
                ];
            }

            return [
                Carbon::create($tahunAwal, 7, 1)->startOfDay(),
                Carbon::create($tahunAwal, 12, 31)->endOfDay(),
            ];
        }

        $sekarang = Carbon::now();

        return [
            $sekarang->copy()->startOfYear()->startOfDay(),
            $sekarang->copy()->endOfYear()->endOfDay(),
        ];
    }

    private static function normal(string $teks): string
    {
        $teks = mb_strtolower($teks);
        $teks = str_replace(['’', '‘', '´', '`'], "'", $teks);

        return trim(preg_replace('/\s+/', ' ', $teks));
    }
}
