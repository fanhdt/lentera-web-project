<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration {
    public function up(): void
    {
        Schema::create('lab_portfolio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('image_url');
            $table->string('category')->nullable();    // portrait, landscape, product, dll
            $table->string('photographer')->nullable();
            $table->date('taken_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
 
            $table->index(['lab_id', 'sort_order']);
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('lab_portfolio');
    }
};