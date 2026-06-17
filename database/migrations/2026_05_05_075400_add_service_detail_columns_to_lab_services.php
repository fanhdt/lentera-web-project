<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_services', function (Blueprint $table) {
            // Cek dulu sebelum tambah agar tidak error jika sudah ada
            if (!Schema::hasColumn('lab_services', 'duration')) {
                $table->string('duration')->nullable()->after('external_link');
            }
            if (!Schema::hasColumn('lab_services', 'session_count')) {
                $table->unsignedInteger('session_count')->nullable()->after('duration');
            }
            if (!Schema::hasColumn('lab_services', 'notes')) {
                $table->text('notes')->nullable()->after('session_count');
            }
            if (!Schema::hasColumn('lab_services', 'equipment')) {
                $table->json('equipment')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('lab_services', 'gallery')) {
                $table->json('gallery')->nullable()->after('equipment');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lab_services', function (Blueprint $table) {
            $table->dropColumn(['duration', 'session_count', 'notes', 'equipment', 'gallery']);
        });
    }
};