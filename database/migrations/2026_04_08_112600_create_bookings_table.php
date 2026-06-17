<?php
// database/migrations/xxxx_create_bookings_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // kode booking, misal: BK-20260408-0001
            $table->foreignId('lab_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->enum('type', ['free', 'paid'])->default('free');
            $table->enum('status', [
            'pending',
            'approved',
            'active',     // <-- Tambahan untuk status Check-in
            'completed',  // <-- Tambahan untuk status Check-out
            'rejected',
            'cancelled'
            ])->default('pending');
            $table->string('purpose'); // keperluan booking
            $table->text('notes')->nullable();
            $table->decimal('total_price', 10, 2)->default(0);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reject_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
