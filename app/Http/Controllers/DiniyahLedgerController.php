<?php

namespace App\Http\Controllers;

use App\Models\DiniyahLedger;
use App\Models\DiniyahLedgerBaris;
use App\Models\DiniyahPeriode;
use App\Models\Pengaturan;
use App\Support\LedgerDiniyah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * LEDGER NILAI DINIYAH PER ANGKATAN (9 Des 2026)
 * =====================================================================
 * Halaman rekap seluruh santri per angkatan + urutan peringkat.
 *  - Angkatan diturunkan otomatis (lihat App\Support\LedgerDiniyah).
 *  - Angka bisa DIKUNCI menjadi snapshot; selama belum dikunci angka
 *    mengikuti nilai terbaru dan ditandai "sementara".
 *  - Peringkat hanya ditampilkan untuk Kepala Diniyah, Kepala Sekolah,
 *    dan Super Admin (usulan pemilik: peringkat sensitif).
 */
class DiniyahLedgerController extends Controller
{
    private const RANKING_ROLES = ['Super Admin', 'Kepala Diniyah', 'Kepala Sekolah'];

    public function index(Request $request)
    {
        $pengguna = $request->user() ?? auth()->user();
        $data = $this->siapkan($request, $pengguna);

        return view('diniyah.ledger', $data);
    }

    /** Cetak (landscape) — data sama dengan halaman, tanpa menu. */
    public function cetak(Request $request)
    {
        $data = $this->siapkan($request, $request->user() ?? auth()->user());
        $data['pengaturan'] = Pengaturan::first();

        return view('diniyah.ledger-cetak', $data);
    }

    /** Ekspor CSV (ringkas) — satu baris per santri. */
    public function ekspor(Request $request)
    {
        $data = $this->siapkan($request, $request->user() ?? auth()->user());
        $nama = 'ledger-diniyah-' . ($data['periode']?->tahun_ajaran ? str_replace('/', '-', $data['periode']->tahun_ajaran) : 'tanpa-periode')
            . '-' . ($data['cara'] ?: 'nol') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $keluar = fopen('php://output', 'w');
            fwrite($keluar, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 (predikat Arab)

            $kepala = ['Angkatan', 'No', 'Nama', 'NISN', 'Kelas', 'Terisi', 'Jumlah Mapel', 'Jumlah Nilai', 'Rata-rata', 'Predikat', 'Predikat (Indonesia)'];

            if ($data['bolehPeringkat']) {
                $kepala[] = 'Peringkat';
            }

            fputcsv($keluar, $kepala);

            foreach ($data['grup'] as $g) {
                foreach ($g['baris'] as $i => $b) {
                    $baris = [
                        $g['angkatan'],
                        $i + 1,
                        $b['nama'],
                        $b['nisn'],
                        $b['kelas'],
                        $b['terisi'] . '/' . $b['jumlah_mapel'],
                        $b['jumlah_mapel'],
                        $b['jumlah_nilai'],
                        $b['rata'] ?? '',
                        $b['predikat'] ?? '',
                        $b['predikat_id'] ?? '',
                    ];

                    if ($data['bolehPeringkat']) {
                        $baris[] = $b['peringkat'] ?? '';
                    }

                    fputcsv($keluar, $baris);
                }
            }

            fclose($keluar);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Kunci angka satu angkatan menjadi snapshot. */
    public function kunci(Request $request)
    {
        $valid = $request->validate([
            'periode_id' => 'required|integer|exists:diniyah_periode,id',
            'angkatan'   => 'required|string|max:20',
            'cara'       => 'nullable|in:nol,abaikan',
        ]);

        $periode = DiniyahPeriode::findOrFail($valid['periode_id']);
        $cara = ($valid['cara'] ?? LedgerDiniyah::CARA_NOL) === LedgerDiniyah::CARA_ABAIKAN
            ? LedgerDiniyah::CARA_ABAIKAN
            : LedgerDiniyah::CARA_NOL;

        $hasil = LedgerDiniyah::hitung($periode, $cara, $valid['angkatan']);
        $grup = $hasil['grup'][$valid['angkatan']] ?? null;

        if (! $grup) {
            return back()->with('error', 'Tidak ada santri pada angkatan tersebut untuk periode ini.');
        }

        DB::transaction(function () use ($periode, $valid, $cara, $grup, $request) {
            $ledger = DiniyahLedger::updateOrCreate(
                ['periode_id' => $periode->id, 'angkatan' => $valid['angkatan'], 'cara_hitung' => $cara],
                [
                    'periode_nama'   => $periode->label(),
                    'jumlah_santri'  => $grup['ringkas']['santri'],
                    'belum_lengkap'  => $grup['ringkas']['belum_lengkap'],
                    'rata_rata'      => $grup['ringkas']['rata'],
                    'tertinggi'      => $grup['ringkas']['tertinggi'],
                    'dibuat_oleh'    => $request->user()?->id,
                    'dibuat_pada'    => now(),
                ]
            );

            $ledger->baris()->delete();

            foreach ($grup['baris'] as $b) {
                DiniyahLedgerBaris::create([
                    'ledger_id'    => $ledger->id,
                    'siswa_id'     => $b['siswa_id'],
                    'nama'         => $b['nama'],
                    'kelas'        => $b['kelas'],
                    'jumlah_mapel' => $b['jumlah_mapel'],
                    'terisi'       => $b['terisi'],
                    'jumlah_nilai' => $b['jumlah_nilai'],
                    'rata'         => $b['rata'],
                    'predikat'     => $b['predikat'],
                    'predikat_id'  => $b['predikat_id'],
                    'peringkat'    => $b['peringkat'],
                    'rincian'      => $b['rincian'],
                ]);
            }
        });

        return back()->with('success', 'Angka angkatan ' . $valid['angkatan'] . ' sudah dikunci (' . count($grup['baris']) . ' santri).');
    }

    /** Lepas kunci: ledger kembali mengikuti nilai terbaru. */
    public function buka(int $id)
    {
        $ledger = DiniyahLedger::find($id);

        if (! $ledger) {
            return back()->with('error', 'Ledger tidak ditemukan.');
        }

        $angkatan = $ledger->angkatan;
        $ledger->baris()->delete();
        $ledger->delete();

        return back()->with('success', 'Kunci ledger angkatan ' . $angkatan . ' dibuka; angka kembali mengikuti nilai terbaru.');
    }

    /** Data siap tampil (dipakai halaman, cetak, dan ekspor). */
    private function siapkan(Request $request, $pengguna): array
    {
        $periodeList = DiniyahPeriode::orderByDesc('id')->get();
        $periode = $this->periode($request, $periodeList);
        $cara = $request->input('cara') === LedgerDiniyah::CARA_ABAIKAN
            ? LedgerDiniyah::CARA_ABAIKAN
            : LedgerDiniyah::CARA_NOL;
        $angkatFilter = trim((string) $request->input('angkatan', ''));
        $tampil = $request->input('tampil') === 'rinci' ? 'rinci' : 'ringkas';

        $hasil = LedgerDiniyah::hitung($periode, $cara, $angkatFilter !== '' ? $angkatFilter : null);

        // Timpa dengan snapshot yang sudah dikunci (kalau ada).
        foreach ($hasil['grup'] as $ang => $grup) {
            $snapshot = DiniyahLedger::with(['baris.siswa', 'pembuat'])
                ->where('periode_id', $periode?->id)
                ->where('angkatan', $ang)
                ->where('cara_hitung', $cara)
                ->first();

            if ($snapshot) {
                $hasil['grup'][$ang] = LedgerDiniyah::dariSnapshot($snapshot);
                $hasil['grup'][$ang]['mapel'] = $grup['mapel'];
            }
        }

        $bolehPeringkat = (bool) ($pengguna && $pengguna->hasAnyRole(self::RANKING_ROLES));

        // Sembunyikan peringkat dari peran yang tidak berhak.
        if (! $bolehPeringkat) {
            foreach ($hasil['grup'] as $ang => $grup) {
                foreach ($grup['baris'] as $i => $b) {
                    $hasil['grup'][$ang]['baris'][$i]['peringkat'] = null;
                }
            }
        }

        $bolehKunci = (bool) ($pengguna && $pengguna->can('kelola-periode-diniyah'));

        return [
            'periode'         => $periode,
            'periodeList'     => $periodeList,
            'grup'            => $hasil['grup'],
            'totalSantri'     => $hasil['total_santri'],
            'daftarAngkatan'  => LedgerDiniyah::daftarAngkatan($periode),
            'angkatFilter'    => $angkatFilter,
            'cara'            => $cara,
            'tampil'          => $tampil,
            'bolehPeringkat'  => $bolehPeringkat,
            'bolehKunci'      => $bolehKunci,
        ];
    }

    private function periode(Request $request, $periodeList): ?DiniyahPeriode
    {
        $id = (int) $request->input('periode', 0);

        if ($id > 0) {
            return $periodeList->firstWhere('id', $id) ?? DiniyahPeriode::aktifSekarang();
        }

        return DiniyahPeriode::aktifSekarang() ?? $periodeList->first();
    }
}
