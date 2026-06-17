<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jasa_orders', function (Blueprint $table) {
            $table->id();

            // Relasi ke order pembayaran yang sudah ada
            $table->foreignId('service_order_id')
                  ->constrained('service_orders')
                  ->cascadeOnDelete();

            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            $table->foreignId('lab_id')
                  ->constrained('labs')
                  ->cascadeOnDelete();

            // Kode unik yang ditampilkan ke user
            $table->string('order_code', 32)->unique();

            // Token untuk QR code — diisi setelah pembayaran verified
            $table->string('qr_token', 64)->unique()->nullable();

            // Alur status lengkap
            $table->enum('status', [
                'pending',    // belum bayar
                'paid',       // sudah bayar, QR sudah terbit
                'checked_in', // user sudah datang, scan QR
                'shooting',   // sesi foto berlangsung
                'uploading',  // fotografer upload foto mentah
                'selecting',  // user sedang pilih foto
                'editing',    // editor sedang proses
                'completed',  // selesai, user bisa download
                'cancelled',
            ])->default('pending');

            // Dari paket layanan
            $table->unsignedSmallInteger('total_snaps')->default(0);  // total foto diambil
            $table->unsignedSmallInteger('select_limit')->default(10); // kuota pilih user

            // Timestamps kejadian penting
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('shooting_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            // Jadwal hapus otomatis = completed_at + 7 hari
            $table->timestamp('files_delete_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jasa_orders');
    }
};