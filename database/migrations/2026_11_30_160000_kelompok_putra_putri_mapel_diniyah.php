<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MAPEL KHUSUS PUTRA / PUTRI (30 Nov 2026)
 * Kadang mapel yang sama diajar guru berbeda untuk putra dan putri (mis. NAHWU
 * putra oleh Fahrizal, putri oleh Afifah). Dulu dibuat DUA baris mapel dengan
 * nama sama, sehingga di rapor muncul dua kali. Kolom `untuk` membuat pembeda
 * itu resmi: satu mapel berlaku untuk semua / putra saja / putri saja, dan
 * daftar santri, absensi, serta rapor menyaring menurut `siswas.jk`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('diniyah_mapels', 'untuk')) {
            Schema::table('diniyah_mapels', function (Blueprint $table) {
                $table->string('untuk', 10)->default('semua')->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('diniyah_mapels', 'untuk')) {
            Schema::table('diniyah_mapels', function (Blueprint $table) {
                $table->dropColumn('untuk');
            });
        }
    }
};
