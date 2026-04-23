<?php
// app/Models/LabItem.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LabItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'lab_id', 'name', 'code', 'description', 'quantity', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function lab()
    {
        return $this->belongsTo(Lab::class);
    }

    public function bookingItems()
    {
        return $this->hasMany(BookingItem::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
