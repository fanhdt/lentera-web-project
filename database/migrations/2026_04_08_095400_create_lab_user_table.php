<?php
// database/migrations/2024_01_01_000003_create_lab_user_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // role spesifik di lab ini
            $table->enum('role', ['lab_admin', 'member'])->default('member');
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            // satu user tidak bisa punya dua entri di lab yang sama
            $table->unique(['lab_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_user');
    }
};
