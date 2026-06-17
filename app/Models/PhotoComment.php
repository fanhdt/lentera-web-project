<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhotoComment extends Model
{
    protected $fillable = [
        'jasa_photo_id',
        'user_id',
        'comment_text',
    ];

    // ── Relationships ──────────────────────────────────────────────────────────

    public function photo(): BelongsTo
    {
        return $this->belongsTo(JasaPhoto::class, 'jasa_photo_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}