<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PEMBINAAN KHUSUS + SAKLAR REKAP KEHADIRAN (8 Des 2026)
 * =====================================================================
 * Permintaan pemilik sekolah:
 *   1. Bagian "سجلّ الحضور والغياب" di rapor diniyah TIDAK selalu ditampilkan —
 *      sistem absensi belum mapan, jadi cukup saklar per periode.
 *   2. Sebagai gantinya: pembinaan khusus (mis. تحسين القراءة) yang judulnya
 *      boleh diisi atau dikosongkan, dan hanya ada pada santri yang memang
 *      mendapat jam pembinaan.
 *
 * Aman diulang: semua pembuatan/penambahan dicek hasTable/hasColumn.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('diniyah_pembinaan')) {
            Schema::create('diniyah_pembinaan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('siswa_id');
                $table->foreignId('periode_id');
                $table->unsignedTinyInteger('urutan')->default(0); // 0..2 (maks 3 baris)
                $table->string('judul', 120)->nullable();          // mis. تحسين القراءة
                $table->string('keterangan', 500)->nullable();
                $table->foreignId('dibuat_oleh')->nullable();
                $table->timestamps();

                $table->unique(['siswa_id', 'periode_id', 'urutan']);
                $table->index(['periode_id', 'siswa_id']);
            });
        }

        if (Schema::hasTable('diniyah_periode') && ! Schema::hasColumn('diniyah_periode', 'tampilkan_kehadiran')) {
            Schema::table('diniyah_periode', function (Blueprint $table) {
                $table->boolean('tampilkan_kehadiran')->default(false)->after('terbuka');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('diniyah_periode') && Schema::hasColumn('diniyah_periode', 'tampilkan_kehadiran')) {
            Schema::table('diniyah_periode', function (Blueprint $table) {
                $table->dropColumn('tampilkan_kehadiran');
            });
        }

        Schema::dropIfExists('diniyah_pembinaan');
    }
};
