<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RfidLoginController extends Controller
{
    public function login(Request $request)
    {
        $request->validate(['rfid_uid' => 'required|string']);

        $user = User::where('rfid_uid', $request->rfid_uid)
                    ->where('is_active', true)
                    ->first();

        if (!$user) {
            return response()->json(['message' => 'RFID tidak dikenali'], 401);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'message'  => 'Login berhasil',
            'redirect' => route('dashboard'),
        ]);
    }
}