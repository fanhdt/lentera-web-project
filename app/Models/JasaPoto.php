<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class JasaPhoto extends Model
{
    protected $fillable = [
        'jasa_order_id',
        'file_path',
        'thumbnail_path',
        'final_path',
        'status',
        'is_selected',
        'is_downloaded',
        'is_printed',
        'sort_order',
    ];

    protected $casts = [
        'is_selected'   => 'boolean',
        'is_downloaded' => 'boolean',
        'is_printed'    => 'boolean',
    ];

    protected $appends = [
        'url',
        'thumbnail_url',
        'final_url',
    ];

    // ── Relationships ──────────────────────────────────────────────────────────

    public function order(): BelongsTo
    {
        return $this->belongsTo(JasaOrder::class, 'jasa_order_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PhotoComment::class)->latest();
    }

    // ── Accessors ──────────────────────────────────────────────────────────────

    public function getUrlAttribute(): ?string
    {
        if (!$this->file_path) return null;
        return Storage::disk('public')->url($this->file_path);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        if ($this->thumbnail_path) {
            return Storage::disk('public')->url($this->thumbnail_path);
        }
        // Fallback ke foto asli kalau thumbnail belum ada
        return $this->url;
    }

    public function getFinalUrlAttribute(): ?string
    {
        if (!$this->final_path) return null;
        return Storage::disk('public')->url($this->final_path);
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

    public function isRaw(): bool    { return $this->status === 'raw'; }
    public function isFinal(): bool  { return $this->status === 'final'; }
}