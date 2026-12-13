<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * PEMBINAAN KHUSUS (8 Des 2026)
 * =====================================================================
 * Jam pembinaan perbaikan bacaan Al-Qur'an untuk santri tertentu — mis.
 * تحسين القراءة. Satu santri bisa punya beberapa baris (maks 3) per periode;
 * judul boleh kosong, keterangan boleh kosong. Tidak semua santri punya.
 */
class DiniyahPembinaan extends Model
{
    protected $table = 'diniyah_pembinaan';

    protected $guarded = ['id'];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function periode()
    {
        return $this->belongsTo(DiniyahPeriode::class, 'periode_id');
    }

    /** Baris pembinaan satu santri pada satu periode, urut. */
    public static function untukSiswa(int $siswaId, ?int $periodeId)
    {
        if (! $periodeId) {
            return collect();
        }

        return static::where('siswa_id', $siswaId)
            ->where('periode_id', $periodeId)
            ->orderBy('urutan')
            ->get();
    }
}
