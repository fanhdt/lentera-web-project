<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Lab;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('SuperAdmin/Dashboard', [
            'stats' => [
                'total_labs'  => Lab::count(),
                'active_labs' => Lab::where('is_active', true)->count(),
                'total_users' => User::where('role', '!=', 'super_admin')->count(),
            ],
        ]);
    }
}
