<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration {
    public function up(): void
    {
        Schema::create('lab_equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_id')->constrained()->cascadeOnDelete();
            $table->string('name');                                           // 'Canon EOS R5'
            $table->string('category');                                       // camera/lens/lighting/studio
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedSmallInteger('available')->default(1);
            $table->enum('condition', ['good', 'fair', 'maintenance'])->default('good');
            $table->text('notes')->nullable();
            $table->timestamps();
 
            $table->index(['lab_id', 'category']);
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('lab_equipment');
    }
};