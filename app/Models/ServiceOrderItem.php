<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceOrderItem extends Model
{
    protected $fillable = [
        'service_order_id', 'lab_service_id',
        'service_name', 'price', 'unit', 'quantity', 'days', 'subtotal', 
    ];

    protected $casts = [
        'price'    => 'decimal:2',
        'subtotal' => 'decimal:2',
        'quantity' => 'integer',
    ];

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }

    // Relasi ke LabService — nullable karena service bisa dihapus,
    // tapi data snapshot (service_name, price) tetap ada di tabel ini
    public function labService(): BelongsTo
    {
        return $this->belongsTo(LabService::class);
    }
}
