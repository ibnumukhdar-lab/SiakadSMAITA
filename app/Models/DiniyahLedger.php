<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * SNAPSHOT (ledger terkunci) rekap nilai diniyah satu periode + satu angkatan.
 * Dibuat saat Kepala Diniyah menekan "Kunci angka"; isinya tidak berubah
 * walau nilai sesudahnya dikoreksi. "Hitung ulang" menimpa snapshot lama.
 */
class DiniyahLedger extends Model
{
    protected $table = 'diniyah_ledger';

    protected $guarded = ['id'];

    protected $casts = [
        'dibuat_pada'  => 'datetime',
        'rata_rata'    => 'float',
        'jumlah_santri' => 'integer',
        'belum_lengkap' => 'integer',
        'tertinggi'    => 'integer',
    ];

    public function baris()
    {
        return $this->hasMany(DiniyahLedgerBaris::class, 'ledger_id')->orderBy('peringkat')->orderBy('nama');
    }

    public function periode()
    {
        return $this->belongsTo(DiniyahPeriode::class, 'periode_id');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
