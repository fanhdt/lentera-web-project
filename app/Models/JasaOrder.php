<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class JasaOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'service_order_id',
        'user_id',
        'lab_id',
        'order_code',
        'qr_token',
        'status',
        'total_snaps',
        'select_limit',
        'checked_in_at',
        'shooting_at',
        'completed_at',
        'files_delete_at',
    ];

    protected $casts = [
        'checked_in_at'   => 'datetime',
        'shooting_at'     => 'datetime',
        'completed_at'    => 'datetime',
        'files_delete_at' => 'datetime',
    ];

    // ── Relationships ──────────────────────────────────────────────────────────

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(JasaPhoto::class)->orderBy('sort_order');
    }

    // ── Scopes ─────────────────────────────────────────────────────────────────

    public function selectedPhotos(): HasMany
    {
        return $this->photos()->where('is_selected', true);
    }

    public function rawPhotos(): HasMany
    {
        return $this->photos()->where('status', 'raw');
    }

    // ── Status helpers ─────────────────────────────────────────────────────────

    public function isPending(): bool    { return $this->status === 'pending'; }
    public function isPaid(): bool       { return $this->status === 'paid'; }
    public function isCheckedIn(): bool  { return $this->status === 'checked_in'; }
    public function isShooting(): bool   { return $this->status === 'shooting'; }
    public function isUploading(): bool  { return $this->status === 'uploading'; }
    public function isSelecting(): bool  { return $this->status === 'selecting'; }
    public function isEditing(): bool    { return $this->status === 'editing'; }
    public function isCompleted(): bool  { return $this->status === 'completed'; }
    public function isCancelled(): bool  { return $this->status === 'cancelled'; }

    // ── Business logic ─────────────────────────────────────────────────────────

    public function canSelectMore(): bool
    {
        return $this->selectedPhotos()->count() < $this->select_limit;
    }

    public function selectedCount(): int
    {
        return $this->selectedPhotos()->count();
    }

    public function isFilesExpired(): bool
    {
        return $this->files_delete_at && now()->isAfter($this->files_delete_at);
    }

    public function generateQrToken(): string
    {
        $token = Str::random(40);
        $this->update(['qr_token' => $token]);
        return $token;
    }

    public function generateOrderCode(): string
    {
        return 'JO-' . date('Ymd') . '-' . strtoupper(Str::random(6));
    }
}