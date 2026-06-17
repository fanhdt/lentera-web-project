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
        'type',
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

    protected $appends = ['image_url', 'logo_url'];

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

public function services(): HasMany
    {
        return $this->hasMany(LabService::class); // Ganti dari LabOffering menjadi LabService
    }

public function portfolio(): HasMany
{
    return $this->hasMany(LabPortfolio::class)->orderBy('sort_order');
}
 
public function equipment(): HasMany
{
    return $this->hasMany(LabEquipment::class);
}
    // Hanya lab yang aktif
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

   public function getImageUrlAttribute(): ?string
{
    if (!$this->image) return null;
    $cleanPath = ltrim($this->image, '/');
    if (str_starts_with($cleanPath, 'storage/')) {
        return asset($cleanPath);
    }
    return asset('storage/' . $cleanPath);
}

public function getLogoUrlAttribute(): ?string
{
    if (!$this->logo) return null;
    $cleanPath = ltrim($this->logo, '/');
    if (str_starts_with($cleanPath, 'storage/')) {
        return asset($cleanPath);
    }
    return asset('storage/' . $cleanPath);
}
}
