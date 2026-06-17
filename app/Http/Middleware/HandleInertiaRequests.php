<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use App\Http\Controllers\AuthPreviewController;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        if ($user && $user->role === 'lab_admin') {
            $user->loadMissing('labs');
        }

        return [
            ...parent::share($request),
            'auth' => [
    'user' => $user ? [
        'id'     => $user->id,
        'name'   => $user->name,
        'email'  => $user->email,
        'role'   => $user->role,
        'avatar' => $user->avatar,
        'labs'   => $user->labs ?? [],
        'cart' => fn () => session()->get('cart', []),
    ] : null,

    'permissions' => $user
        ? $user->getAllPermissions()->pluck('name')
        : [],
],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error'   => $request->session()->get('error'),
            ],
            // Data stats publik untuk AuthLayout preview card
            'previewStats' => fn () => AuthPreviewController::getPublicStats(),
        ];
    }
}
