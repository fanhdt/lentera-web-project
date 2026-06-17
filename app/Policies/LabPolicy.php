<?php

namespace App\Policies;

use App\Models\Lab;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LabPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('labs.view');
    }

    public function view(User $user, Lab $lab): bool
    {
        return $user->can('labs.view');
    }

    public function create(User $user): bool
    {
        return $user->can('labs.create');
    }

    public function update(User $user, Lab $lab): bool
    {
        return $user->can('labs.edit');
    }

    public function delete(User $user, Lab $lab): bool
    {
        return $user->can('labs.delete');
    }
}