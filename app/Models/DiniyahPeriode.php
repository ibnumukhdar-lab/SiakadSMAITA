<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * PERIODE (semester) penilaian diniyah — sama polanya dengan PenilaianPeriode.
 * Hanya Kepala Diniyah (izin `kelola-periode-diniyah`) yang membuka/menutup.
 */
class DiniyahPeriode extends Model
{
    protected $table = 'diniyah_periode';

    protected $guarded = ['id'];

    protected $casts = [
        'terbuka' => 'boolean',
        'tampilkan_kehadiran' => 'boolean',
        'dibuka_pada' => 'datetime',
        'ditutup_pada' => 'datetime',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public const SEMESTER = [
        's1' => 'Semester 1 · Juli–Desember',
        's2' => 'Semester 2 · Januari–Juni',
    ];

    /** Periode yang sedang terbuka (biasanya satu). */
    public static function terbukaSekarang(): ?self
    {
        return static::where('terbuka', true)->orderByDesc('id')->first();
    }

    /** Periode aktif = yang terbuka, kalau tidak ada pakai yang terakhir. */
    public static function aktifSekarang(): ?self
    {
        return static::terbukaSekarang() ?? static::orderByDesc('id')->first();
    }

    public function buka(?int $userId = null): void
    {
        $this->update([
            'terbuka' => true,
            'dibuka_oleh' => $userId,
            'dibuka_pada' => now(),
        ]);
    }

    public function tutup(?int $userId = null): void
    {
        $this->update([
            'terbuka' => false,
            'ditutup_oleh' => $userId,
            'ditutup_pada' => now(),
        ]);
    }

    public function label(): string
    {
        // Hindari pengulangan tahun ajaran bila namanya sudah memuatnya
        // (mis. nama "Semester 1 · 2026/2027" + tahun_ajaran "2026/2027").
        if ($this->tahun_ajaran && ! str_contains((string) $this->nama, (string) $this->tahun_ajaran)) {
            return $this->nama . ' · ' . $this->tahun_ajaran;
        }

        return $this->nama;
    }

    /** Semester berjalan menurut kalender (Juli–Desember = s1). */
    public static function semesterKalender(): string
    {
        return (int) now()->format('n') >= 7 ? 's1' : 's2';
    }

    /** Tahun ajaran berjalan, mis. "2026/2027". */
    public static function tahunAjaranKalender(): string
    {
        $tahun = (int) now()->format('Y');
        $awal = (int) now()->format('n') >= 7 ? $tahun : $tahun - 1;

        return $awal . '/' . ($awal + 1);
    }

    // =================================================================
    //  KALENDER SEMESTER (30 Nov 2026)
    //  Tanpa kalender, "pertemuan yang seharusnya ada" tidak bisa dihitung
    //  dan kehadiran santri tidak bisa dipastikan.
    // =================================================================

    /** Hari libur / tidak efektif pada periode ini. */
    public function libur()
    {
        return $this->hasMany(DiniyahPeriodeLibur::class, 'periode_id');
    }

    /** Jadwal mingguan seluruh mapel aktif pada periode ini. */
    public function jadwal()
    {
        return DiniyahJadwal::whereIn(
            'mapel_id',
            DiniyahMapel::aktif()->pluck('id')->all() ?: [0]
        );
    }

    /** Kalender sudah diisi (tanggal mulai & selesai, urutan benar)? */
    public function punyaKalender(): bool
    {
        return $this->tanggal_mulai && $this->tanggal_selesai
            && $this->tanggal_selesai->gte($this->tanggal_mulai);
    }

    /** Label rentang, mis. "06/07/2026 – 31/12/2026", atau null bila kosong. */
    public function rentang(): ?string
    {
        if (! $this->punyaKalender()) {
            return null;
        }

        return $this->tanggal_mulai->format('d/m/Y') . ' – ' . $this->tanggal_selesai->format('d/m/Y');
    }

    /**
     * Semua tanggal efektif (Y-m-d) dalam kalender, TANPA hari libur.
     * Dipakai untuk menyusun pertemuan dan menghitung target.
     */
    public function tanggalEfektif(): array
    {
        if (! $this->punyaKalender()) {
            return [];
        }

        $libur = [];
        foreach ($this->libur()->pluck('tanggal') as $t) {
            $libur[$t instanceof \DateTimeInterface ? $t->format('Y-m-d') : substr((string) $t, 0, 10)] = true;
        }

        $hasil = [];
        $kursor = $this->tanggal_mulai->copy();

        while ($kursor->lte($this->tanggal_selesai)) {
            $kunci = $kursor->toDateString();

            if (! isset($libur[$kunci])) {
                $hasil[] = $kunci;
            }

            $kursor->addDay();
        }

        return $hasil;
    }

    /** Jumlah pekan efektif (pekan yang masih punya hari efektif). */
    public function pekanEfektif(?array $tanggalEfektif = null): int
    {
        $tanggal = $tanggalEfektif ?? $this->tanggalEfektif();

        if ($tanggal === []) {
            return 0;
        }

        $pekan = [];

        foreach ($tanggal as $t) {
            $pekan[date('o-W', strtotime($t))] = true;
        }

        return count($pekan);
    }

    /**
     * Berapa kali satu mapel SEHARUSNYA bertemu pada periode ini:
     * slot jadwal mingguan × tanggal efektif (hari libur sudah dikeluarkan).
     * Mapel tanpa jadwal = 0 — jangan menebak; isi jadwalnya dulu.
     */
    public function targetPertemuan(DiniyahMapel $mapel, ?array $tanggalEfektif = null, string $kelas = ''): int
    {
        $efektif = $tanggalEfektif ?? $this->tanggalEfektif();

        if ($efektif === []) {
            return 0;
        }

        $slot = DiniyahJadwal::where('mapel_id', $mapel->id)
            ->when($kelas !== '', fn ($q) => $q->where(fn ($w) => $w->where('kelas', '')->orWhere('kelas', $kelas)))
            ->get();

        if ($slot->isEmpty()) {
            return 0;
        }

        $perHari = [];

        foreach ($efektif as $t) {
            $hari = (int) date('N', strtotime($t));
            $perHari[$hari] = ($perHari[$hari] ?? 0) + 1;
        }

        $jumlah = 0;

        foreach ($slot as $s) {
            $jumlah += $perHari[(int) $s->hari] ?? 0;
        }

        return $jumlah;
    }
}
