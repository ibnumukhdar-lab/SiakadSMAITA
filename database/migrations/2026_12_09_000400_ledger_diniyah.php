<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LEDGER NILAI DINIYAH PER ANGKATAN (9 Des 2026)
 * =====================================================================
 * Keputusan pemilik:
 *   - Angkatan diturunkan otomatis: `siswas.thn_masuk` bila terisi,
 *     kalau kosong = tahun awal tahun ajaran − (tingkat − 1).
 *   - Nilai yang belum diisi dihitung 0 (mendorong kelengkapan), dan
 *     kelengkapannya ditampilkan di kolom "terisi x/y".
 *   - Angka & peringkat bisa DIKUNCI per periode+angkatan (snapshot) supaya
 *     koreksi nilai sesudahnya tidak mengubah ledger yang sudah diumumkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('diniyah_ledger')) {
            Schema::create('diniyah_ledger', function (Blueprint $table) {
                $table->id();
                $table->foreignId('periode_id');
                $table->string('periode_nama')->nullable();
                $table->string('angkatan', 20);
                $table->string('cara_hitung', 12)->default('nol'); // nol | abaikan
                $table->unsignedSmallInteger('jumlah_santri')->default(0);
                $table->unsignedSmallInteger('belum_lengkap')->default(0);
                $table->decimal('rata_rata', 5, 2)->nullable();
                $table->unsignedTinyInteger('tertinggi')->nullable();
                $table->foreignId('dibuat_oleh')->nullable();
                $table->timestamp('dibuat_pada')->nullable();
                $table->timestamps();

                $table->unique(['periode_id', 'angkatan', 'cara_hitung'], 'ledger_unik');
            });
        }

        if (! Schema::hasTable('diniyah_ledger_baris')) {
            Schema::create('diniyah_ledger_baris', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ledger_id');
                $table->foreignId('siswa_id');
                $table->string('nama')->nullable();     // disalin saat dikunci
                $table->string('kelas', 20)->nullable();
                $table->unsignedSmallInteger('jumlah_mapel')->default(0);
                $table->unsignedSmallInteger('terisi')->default(0);
                $table->unsignedSmallInteger('jumlah_nilai')->default(0);
                $table->unsignedTinyInteger('rata')->nullable();
                $table->string('predikat', 30)->nullable();
                $table->string('predikat_id', 30)->nullable();
                $table->unsignedSmallInteger('peringkat')->nullable();
                $table->json('rincian')->nullable();    // mapel_id => nilai
                $table->timestamps();

                $table->unique(['ledger_id', 'siswa_id'], 'ledger_baris_unik');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('diniyah_ledger_baris');
        Schema::dropIfExists('diniyah_ledger');
    }
};
