<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Bagian C: Mutabaah Amalan Sunnah pada penilaian karakter.
 *
 * Menambah jenis penilaian baru `mutabaah` pada master pertanyaan (penilaian_kriteria)
 * dan lembar penilaian (penilaian_sesi), lalu mengisi pertanyaan awal yang bisa
 * diubah/dihapus lewat menu Pertanyaan & Ambang seperti Adab dan Keasramaan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE penilaian_kriteria MODIFY COLUMN jenis ENUM('adab','keasramaan','mutabaah') NOT NULL");
        DB::statement("ALTER TABLE penilaian_sesi MODIFY COLUMN jenis ENUM('adab','keasramaan','mutabaah') NOT NULL");

        if (DB::table('penilaian_kriteria')->where('jenis', 'mutabaah')->count() === 0) {
            $kriteriaMutabaah = [
                'Shalat tahajud / qiyamul lail',
                'Shalat dhuha',
                'Puasa sunnah (Senin–Kamis)',
                'Tilawah / membaca Al-Qur\'an setiap hari',
                'Dzikir pagi dan petang',
                'Shalat sunnah rawatib (qabliyah/ba\'diyah)',
                'Sedekah / berbagi kepada yang membutuhkan',
                'Membantu orang tua dan guru tanpa diminta',
            ];

            foreach ($kriteriaMutabaah as $i => $pertanyaan) {
                DB::table('penilaian_kriteria')->updateOrInsert(
                    ['jenis' => 'mutabaah', 'pertanyaan' => $pertanyaan],
                    ['urutan' => $i + 1, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }

    public function down(): void
    {
        $adaJawaban = DB::table('penilaian_jawaban as j')
            ->join('penilaian_sesi as s', 's.id', '=', 'j.sesi_id')
            ->where('s.jenis', 'mutabaah')
            ->exists();

        if (! $adaJawaban) {
            DB::table('penilaian_sesi')->where('jenis', 'mutabaah')->delete();
            DB::table('penilaian_kriteria')->where('jenis', 'mutabaah')->delete();

            DB::statement("ALTER TABLE penilaian_kriteria MODIFY COLUMN jenis ENUM('adab','keasramaan') NOT NULL");
            DB::statement("ALTER TABLE penilaian_sesi MODIFY COLUMN jenis ENUM('adab','keasramaan') NOT NULL");
        }
    }
};
