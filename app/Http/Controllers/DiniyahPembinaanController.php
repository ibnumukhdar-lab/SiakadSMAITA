<?php

namespace App\Http\Controllers;

use App\Models\DiniyahPembinaan;
use App\Models\DiniyahPeriode;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * PEMBINAAN KHUSUS (8 Des 2026)
 * =====================================================================
 * Menggantikan tampilan rekap kehadiran di rapor diniyah untuk sementara
 * (sistem absensi belum mapan — lihat saklar `tampilkan_kehadiran` di periode).
 *
 * Yang boleh MENGISI: Musyrif/Musyrifah (hanya santri kamar binaannya),
 * Kepala Diniyah, dan Super Admin (semua santri). Peran lain (Kepala Sekolah,
 * Tata Usaha) hanya boleh MELIHAT daftar.
 *
 * Cakupan santri disamakan dengan halaman rapor: `bolehSemuaDiniyah()` atau
 * kamar yang diampu (asrama_kamars.musyrif_id).
 */
class DiniyahPembinaanController extends Controller
{
    /** Batas baris per santri per periode supaya rapor tetap 1 halaman A4. */
    public const MAKS_BARIS = 3;

    public function index(Request $request)
    {
        $pengguna = $request->user();
        $periode = $this->periode($request);

        if (! $periode) {
            return redirect()->route('diniyah.periode')
                ->with('error', 'Belum ada periode diniyah. Buat periode dulu sebelum mengisi pembinaan khusus.');
        }

        $query = Siswa::query()->whereNull('deleted_at')->where('status', 'Aktif');

        if (! $pengguna->bolehSemuaDiniyah()) {
            $query->whereIn('id', $this->idSantriKamar($pengguna) ?: [0]);
        }

        if ($kelas = (string) $request->input('kelas')) {
            $query->where('kelas', $kelas);
        }

        if ($cari = trim((string) $request->input('q'))) {
            $query->where(fn ($w) => $w->where('nama_lengkap', 'like', "%{$cari}%")->orWhere('nisn', 'like', "%{$cari}%"));
        }

        $santri = $query->orderByRaw("CASE kelas WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'nama_arab', 'nisn', 'kelas']);

        $idSantri = $santri->pluck('id')->all() ?: [0];

        // Jumlah baris terisi per santri (untuk penanda "2 pembinaan" / "—").
        $terisi = DiniyahPembinaan::where('periode_id', $periode->id)
            ->whereIn('siswa_id', $idSantri)
            ->selectRaw('siswa_id, COUNT(*) as jumlah')
            ->groupBy('siswa_id')
            ->pluck('jumlah', 'siswa_id');

        return view('diniyah.pembinaan', [
            'periode'     => $periode,
            'periodeList' => DiniyahPeriode::orderByDesc('id')->get(),
            'santri'      => $santri,
            'terisi'      => $terisi,
            'kelas'       => (string) $request->input('kelas'),
            'kelasList'   => Siswa::query()->whereNull('deleted_at')->where('status', 'Aktif')
                                ->select('kelas')->distinct()->orderBy('kelas')->pluck('kelas'),
            'q'           => (string) $request->input('q'),
            'bolehIsi'    => $this->bolehIsi($pengguna),
            'maksBaris'   => self::MAKS_BARIS,
        ]);
    }

    /** Formulir 3 baris untuk satu santri. */
    public function form(Request $request, int $siswa)
    {
        $pengguna = $request->user();
        abort_unless($this->bolehIsi($pengguna), 403);

        $periode = $this->periode($request);
        abort_unless($periode, 404);

        $santri = $this->santriDalamJangkauan($pengguna, $siswa);
        abort_unless($santri, 403);

        $baris = DiniyahPembinaan::untukSiswa($santri->id, $periode->id)->keyBy('urutan');

        return view('diniyah.pembinaan-siswa', [
            'periode'   => $periode,
            'santri'    => $santri,
            'baris'     => $baris,
            'maksBaris' => self::MAKS_BARIS,
        ]);
    }

    public function simpan(Request $request, int $siswa)
    {
        $pengguna = $request->user();
        abort_unless($this->bolehIsi($pengguna), 403);

        $periode = $this->periode($request);
        abort_unless($periode, 404);

        $santri = $this->santriDalamJangkauan($pengguna, $siswa);
        abort_unless($santri, 403);

        $data = $request->validate([
            'judul'         => 'sometimes|array|max:'.self::MAKS_BARIS,
            'judul.*'       => 'nullable|string|max:120',
            'keterangan'    => 'sometimes|array|max:'.self::MAKS_BARIS,
            'keterangan.*'  => 'nullable|string|max:500',
        ]);

        for ($i = 0; $i < self::MAKS_BARIS; $i++) {
            $judul = trim((string) ($data['judul'][$i] ?? ''));
            $ket   = trim((string) ($data['keterangan'][$i] ?? ''));

            $kunci = [
                'siswa_id'   => $santri->id,
                'periode_id' => $periode->id,
                'urutan'     => $i,
            ];

            if ($judul === '' && $ket === '') {
                DiniyahPembinaan::where($kunci)->delete();
                continue;
            }

            DiniyahPembinaan::updateOrCreate($kunci, [
                'judul'      => $judul ?: null,
                'keterangan' => $ket ?: null,
                'dibuat_oleh'=> $pengguna->id,
            ]);
        }

        return redirect()
            ->route('diniyah.pembinaan', ['periode' => $periode->id])
            ->with('success', 'Pembinaan khusus ' . $santri->nama_lengkap . ' disimpan.');
    }

    private function bolehIsi($pengguna): bool
    {
        return (bool) $pengguna?->hasAnyRole(['Super Admin', 'Kepala Diniyah', 'Musyrif']);
    }

    private function periode(Request $request): ?DiniyahPeriode
    {
        $id = (int) $request->input('periode', 0);

        if ($id > 0) {
            return DiniyahPeriode::find($id) ?? DiniyahPeriode::aktifSekarang();
        }

        return DiniyahPeriode::aktifSekarang();
    }

    /** Santri yang boleh disentuh pengguna ini; null bila di luar jangkauan. */
    private function santriDalamJangkauan($pengguna, int $siswaId): ?Siswa
    {
        $query = Siswa::query()->where('id', $siswaId)->whereNull('deleted_at');

        if (! $pengguna->bolehSemuaDiniyah()) {
            $query->whereIn('id', $this->idSantriKamar($pengguna) ?: [0]);
        }

        return $query->first();
    }

    /** ID santri anggota kamar yang diampu (musyrif/musyrifah). */
    private function idSantriKamar($pengguna): array
    {
        $kamarIds = DB::table('asrama_kamars')->where('musyrif_id', $pengguna->id)->pluck('id')->all();

        if ($kamarIds === []) {
            return [];
        }

        return DB::table('asrama_members')
            ->whereIn('kamar_id', $kamarIds)
            ->whereNull('tanggal_keluar')
            ->pluck('student_id')
            ->all();
    }
}
