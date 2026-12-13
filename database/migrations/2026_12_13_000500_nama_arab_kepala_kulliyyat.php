<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NAMA ARAB KEPALA KULLIYYAT DIINIYYAH (13 Des 2026)
 * =====================================================================
 * Blok tanda tangan rapor diniyah berbahasa Arab, jadi nama penanda tangan
 * ditulis dalam huruf Arab. Disimpan di tabel identitas sekolah (`pengaturans`)
 * supaya yang mengikat SATU nilai resmi — bukan bergantung pada akun pengguna
 * (peran Kepala Diniyah dipegang lebih dari satu akun sehingga rapor bisa
 * mengambil orang yang salah).
 *
 * Diisi dari halaman Kulliyyat Diiniyyah → Tanda Tangan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturans', function (Blueprint $table) {
            if (! Schema::hasColumn('pengaturans', 'kepala_diniyah_nama_arab')) {
                $table->string('kepala_diniyah_nama_arab', 150)->nullable()->after('sampul_path');
            }
            if (! Schema::hasColumn('pengaturans', 'kepala_diniyah_gelar_arab')) {
                $table->string('kepala_diniyah_gelar_arab', 100)->nullable()->after('kepala_diniyah_nama_arab');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengaturans', function (Blueprint $table) {
            if (Schema::hasColumn('pengaturans', 'kepala_diniyah_gelar_arab')) {
                $table->dropColumn('kepala_diniyah_gelar_arab');
            }
            if (Schema::hasColumn('pengaturans', 'kepala_diniyah_nama_arab')) {
                $table->dropColumn('kepala_diniyah_nama_arab');
            }
        });
    }
};
