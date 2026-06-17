<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
Use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;


class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::query()
            ->with('labs')
            ->where('role', '!=', 'super_admin')
            ->when(
                $request->search,
                fn($q) => $q->where('name', 'like', "%{$request->search}%")
                            ->orWhere('email', 'like', "%{$request->search}%")
            )
            ->when(
                $request->lab_id,
                fn($q) => $q->whereHas('labs', fn($q) => $q->where('labs.id', $request->lab_id))
            )
            ->when($request->status === 'active',   fn($q) => $q->where('is_active', true))
            ->when($request->status === 'inactive', fn($q) => $q->where('is_active', false))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('SuperAdmin/Users/Index', [
            'users'   => $users,
            'labs'    => Lab::active()->select('id', 'name')->get(),
            'filters' => $request->only('search', 'lab_id', 'status'),
            'stats'   => [
                'total'    => User::where('role', '!=', 'super_admin')->count(),
                'active'   => User::where('role', '!=', 'super_admin')->where('is_active', true)->count(),
                'inactive' => User::where('role', '!=', 'super_admin')->where('is_active', false)->count(),
            ],
        ]);
    }

    public function toggleActive(User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) abort(403);

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Status user berhasil diperbarui.');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) abort(403);

        $request->validate([
            'role'      => ['required', 'in:user,lab_admin'],
            'lab_ids'   => ['nullable', 'array'],
            'lab_ids.*' => ['exists:labs,id'],
        ]);

        $user->update(['role' => $request->role]);

        if ($request->role === 'lab_admin') {
            $syncData = collect($request->lab_ids ?? [])
                ->mapWithKeys(fn($labId) => [
                    $labId => ['role' => 'lab_admin', 'joined_at' => now()]
                ])
                ->toArray();

            $user->labs()->sync($syncData);
        } else {
            $user->labs()->detach();
        }

        // Hapus session user yang di-edit agar
        // ia harus login ulang dengan role baru
        DB::table('sessions')
        ->where('user_id', $user->id)
        ->delete();

        return back()->with('success', 'Role user berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
{
    if ($user->isSuperAdmin()) abort(403);

    // Lepas semua relasi lab sebelum hapus
    $user->labs()->detach();

    // Hapus session aktif user ini
    DB::table('sessions')->where('user_id', $user->id)->delete();

    // Soft delete — data tidak hilang permanen
    $user->delete();

    return back()->with('success', 'User berhasil dihapus.');
}
}
