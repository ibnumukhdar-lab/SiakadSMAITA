<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * TANDA TANGAN RAPOR DINIYAH — NAMA ARAB KEPALA KULLIYYAT DIINIYYAH (13 Des 2026)
 * =====================================================================
 * Rapor diniyah dicetak dalam bahasa Arab, jadi nama penanda tangan pun ditulis
 * dalam huruf Arab beserta gelarnya. Yang diisi di sini HANYA teks Arab untuk
 * blok tanda tangan rapor — nama resmi akun pengguna di SIAKAD tidak diubah.
 *
 * Disimpan di tabel `pengaturans` (identitas sekolah, satu baris) sebagai
 * `kepala_diniyah_nama_arab` + `kepala_diniyah_gelar_arab`, sehingga nilai yang
 * tercetak selalu satu: tidak bergantung pada akun mana yang kebetulan memegang
 * peran Kepala Diniyah.
 *
 * Hak: izin `kelola-periode-diniyah` (Kepala Diniyah; Super Admin lewat Gate).
 */
class DiniyahTandaTanganController extends Controller
{
    /** Huruf Arab (termasuk harakat & tanda baca Arab) — selain ini ditolak. */
    private const POLA_ARAB = '/^[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}\s\x{060C}\x{061B}.,]*$/u';

    public function index()
    {
        return view('diniyah.tanda-tangan', [
            'judul' => 'Tanda Tangan Rapor',
            'keterangan' => 'Nama Kepala Kulliyyat Diiniyyah dalam huruf Arab untuk blok tanda tangan rapor diniyah. Nama resmi akun tidak berubah.',
            'tab' => 'tanda-tangan',
            'pengaturan' => $this->pengaturan(),
            'namaLatin' => $this->pejabat()?->name,
            'nipa' => $this->pejabat()?->nipa,
        ]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'nama_arab' => ['nullable', 'string', 'max:150', 'regex:' . self::POLA_ARAB],
            'gelar_arab' => ['nullable', 'string', 'max:100', 'regex:' . self::POLA_ARAB],
        ], [
            'nama_arab.regex' => 'Nama Arab hanya boleh berisi huruf Arab (tanpa huruf Latin).',
            'gelar_arab.regex' => 'Gelar Arab hanya boleh berisi huruf Arab (tanpa huruf Latin).',
        ], [
            'nama_arab' => 'nama Arab Kepala Kulliyyat',
            'gelar_arab' => 'gelar Arab',
        ]);

        $nama = trim((string) ($data['nama_arab'] ?? ''));
        $gelar = trim((string) ($data['gelar_arab'] ?? ''));

        // Tanda baca Arab yang sering ikut terbawa saat menempel: rapikan.
        $nama = trim(preg_replace('/\s+/u', ' ', $nama));
        $gelar = trim(preg_replace('/\s+/u', ' ', $gelar));

        DB::transaction(function () use ($nama, $gelar) {
            $p = Pengaturan::query()->first();

            if (! $p) {
                $p = new Pengaturan(['nama_sekolah' => 'SMA IT ARAFAH', 'motto' => 'Cerdas & Beradab']);
            }

            $p->kepala_diniyah_nama_arab = $nama === '' ? null : $nama;
            $p->kepala_diniyah_gelar_arab = $gelar === '' ? null : $gelar;
            $p->save();
        });

        return redirect()->route('diniyah.tanda-tangan')
            ->with('success', $nama === ''
                ? 'Nama Arab dikosongkan — rapor kembali mencetak nama akun Kepala Diniyah.'
                : 'Nama Arab Kepala Kulliyyat disimpan. Rapor diniyah berikutnya langsung memakainya.');
    }

    /** Satu baris identitas sekolah (dibuat kosong bila belum ada). */
    private function pengaturan(): Pengaturan
    {
        return Pengaturan::query()->first() ?? new Pengaturan();
    }

    /** Pemegang peran Kepala Diniyah — hanya untuk menampilkan pembanding nama Latin + NIPA. */
    private function pejabat(): ?object
    {
        return DB::table('users as u')
            ->join('model_has_roles as mr', function ($j) {
                $j->on('mr.model_id', '=', 'u.id')->where('mr.model_type', '=', \App\Models\User::class);
            })
            ->join('roles as r', function ($j) {
                $j->on('r.id', '=', 'mr.role_id')->where('r.name', '=', 'Kepala Diniyah');
            })
            ->select('u.name', 'u.nipa')
            ->orderBy('u.id')
            ->first();
    }
}
