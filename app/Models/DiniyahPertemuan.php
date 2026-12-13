<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * PERTEMUAN kajian diniyah: satu tanggal + satu mapel + jam ke-.
 * Dasar pencatatan absensi; materi dicatat di sini juga.
 */
class DiniyahPertemuan extends Model
{
    protected $table = 'diniyah_pertemuan';

    protected $guarded = ['id'];

    protected $casts = ['tanggal' => 'date'];

    public function mapel()
    {
        return $this->belongsTo(DiniyahMapel::class, 'mapel_id');
    }

    public function absensi()
    {
        return $this->hasMany(DiniyahAbsensi::class, 'pertemuan_id');
    }

    public function jadwal()
    {
        return $this->belongsTo(DiniyahJadwal::class, 'jadwal_id');
    }

    /** Waktu sesi berdasarkan "jam ke" (1 → 04.30, 2 → 16.30, 3 → 19.30). */
    public function jamLabel(): string
    {
        return DiniyahJadwal::labelJam($this->jam_ke);
    }

    /**
     * Jumlah pertemuan yang SEHARUSNYA diikuti seorang santri pada satu periode:
     * semua pertemuan dari mapel yang mencakup kelasnya. Dipakai rapor untuk
     * memastikan "hadir x dari N" punya penyebut yang jelas.
     */
    public static function jumlahUntukSiswa(int $siswaId, ?int $periodeId = null): int
    {
        $kelas = DB::table('siswas')->where('id', $siswaId)->value('kelas');

        if (! $kelas) {
            return 0;
        }

        $mapelIds = DB::table('diniyah_mapel_kelas')->where('kelas', $kelas)->pluck('mapel_id')->all();

        if ($mapelIds === []) {
            return 0;
        }

        return static::query()
            ->whereIn('mapel_id', $mapelIds)
            ->where(fn ($q) => $q->where('kelas', '')->orWhere('kelas', $kelas))
            ->when($periodeId, fn ($q) => $q->where('periode_id', $periodeId))
            ->count();
    }

    /** Rekap status pada pertemuan ini. */
    public function rekap(): array
    {
        $hasil = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0];

        foreach ($this->absensi()->selectRaw('status, COUNT(*) as j')->groupBy('status')->get() as $b) {
            $hasil[$b->status] = (int) $b->j;
        }

        return $hasil;
    }

    /** Ringkas: '12 hadir · 1 sakit' untuk daftar pertemuan. */
    public function ringkasRekap(): string
    {
        $r = $this->rekap();

        return "{$r['hadir']} hadir · {$r['sakit']} sakit · {$r['izin']} izin · {$r['alpa']} alpa";
    }
}
