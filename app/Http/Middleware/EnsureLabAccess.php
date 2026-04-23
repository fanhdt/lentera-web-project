<?php
// app/Http/Middleware/EnsureLabAccess.php

namespace App\Http\Middleware;

use App\Models\Lab;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLabAccess
{
    // Kenapa middleware? Agar setiap request yang butuh konteks lab
    // sudah tervalidasi sebelum masuk ke controller.
    public function handle(Request $request, Closure $next): Response
    {
        $labId = $request->route('lab') instanceof Lab
            ? $request->route('lab')->id
            : $request->route('lab');

        $lab = Lab::active()->findOrFail($labId);

        $user = $request->user();

        // Super admin boleh akses semua lab
        if ($user->isSuperAdmin()) {
            $request->merge(['current_lab' => $lab]);
            return $next($request);
        }

        // Lab admin atau member harus terdaftar di lab ini
        $isMember = $user->labs()->where('lab_id', $lab->id)->exists();

        if (! $isMember) {
            abort(403, 'Anda tidak memiliki akses ke lab ini.');
        }

        $request->merge(['current_lab' => $lab]);

        return $next($request);
    }
}
