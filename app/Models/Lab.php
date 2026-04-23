<?php
// app/Models/Lab.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Lab extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'code',
        'description',
        'image',
        'logo',
        'email',
        'phone',
        'address',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ─── Boot: auto-generate slug dari name ───────────────────────
    // Kenapa di boot? Agar konsisten, tidak perlu ingat di setiap
    // tempat yang membuat Lab baru.
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Lab $lab) {
            if (empty($lab->slug)) {
                $lab->slug = Str::slug($lab->name);
            }
        });
    }

    // ─── Relationships ─────────────────────────────────────────────

    // Admin & member yang terdaftar di lab ini
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lab_user')
                    ->withPivot('role', 'joined_at')
                    ->withTimestamps();
    }

    // Helper: hanya ambil admin lab ini
    public function admins(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'lab_admin');
    }

    public function items()
{
    return $this->hasMany(LabItem::class);
}

public function schedules()
{
    return $this->hasMany(LabSchedule::class);
}

public function bookings()
{
    return $this->hasMany(Booking::class);
}

    // Akan dipakai nanti untuk booking, service, order, dll
    // public function bookings(): HasMany { ... }
    // public function services(): HasMany { ... }

    // ─── Scope ─────────────────────────────────────────────────────

    // Hanya lab yang aktif
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
