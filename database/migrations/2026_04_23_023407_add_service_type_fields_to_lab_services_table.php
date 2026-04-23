<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_services', function (Blueprint $table) {
            // Tipe layanan: sewa atau jasa
            $table->enum('type', ['sewa', 'jasa'])->default('jasa')->after('description');

            // Sewa: harga per hari & stok unit
            $table->decimal('price_per_day', 12, 2)->nullable()->after('price');
            $table->unsignedInteger('stock')->nullable()->after('price_per_day');

            // Jasa: link eksternal (opsional)
            $table->string('external_link')->nullable()->after('stock');

            // Gambar layanan
            $table->string('image')->nullable()->after('external_link');
        });
    }

    public function down(): void
    {
        Schema::table('lab_services', function (Blueprint $table) {
            $table->dropColumn(['type', 'price_per_day', 'stock', 'external_link', 'image']);
        });
    }
};
