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
        Schema::create('lab_services', function (Blueprint $table) {
    $table->id();
    $table->foreignId('lab_id')->constrained()->cascadeOnDelete();
    $table->string('name');
    $table->string('slug');
    $table->text('description')->nullable();
    $table->decimal('price', 12, 2);
    $table->string('unit')->default('test'); // per test, per sampel, dll
    $table->integer('duration_days')->default(1); // estimasi selesai
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();


});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_services');
    }
};
