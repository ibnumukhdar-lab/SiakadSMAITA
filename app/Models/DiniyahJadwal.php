<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * JADWAL MINGGUAN kajian diniyah (30 Nov 2026).
 * Satu baris = satu slot: mapel + hari + jam ke. Dengan kalender semester,
 * slot ini menjadi dasar "pertemuan yang seharusnya ada" (lihat
 * DiniyahPeriode::targetPertemuan() dan DiniyahJadwalController::susun()).
 */
class DiniyahJadwal extends Model
{
    protected $table = 'diniyah_jadwal';

    protected $guarded = ['id'];

    /** 1 = Senin … 7 = Ahad (mengikuti ISO-8601 / date('N')). */
    public const HARI = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Ahad',
    ];

    public function mapel()
    {
        return $this->belongsTo(DiniyahMapel::class, 'mapel_id');
    }

    public function label(): string
    {
        $hari = self::HARI[(int) $this->hari] ?? '—';
        $jam = $this->jam_ke ? 'jam ke-' . $this->jam_ke : 'jam belum diisi';

        return $hari . ' · ' . $jam;
    }
}
