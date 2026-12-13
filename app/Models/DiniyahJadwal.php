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

    /**
     * Jam ke → waktu sebenarnya. Program kajian memakai TIGA sesi:
     * jam ke-1 = 04.30 (ba'da Subuh), jam ke-2 = 16.30 (ba'da Ashar),
     * jam ke-3 = 19.30 (ba'da Isya).
     */
    public const WAKTU = [
        1 => '04.30',
        2 => '16.30',
        3 => '19.30',
    ];

    /** Label waktu untuk sebuah "jam ke" (mis. 1 → "04.30"). */
    public static function labelJam(?int $jamKe): string
    {
        $jamKe = (int) $jamKe;

        return self::WAKTU[$jamKe] ?? ($jamKe > 0 ? 'jam ke-' . $jamKe : '—');
    }

    public function mapel()
    {
        return $this->belongsTo(DiniyahMapel::class, 'mapel_id');
    }

    public function label(): string
    {
        $hari = self::HARI[(int) $this->hari] ?? '—';
        $label = $hari . ' · ' . self::labelJam($this->jam_ke);

        if ((string) $this->kelas !== '') {
            $label .= ' · Kelas ' . $this->kelas;
        }

        return $label;
    }
}
