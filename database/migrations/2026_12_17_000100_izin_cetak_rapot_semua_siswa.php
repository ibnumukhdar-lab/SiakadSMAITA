<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * CETAK RAPOT SEMUA SISWA (17 Des 2026) — permintaan Fahri.
 *
 * Musyrif/musyrifah sebelumnya hanya bisa mencetak rapot santri di kamar
 * binaannya (Adab & Keasramaan + Diniyah) atau grup binaannya (Student Root).
 * Izin baru `cetak-rapot-semua-siswa` memberanikan mereka mencetak rapot
 * SELURUH santri pada ketiga jenis rapot. Hak mengisi nilai/absensi TIDAK
 * berubah (tetap kamar binaan masing-masing).
 */
return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => 'cetak-rapot-semua-siswa', 'guard_name' => 'web']);

        $role = Role::where('name', 'Musyrif')->first();

        if ($role && ! $role->hasPermissionTo('cetak-rapot-semua-siswa')) {
            $role->givePermissionTo('cetak-rapot-semua-siswa');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::where('name', 'Musyrif')->first();

        if ($role && $role->hasPermissionTo('cetak-rapot-semua-siswa')) {
            $role->revokePermissionTo('cetak-rapot-semua-siswa');
        }

        Permission::where('name', 'cetak-rapot-semua-siswa')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
