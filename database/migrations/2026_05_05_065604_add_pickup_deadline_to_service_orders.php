<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // database/migrations/xxxx_add_pickup_deadline_to_service_orders.php
public function up(): void
{
    Schema::table('service_orders', function (Blueprint $table) {
        $table->timestamp('pickup_deadline')->nullable()->after('total');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_orders', function (Blueprint $table) {
            //
        });
    }
};
