<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KELAS PADA JADWAL & PERTEMUAN DINIYAH (30 Nov 2026)
 * =====================================================================
 * Jadwal kajian berbeda per tingkat: mapel yang sama bisa diajarkan ke kelas
 * X pada Senin pagi dan ke kelas XII pada Jumat malam. Tanpa kolom kelas,
 * satu slot jadwal otomatis berlaku untuk SEMUA kelas mapel itu, sehingga
 * daftar hadir tercampur (mis. Hadist XI + XII dalam satu lembar padahal
 * yang hadir hanya satu tingkat).
 *
 * `kelas` = '' berarti pertemuan untuk semua kelas mapel (perilaku lama).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('diniyah_jadwal')) {
            Schema::table('diniyah_jadwal', function (Blueprint $table) {
                if (! Schema::hasColumn('diniyah_jadwal', 'kelas')) {
                    $table->string('kelas', 20)->default('')->after('mapel_id');
                }
            });

            $this->gantiUnik('diniyah_jadwal', 'diniyah_jadwal_mapel_id_hari_jam_ke_unique', ['mapel_id', 'kelas', 'hari', 'jam_ke']);
        }

        if (Schema::hasTable('diniyah_pertemuan')) {
            Schema::table('diniyah_pertemuan', function (Blueprint $table) {
                if (! Schema::hasColumn('diniyah_pertemuan', 'kelas')) {
                    $table->string('kelas', 20)->default('')->after('mapel_id');
                }
            });

            $this->gantiUnik('diniyah_pertemuan', 'diniyah_pertemuan_mapel_id_tanggal_jam_ke_unique', ['mapel_id', 'kelas', 'tanggal', 'jam_ke']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('diniyah_jadwal') && Schema::hasColumn('diniyah_jadwal', 'kelas')) {
            $this->gantiUnik('diniyah_jadwal', 'diniyah_jadwal_mapel_id_kelas_hari_jam_ke_unique', ['mapel_id', 'hari', 'jam_ke']);

            Schema::table('diniyah_jadwal', function (Blueprint $table) {
                $table->dropColumn('kelas');
            });
        }

        if (Schema::hasTable('diniyah_pertemuan') && Schema::hasColumn('diniyah_pertemuan', 'kelas')) {
            $this->gantiUnik('diniyah_pertemuan', 'diniyah_pertemuan_mapel_id_kelas_tanggal_jam_ke_unique', ['mapel_id', 'tanggal', 'jam_ke']);

            Schema::table('diniyah_pertemuan', function (Blueprint $table) {
                $table->dropColumn('kelas');
            });
        }
    }

    /** Buang indeks unik lama (bila ada) lalu buat yang baru. */
    private function gantiUnik(string $tabel, string $namaLama, array $kolomBaru): void
    {
        try {
            Schema::table($tabel, fn (Blueprint $t) => $t->dropUnique($namaLama));
        } catch (\Throwable $e) {
            // Indeks lama tidak ada (mis. basis data baru) — lanjut saja.
        }

        try {
            Schema::table($tabel, fn (Blueprint $t) => $t->unique($kolomBaru));
        } catch (\Throwable $e) {
            // Indeks baru sudah ada (migrasi dijalankan ulang) — aman.
        }
    }
};
