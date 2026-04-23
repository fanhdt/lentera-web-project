<?php
// app/Services/UserService.php

namespace App\Services;

use App\Models\User;
use App\Models\Lab;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserService
{
    public function getPaginatedByLab(Lab $lab, array $filters = [])
    {
        $query = $lab->users()
            ->withPivot('role', 'joined_at')
            ->orderByPivot('joined_at', 'desc');

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['role'])) {
            $query->wherePivot('role', $filters['role']);
        }

        return $query->paginate(10)->withQueryString();
    }

    public function inviteUser(Lab $lab, array $data): User
    {
        // Cari user by email, atau buat baru
        $user = User::firstOrCreate(
            ['email' => $data['email']],
            [
                'name'     => $data['name'],
                'password' => Hash::make(Str::random(16)), // temporary password
                'is_active' => true,
            ]
        );

        // Attach ke lab jika belum ada
        if (!$lab->users()->where('user_id', $user->id)->exists()) {
            $lab->users()->attach($user->id, [
                'role'      => $data['role'] ?? 'user',
                'joined_at' => now(),
            ]);
        }

        return $user;
    }

    public function updateRole(Lab $lab, User $user, string $role): void
    {
        $lab->users()->updateExistingPivot($user->id, ['role' => $role]);
    }

    public function toggleActive(Lab $lab, User $user): bool
    {
        $newStatus = !$user->is_active;
        $user->update(['is_active' => $newStatus]);
        return $newStatus;
    }

    public function removeFromLab(Lab $lab, User $user): void
    {
        $lab->users()->detach($user->id);
    }

    public function getAllPaginated(array $filters = [])
{
    $query = User::with('labs')
        ->where('role', '!=', 'super_admin')
        ->latest();

    if (!empty($filters['search'])) {
        $search = $filters['search'];
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%");
        });
    }

    if (!empty($filters['lab_id'])) {
        $query->whereHas('labs', fn($q) => $q->where('labs.id', $filters['lab_id']));
    }

    if (isset($filters['status']) && $filters['status'] !== '') {
        $query->where('is_active', $filters['status'] === 'active');
    }

    return $query->paginate(15)->withQueryString();
}

public function toggleActiveGlobal(User $user): bool
{
    $newStatus = !$user->is_active;
    $user->update(['is_active' => $newStatus]);
    return $newStatus;
}
}
