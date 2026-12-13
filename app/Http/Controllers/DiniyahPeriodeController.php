<?php

namespace App\Http\Controllers;

use App\Models\DiniyahPeriode;
use Illuminate\Http\Request;

/**
 * PERIODE (SEMESTER) PENILAIAN DINIYAH — dibuka/ditutup Kepala Diniyah.
 * Selama periode belum dibuka, nilai & absensi tetap bisa diisi sebagai draf
 * tetapi diingatkan bahwa sesi belum dibuka (pola yang sama dengan modul Adab).
 */
class DiniyahPeriodeController extends Controller
{
    public function index()
    {
        $periode = DiniyahPeriode::orderByDesc('terbuka')->orderByDesc('id')->get();
        $aktif = DiniyahPeriode::aktifSekarang();

        // Ringkasan kalender per periode (tanggal efektif, libur, pekan efektif).
        $kalender = $periode->mapWithKeys(function ($p) {
            $efektif = $p->tanggalEfektif();

            return [$p->id => (object) [
                'rentang'    => $p->rentang(),
                'libur'      => $p->libur()->orderBy('tanggal')->get(),
                'hariEfektif' => count($efektif),
                'pekan'      => $p->pekanEfektif($efektif),
            ]];
        });

        return view('diniyah.periode', [
            'periode'      => $periode,
            'aktif'        => $aktif,
            'kalender'     => $kalender,
            'semesterList' => DiniyahPeriode::SEMESTER,
            'usulanNama'   => 'Semester ' . (DiniyahPeriode::semesterKalender() === 's1' ? '1' : '2') . ' · ' . DiniyahPeriode::tahunAjaranKalender(),
            'usulanTahun'  => DiniyahPeriode::tahunAjaranKalender(),
            'usulanHijriah' => \App\Support\DiniyahArab::tahunHijriah(),
            'usulanMulai'  => DiniyahPeriode::semesterKalender() === 's1'
                ? now()->setDate((int) now()->format('Y'), 7, 1)->toDateString()
                : now()->setDate((int) now()->format('Y'), 1, 1)->toDateString(),
            'usulanSelesai' => DiniyahPeriode::semesterKalender() === 's1'
                ? now()->setDate((int) now()->format('Y'), 12, 31)->toDateString()
                : now()->setDate((int) now()->format('Y'), 6, 30)->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama'            => 'required|string|max:120',
            'tahun_ajaran'    => 'nullable|string|max:20',
            'semester'        => 'required|in:s1,s2',
            'tahun_hijriah'   => 'nullable|string|max:20',
            'tanggal_mulai'   => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
        ], [], ['tanggal_mulai' => 'tanggal mulai', 'tanggal_selesai' => 'tanggal selesai']);

        DiniyahPeriode::create([
            'nama'          => trim((string) $request->input('nama')),
            'tahun_ajaran'  => trim((string) $request->input('tahun_ajaran')) ?: null,
            'semester'      => $request->input('semester'),
            'tahun_hijriah' => trim((string) $request->input('tahun_hijriah')) ?: null,
            'tanggal_mulai' => $request->input('tanggal_mulai') ?: null,
            'tanggal_selesai' => $request->input('tanggal_selesai') ?: null,
            'terbuka'       => false,
        ]);

        return back()->with('success', 'Periode diniyah dibuat (masih tertutup — buka dulu bila penilaian sudah siap).');
    }

    /** Saklar tampil/tidaknya rekap kehadiran pada rapor periode ini. */
    public function kehadiran(Request $request, $id)
    {
        $periode = DiniyahPeriode::findOrFail($id);

        $periode->update([
            'tampilkan_kehadiran' => $request->boolean('tampilkan_kehadiran'),
        ]);

        return back()->with('success', $periode->fresh()->tampilkan_kehadiran
            ? 'Rekap kehadiran AKAN tampil di rapor ' . $periode->label() . '.'
            : 'Rekap kehadiran tidak ditampilkan di rapor ' . $periode->label() . '.');
    }

    /** Atur kalender semester: tanggal mulai, tanggal selesai, hari libur. */
    public function kalender(Request $request, $id)
    {
        $periode = DiniyahPeriode::findOrFail($id);

        $request->validate([
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
        ], [], ['tanggal_mulai' => 'tanggal mulai', 'tanggal_selesai' => 'tanggal selesai']);

        $periode->update([
            'tanggal_mulai'   => $request->input('tanggal_mulai'),
            'tanggal_selesai' => $request->input('tanggal_selesai'),
        ]);

        return back()->with('success', 'Kalender ' . $periode->label() . ' disimpan: ' . $periode->fresh()->rentang() . ' (' . $periode->fresh()->pekanEfektif() . ' pekan efektif).');
    }

    /** Tambah hari libur / tidak efektif pada periode. */
    public function liburTambah(Request $request, $id)
    {
        $periode = DiniyahPeriode::findOrFail($id);

        $request->validate([
            'tanggal'    => 'required|date',
            'keterangan' => 'nullable|string|max:100',
        ], [], ['tanggal' => 'tanggal libur']);

        $baris = $periode->libur()->firstOrCreate(
            ['tanggal' => $request->input('tanggal')],
            ['keterangan' => trim((string) $request->input('keterangan')) ?: null]
        );

        $pesan = $baris->wasRecentlyCreated
            ? 'Tanggal ' . $baris->tanggal->format('d/m/Y') . ' ditandai libur — tidak dihitung sebagai pertemuan yang seharusnya ada.'
            : 'Tanggal itu sudah ada di daftar libur.';

        return back()->with('success', $pesan);
    }

    public function liburHapus($id, $liburId)
    {
        $periode = DiniyahPeriode::findOrFail($id);
        $libur = $periode->libur()->findOrFail($liburId);
        $tanggal = $libur->tanggal->format('d/m/Y');
        $libur->delete();

        return back()->with('success', 'Tanggal ' . $tanggal . ' dikeluarkan dari daftar libur.');
    }

    public function buka($id)
    {
        $periode = DiniyahPeriode::findOrFail($id);

        // Hanya satu periode yang boleh terbuka supaya angka rapor tidak bercampur.
        DiniyahPeriode::where('id', '!=', $periode->id)->where('terbuka', true)->each(fn ($p) => $p->tutup(auth()->id()));

        $periode->buka(auth()->id());

        return back()->with('success', 'Periode "' . $periode->nama . '" dibuka. Musyrif/musyrifah dapat mengisi nilai & absensi.');
    }

    public function tutup($id)
    {
        $periode = DiniyahPeriode::findOrFail($id);
        $periode->tutup(auth()->id());

        return back()->with('success', 'Periode "' . $periode->nama . '" ditutup.');
    }
}
