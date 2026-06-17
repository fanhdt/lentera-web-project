<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_number', 'lab_id', 'user_id', 'status',
        'notes', 'lab_notes', 'subtotal', 'discount', 'total',
        'completed_at','pickup_deadline'
    ];

    protected $casts = [
        'subtotal'     => 'decimal:2',
        'discount'     => 'decimal:2',
        'total'        => 'decimal:2',
        'completed_at' => 'datetime',
        'pickup_deadline' => 'datetime',
    ];

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ServiceOrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    // Helper methods untuk cek status — dipakai di controller dan Vue (via $order->is_pending)
    public function isPending(): bool    { return $this->status === 'pending'; }
    public function isPaid(): bool       { return $this->status === 'paid'; }
    public function isProcessing(): bool { return $this->status === 'processing'; }
    public function isActive(): bool { return $this->status === 'active'; }
    public function isCompleted(): bool  { return $this->status === 'completed'; }
    public function isCancelled(): bool  { return $this->status === 'cancelled'; }

    public function isExpired(): bool
{
    return $this->status === 'pending'
        && $this->pickup_deadline
        && now()->isAfter($this->pickup_deadline);
}

    // Bisa dibatalkan hanya kalau masih pending atau paid
    public function isCancellable(): bool
    {
        return in_array($this->status, ['pending', 'paid']);
    }

    // Helper untuk logika di Controller
public function isReadyForPickup(): bool
{
    return in_array($this->status, ['approved', 'paid']);
}
}
