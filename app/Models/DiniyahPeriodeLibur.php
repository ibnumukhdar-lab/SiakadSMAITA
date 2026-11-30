<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * HARI LIBUR / TIDAK EFEKTIF pada satu periode diniyah (30 Nov 2026).
 * Dipakai saat menyusun pertemuan dan menghitung target pertemuan:
 * tanggal pada daftar ini TIDAK dianggap pertemuan yang seharusnya ada.
 */
class DiniyahPeriodeLibur extends Model
{
    protected $table = 'diniyah_periode_libur';

    protected $guarded = ['id'];

    protected $casts = ['tanggal' => 'date'];

    public function periode()
    {
        return $this->belongsTo(DiniyahPeriode::class, 'periode_id');
    }
}
