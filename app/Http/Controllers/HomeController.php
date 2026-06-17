<?php
// app/Http/Controllers/HomeController.php

namespace App\Http\Controllers;

use App\Models\Lab;
use App\Models\LabService;
use App\Models\Booking;
use App\Models\User;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index()
    {
        return Inertia::render('Home', [
            'stats' => [
                'labs'     => Lab::where('is_active', true)->count(),
                'services' => LabService::where('is_active', true)->count(),
                'bookings' => Booking::count(),
                'users'    => User::count(),
            ],
            'featuredServices' => LabService::with('lab')
                ->where('is_active', true)
                ->latest()
                ->take(6)
                ->get()
                ->map(fn($s) => [
                    'id'          => $s->id,
                    'name'        => $s->name,
                    'type'        => $s->type,
                    'description' => $s->description,
                    'price'       => $s->price,
                    'image'       => $s->image ? asset('storage/' . $s->image) : null,
                    'available'   => $s->is_active,
                ]),
        ]);
    }
}
