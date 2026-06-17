<?php
// app/Models/Booking.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'lab_id', 'user_id', 'date', 'start_time', 'end_time',
        'type', 'status', 'purpose', 'notes', 'total_price',
        'reviewed_by', 'reviewed_at', 'reject_reason',
    ];

    protected $casts = [
        'date'        => 'date',
        'reviewed_at' => 'datetime',
        'total_price' => 'decimal:2',
    ];

    public function lab()
    {
        return $this->belongsTo(Lab::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function items()
    {
        return $this->hasMany(BookingItem::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function isPending(): bool   { return $this->status === 'pending'; }
    public function isApproved(): bool  { return $this->status === 'approved'; }
    public function isRejected(): bool  { return $this->status === 'rejected'; }
    public function isCancelled(): bool { return $this->status === 'cancelled'; }
    public function isActive(): bool { return $this->status === 'active'; }
       public function isCompleted(): bool  { return $this->status === 'completed'; }
}
