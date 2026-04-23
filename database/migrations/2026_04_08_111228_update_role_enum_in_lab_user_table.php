<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Ganti dulu existing 'member' ke 'user' sebelum ubah enum
        DB::statement("UPDATE lab_user SET role = 'user' WHERE role = 'member'");

        DB::statement("ALTER TABLE lab_user MODIFY COLUMN role ENUM('lab_admin', 'user') NOT NULL DEFAULT 'user'");
    }

    public function down(): void
    {
        DB::statement("UPDATE lab_user SET role = 'member' WHERE role = 'user'");

        DB::statement("ALTER TABLE lab_user MODIFY COLUMN role ENUM('lab_admin', 'member') NOT NULL DEFAULT 'member'");
    }
};
