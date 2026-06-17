<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jasa_photos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('jasa_order_id')
                  ->constrained('jasa_orders')
                  ->cascadeOnDelete();

            // Path file di storage — relatif dari disk 'public'
            // Contoh: jasa/2024/abc123/raw/foto-001.jpg
            $table->string('file_path');
            $table->string('thumbnail_path')->nullable();

            // Path foto hasil edit oleh editor
            $table->string('final_path')->nullable();

            // Status foto dalam pipeline
            $table->enum('status', [
                'raw',      // baru diupload fotografer
                'selected', // dipilih user
                'editing',  // sedang diedit
                'final',    // sudah ada hasil edit
            ])->default('raw');

            // Flag aksi user
            $table->boolean('is_selected')->default(false);
            $table->boolean('is_downloaded')->default(false);
            $table->boolean('is_printed')->default(false);

            // Untuk sorting galeri
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jasa_photos');
    }
};