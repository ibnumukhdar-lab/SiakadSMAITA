<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * JAM KETIGA JADWAL DINIYAH — 16.30 (8 Des 2026)
 * =====================================================================
 * Permintaan pemilik sekolah: jadwal tidak lagi hanya dua jam.
 * Susunan baru (berurutan sesuai waktu):
 *   1 → 04.30 (ba'da Subuh)
 *   2 → 16.30 (ba'da Ashar)
 *   3 → 19.30 (ba'da Isya)
 *
 * Agar urutan menurut `jam_ke` tetap kronologis, sesi 19.30 yang sebelumnya
 * menempati jam ke-2 DIPINDAH ke jam ke-3. Data lama tidak hilang, hanya
 * nomor slotnya bergeser.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 19.30: jam ke-2 → jam ke-3 (dijalankan SEBELUM 16.30 dipakai).
        DB::table('diniyah_jadwal')->where('jam_ke', 2)->update(['jam_ke' => 3]);
        DB::table('diniyah_pertemuan')->where('jam_ke', 2)->update(['jam_ke' => 3]);
    }

    public function down(): void
    {
        // Rollback hanya aman bila belum ada data pada jam ke-2 (16.30).
        $ada16 = DB::table('diniyah_jadwal')->where('jam_ke', 2)->exists()
            || DB::table('diniyah_pertemuan')->where('jam_ke', 2)->exists();

        if ($ada16) {
            throw new RuntimeException('Rollback dibatalkan: sudah ada jadwal/pertemuan pada jam ke-2 (16.30).');
        }

        DB::table('diniyah_jadwal')->where('jam_ke', 3)->update(['jam_ke' => 2]);
        DB::table('diniyah_pertemuan')->where('jam_ke', 3)->update(['jam_ke' => 2]);
    }
};
