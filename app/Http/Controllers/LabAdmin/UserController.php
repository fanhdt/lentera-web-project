<?php
// app/Http/Controllers/LabAdmin/UserController.php

namespace App\Http\Controllers\LabAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\InviteUserRequest;
use App\Http\Requests\User\UpdateUserRoleRequest;
use App\Models\Lab;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserController extends Controller
{
    public function __construct(protected UserService $userService) {}

    public function index(Request $request, Lab $lab)
    {
        $users = $this->userService->getPaginatedByLab($lab, $request->only('search', 'role'));

        return Inertia::render('LabAdmin/Users/Index', [
            'lab'     => $lab,
            'users'   => $users,
            'filters' => $request->only('search', 'role'),
        ]);
    }

    public function create(Lab $lab)
    {
        return Inertia::render('LabAdmin/Users/Invite', [
            'lab' => $lab,
        ]);
    }

    public function store(InviteUserRequest $request, Lab $lab)
    {
        $this->userService->inviteUser($lab, $request->validated());

        return redirect()
            ->route('lab-admin.users.index', $lab)
            ->with('success', 'User berhasil ditambahkan ke lab.');
    }

    public function updateRole(UpdateUserRoleRequest $request, Lab $lab, User $user)
    {
        $this->userService->updateRole($lab, $user, $request->validated('role'));

        return back()->with('success', 'Role user berhasil diupdate.');
    }

    public function toggleActive(Lab $lab, User $user)
    {
        $status = $this->userService->toggleActive($lab, $user);
        $message = $status ? 'User berhasil diaktifkan.' : 'User berhasil dinonaktifkan.';

        return back()->with('success', $message);
    }

    public function destroy(Lab $lab, User $user)
    {
        $this->userService->removeFromLab($lab, $user);

        return back()->with('success', 'User berhasil dihapus dari lab.');
    }
}
