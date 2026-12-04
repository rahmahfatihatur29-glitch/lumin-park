<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Mengubah peran 'admin_sales' menjadi 'manager' (Manajer) yang bersifat hanya-lihat,
 * serta memperbarui identitas estate_name bawaan menjadi PT Impian Jaya Bersama.
 */
return new class extends Migration
{
    private const SEMUA_BARU = "ENUM('super_admin','manager','sales','consumer')";
    private const SEMUA_LAMA = "ENUM('super_admin','admin_sales','sales','consumer')";

    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('super_admin','manager','admin_sales','sales','consumer') NOT NULL DEFAULT 'consumer'");

        DB::table('users')
            ->where('role', 'admin_sales')
            ->update(['role' => 'manager']);

        DB::table('users')
            ->where('role', 'manager')
            ->where('name', 'Admin Sales')
            ->update(['name' => 'Manajer']);

        DB::statement('ALTER TABLE users MODIFY role ' . self::SEMUA_BARU . " NOT NULL DEFAULT 'consumer'");

        DB::table('settings')
            ->where('key', 'estate_name')
            ->whereIn('value', ['Perumahan Lumin Park', 'Perumahan Luminpark', 'Luminpark', 'Lumin Park'])
            ->update(['value' => 'PT Impian Jaya Bersama']);
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('super_admin','manager','admin_sales','sales','consumer') NOT NULL DEFAULT 'consumer'");

        DB::table('users')
            ->where('role', 'manager')
            ->update(['role' => 'admin_sales']);

        DB::table('users')
            ->where('role', 'admin_sales')
            ->where('name', 'Manajer')
            ->update(['name' => 'Admin Sales']);

        DB::statement('ALTER TABLE users MODIFY role ' . self::SEMUA_LAMA . " NOT NULL DEFAULT 'consumer'");

        DB::table('settings')
            ->where('key', 'estate_name')
            ->where('value', 'PT Impian Jaya Bersama')
            ->update(['value' => 'Perumahan Lumin Park']);
    }
};
