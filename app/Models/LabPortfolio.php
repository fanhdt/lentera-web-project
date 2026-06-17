<?php 

namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage; // Tambahkan ini

class LabPortfolio extends Model
{
    protected $table = 'lab_portfolio';
 
    protected $fillable = [
        'lab_id', 'title', 'image_url', 'category',
        'photographer', 'taken_at', 'sort_order',
    ];
 
    // Tambahkan appends agar image_url_formatted muncul di JSON Inertia
    protected $appends = ['image_url_formatted'];

    protected $casts = [
        'taken_at' => 'date',
    ];

    /**
     * Membuat URL lengkap untuk foto portfolio.
     */
    public function getImageUrlFormattedAttribute(): ?string
{
    if (!$this->image_url) return null;

    if (str_starts_with($this->image_url, 'http')) {
        return $this->image_url;
    }

    // Bersihkan garis miring di depan path agar tidak double saat di-passing
    $cleanPath = ltrim($this->image_url, '/');
    
    // Jika path-nya sudah mengandung kata 'storage', langsung bungkus dengan asset()
    if (str_starts_with($cleanPath, 'storage/')) {
        return asset($cleanPath);
    }

    return asset('storage/' . $cleanPath);
}
}