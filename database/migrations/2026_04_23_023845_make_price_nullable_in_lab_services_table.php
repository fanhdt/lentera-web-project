<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::table('lab_services', function (Blueprint $table) {
        $table->decimal('price', 12, 2)->nullable()->change();
    });
}

public function down(): void
{
    Schema::table('lab_services', function (Blueprint $table) {
        $table->decimal('price', 12, 2)->default(0)->change();
    });
}
};
