<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * MATA PELAJARAN kajian diniyah — ditetapkan Kepala Diniyah.
 * Guru pengampu boleh berasal dari database guru (`guru_id`) atau diketik
 * manual (`guru_nama`) bila pengampunya bukan pengguna SIAKAD.
 */
class DiniyahMapel extends Model
{
    /**
     * Kelompok santri pemakai mapel. Ini yang mencegah mapel dobel di rapor:
     * mapel yang sama untuk putra dan putri dibuat SATU baris per kelompok,
     * bukan dua baris nama sama yang dua-duanya tampil.
     */
    public const UNTUK = [
        'semua' => 'Semua santri',
        'putra' => 'Putra saja',
        'putri' => 'Putri saja',
    ];

    protected $table = 'diniyah_mapels';

    protected $guarded = ['id'];

    public function kelas()
    {
        return $this->hasMany(DiniyahMapelKelas::class, 'mapel_id');
    }

    /** Label kelompok santri ("Semua santri" bila kolom kosong). */
    public function untukLabel(): string
    {
        return self::UNTUK[$this->untuk ?: 'semua'] ?? self::UNTUK['semua'];
    }

    /** Apakah santri dengan jenis kelamin ini ikut mapel? (`jk`: Laki-laki / Perempuan) */
    public function berlakuUntuk(?string $jk): bool
    {
        return match ($this->untuk ?: 'semua') {
            'putra' => $jk === 'Laki-laki',
            'putri' => $jk === 'Perempuan',
            default => true,
        };
    }


    public function guru()
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function scopeAktif($q)
    {
        return $q->where('status', 'aktif');
    }

    /** Nama guru yang ditampilkan di daftar & rapor. */
    public function guruTampil(): string
    {
        if ($this->guru_id && $this->guru) {
            return $this->guru->name;
        }

        return $this->guru_nama ?: '— belum ditetapkan —';
    }

    public function guruNipaTampil(): ?string
    {
        if ($this->guru_id && $this->guru) {
            return $this->guru->nipa;
        }

        return $this->guru_nipa;
    }

    /** Daftar nama kelas tempat mapel ini berlaku, mis. ['X','XI']. */
    public function daftarKelas(): array
    {
        return $this->kelas()->orderBy('kelas')->pluck('kelas')->all();
    }

    /** ID santri yang ikut mapel ini (ditarik dari kelasnya, bukan diketik ulang). */
    public function santriIds(): array
    {
        $kelas = $this->daftarKelas();

        if ($kelas === []) {
            return [];
        }

        $untuk = $this->untuk ?: 'semua';

        return Siswa::query()
            ->whereNull('deleted_at')
            ->where('status', 'Aktif')
            ->whereIn('kelas', $kelas)
            ->when($untuk === 'putra', fn ($q) => $q->where('jk', 'Laki-laki'))
            ->when($untuk === 'putri', fn ($q) => $q->where('jk', 'Perempuan'))
            ->orderByRaw("CASE kelas WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
            ->orderBy('nama_lengkap')
            ->pluck('id')
            ->all();
    }

    /** Santri yang boleh disentuh pengguna ini (musyrif/musyrifah = kamar binaannya).
     *  $kelas diisi bila pertemuan hanya untuk satu tingkat (jadwal per kelas). */
    public function santriUntukPengguna(?User $pengguna, string $kelas = ''): array
    {
        $semua = $this->santriIds();

        if ($kelas !== '') {
            $semua = Siswa::query()
                ->whereIn('id', $semua === [] ? [0] : $semua)
                ->where('kelas', $kelas)
                ->pluck('id')
                ->all();
        }

        if (! $pengguna || $pengguna->bolehSemuaDiniyah()) {
            return $semua;
        }

        $kamarIds = DB::table('asrama_kamars')->where('musyrif_id', $pengguna->id)->pluck('id')->all();

        if ($kamarIds === []) {
            return [];
        }

        return DB::table('asrama_members')
            ->whereIn('kamar_id', $kamarIds)
            ->whereNull('tanggal_keluar')
            ->whereIn('student_id', $semua)
            ->pluck('student_id')
            ->all();
    }
}
