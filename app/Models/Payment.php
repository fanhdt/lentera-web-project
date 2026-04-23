<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'service_order_id', 'payment_number', 'status',
        'amount', 'snap_token', 'transaction_id',
        'payment_type', 'midtrans_response', 'paid_at', 'expired_at',
    ];

    protected $casts = [
        'amount'             => 'decimal:2',
        'midtrans_response'  => 'array',
        'paid_at'            => 'datetime',
        'expired_at'         => 'datetime',
    ];

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }

    public function isPaid(): bool    { return $this->status === 'paid'; }
    public function isPending(): bool { return $this->status === 'pending'; }
    public function isExpired(): bool { return $this->status === 'expired'; }
}
