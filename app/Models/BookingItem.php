<?php
// app/Models/BookingItem.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingItem extends Model
{
    protected $fillable = [
        'booking_id', 'type', 'lab_item_id', 'quantity', 'price',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function labItem()
    {
        return $this->belongsTo(LabItem::class);
    }
}
