<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class LabService extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'lab_id',
        'name',
        'slug',
        'description',
        'type',
        'price',
        'price_per_day',
        'stock',
        'external_link',
        'image',
        'is_active',
    ];

    protected $appends = [
        'image_url',        // selalu sertakan di serialisasi JSON
        'is_external',
        'formatted_price',
        'formatted_price_per_day',
    ];

    protected $casts = [
        'price'         => 'decimal:2',
        'price_per_day' => 'decimal:2',
        'stock'         => 'integer',
        'is_active'     => 'boolean',
    ];

    // ── Relasi ────────────────────────────────────────────────────────────────

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(ServiceOrderItem::class);
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    // ── Accessors ─────────────────────────────────────────────────────────────

    // URL publik gambar — null jika tidak ada
    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::url($this->image) : null;
    }

    // Format harga untuk display (jasa)
    public function getFormattedPriceAttribute(): string
    {
        return $this->price
            ? 'Rp ' . number_format($this->price, 0, ',', '.')
            : 'Custom';
    }

    // Format harga per hari untuk display (sewa)
    public function getFormattedPricePerDayAttribute(): string
    {
        return $this->price_per_day
            ? 'Rp ' . number_format($this->price_per_day, 0, ',', '.') . ' / hari'
            : '-';
    }

    // Apakah layanan ini eksternal (ada external_link)
    public function getIsExternalAttribute(): bool
    {
        return !empty($this->external_link);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    // Hitung total harga sewa berdasarkan jumlah hari
    public function calculateRentalTotal(int $days): float
    {
        return (float) $this->price_per_day * $days;
    }
}
