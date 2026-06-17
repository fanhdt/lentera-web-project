<?php
// app/Models/User.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'avatar',
        'phone',
        'is_active',
        'rfid_uid',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
        'is_active'         => 'boolean',
    ];

    // ─── Relationships ─────────────────────────────────────────────

    public function labs(): BelongsToMany
    {
        return $this->belongsToMany(Lab::class, 'lab_user')
                    ->withPivot('role', 'joined_at')
                    ->withTimestamps();
    }

    // ─── Role Helpers ───────────────────────────────────────────────
    // Kenapa helper method? Agar tidak scatter string literal 'super_admin'
    // di mana-mana. Kalau mau rename role, cukup ubah di sini.

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isLabAdmin(): bool
    {
        return $this->role === 'lab_admin';
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }
    // Cek apakah user adalah admin di lab tertentu
    public function isAdminOfLab(int $labId): bool
    {
        return $this->labs()
                    ->wherePivot('lab_id', $labId)
                    ->wherePivot('role', 'lab_admin')
                    ->exists();
    }

    // Ambil semua lab di mana user adalah admin
    public function adminLabs(): BelongsToMany
    {
        return $this->labs()->wherePivot('role', 'lab_admin');
    }
}
