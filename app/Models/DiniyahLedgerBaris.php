<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu baris snapshot ledger: angka seorang santri pada saat dikunci. */
class DiniyahLedgerBaris extends Model
{
    protected $table = 'diniyah_ledger_baris';

    protected $guarded = ['id'];

    protected $casts = [
        'rincian'       => 'array',
        'rata'          => 'integer',
        'terisi'        => 'integer',
        'jumlah_mapel'  => 'integer',
        'jumlah_nilai'  => 'integer',
        'peringkat'     => 'integer',
    ];

    public function ledger()
    {
        return $this->belongsTo(DiniyahLedger::class, 'ledger_id');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }
}
