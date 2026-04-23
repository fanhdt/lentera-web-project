<?php
// app/Services/AuthService.php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Attempt login dan return user jika berhasil.
     * Kenapa di service? Agar controller tidak tahu soal
     * detail validasi credential — controller hanya tahu
     * "berhasil" atau "gagal".
     */
    public function login(array $credentials, bool $remember = false): User
    {
        if (! Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah',
            ]);
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Akun Anda tidak aktif. Hubungi administrator.',
            ]);
        }

        return $user;
    }

    /**
     * Register user baru dengan role default 'user'.
     */
    public function register(array $data): User
    {
        return User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => 'user', // default selalu user, tidak bisa dimanipulasi
        ]);
    }

    /**
     * Tentukan ke mana user diarahkan setelah login.
     * Kenapa di service? Logika redirect bisa makin kompleks
     * (misal: cek apakah punya lab, belum verifikasi email, dll).
     */
    public function redirectAfterLogin(User $user): string
    {
        if ($user->isLabAdmin()) {
    $firstLab = $user->adminLabs()->first();
    if ($firstLab) {
        session(['current_lab_id' => $firstLab->id]);
    }
}
        return match ($user->role) {
            'super_admin' => route('super-admin.dashboard'),
            default       => route('dashboard'),


        };
    }


}
