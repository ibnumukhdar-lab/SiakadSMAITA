<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KALENDER SEMESTER + JADWAL MINGGUAN DINIYAH (30 Nov 2026)
 * =====================================================================
 * Sebelum ini absensi diniyah tidak punya acuan waktu: periode hanya berisi
 * nama/semester, pertemuan dicatat manual satu per satu, sehingga tidak ada
 * angka "pertemuan yang seharusnya ada" dan kehadiran tidak bisa dipastikan.
 *
 * Yang ditambahkan:
 *   1. `diniyah_periode.tanggal_mulai` & `tanggal_selesai` — kalender semester;
 *   2. `diniyah_jadwal` — slot mingguan per mapel (hari + jam ke);
 *   3. `diniyah_periode_libur` — tanggal tidak efektif (libur/ujian);
 *   4. `diniyah_pertemuan.jadwal_id` — penanda pertemuan hasil susun otomatis
 *      (NULL = pertemuan manual, tetap sah).
 *
 * Semua penambahan dijaga `hasColumn/hasTable` karena skema produksi pernah
 * diedit langsung di server (skema drift).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('diniyah_periode')) {
            Schema::table('diniyah_periode', function (Blueprint $table) {
                if (! Schema::hasColumn('diniyah_periode', 'tanggal_mulai')) {
                    $table->date('tanggal_mulai')->nullable()->after('semester');
                }

                if (! Schema::hasColumn('diniyah_periode', 'tanggal_selesai')) {
                    $table->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
                }
            });
        }

        if (! Schema::hasTable('diniyah_jadwal')) {
            Schema::create('diniyah_jadwal', function (Blueprint $table) {
                $table->id();
                $table->foreignId('mapel_id');
                $table->unsignedTinyInteger('hari')->nullable();   // 1=Senin … 7=Ahad
                $table->unsignedTinyInteger('jam_ke')->nullable(); // jam ke-1..20
                $table->timestamps();

                $table->unique(['mapel_id', 'hari', 'jam_ke']);
                $table->index(['hari']);
            });
        }

        if (! Schema::hasTable('diniyah_periode_libur')) {
            Schema::create('diniyah_periode_libur', function (Blueprint $table) {
                $table->id();
                $table->foreignId('periode_id');
                $table->date('tanggal');
                $table->string('keterangan')->nullable();
                $table->timestamps();

                $table->unique(['periode_id', 'tanggal']);
            });
        }

        if (Schema::hasTable('diniyah_pertemuan') && ! Schema::hasColumn('diniyah_pertemuan', 'jadwal_id')) {
            Schema::table('diniyah_pertemuan', function (Blueprint $table) {
                $table->unsignedBigInteger('jadwal_id')->nullable()->after('mapel_id');
                $table->index(['jadwal_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('diniyah_pertemuan') && Schema::hasColumn('diniyah_pertemuan', 'jadwal_id')) {
            Schema::table('diniyah_pertemuan', function (Blueprint $table) {
                $table->dropIndex(['jadwal_id']);
                $table->dropColumn('jadwal_id');
            });
        }

        Schema::dropIfExists('diniyah_periode_libur');
        Schema::dropIfExists('diniyah_jadwal');

        if (Schema::hasTable('diniyah_periode')) {
            Schema::table('diniyah_periode', function (Blueprint $table) {
                if (Schema::hasColumn('diniyah_periode', 'tanggal_selesai')) {
                    $table->dropColumn('tanggal_selesai');
                }

                if (Schema::hasColumn('diniyah_periode', 'tanggal_mulai')) {
                    $table->dropColumn('tanggal_mulai');
                }
            });
        }
    }
};
