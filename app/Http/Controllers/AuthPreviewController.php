<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Lab;
use App\Models\ServiceOrder;

class AuthPreviewController extends Controller
{
    public static function getPublicStats(): array
{
    return [
        'totalBooking' => Booking::count(),
        'activeLab'    => Lab::where('is_active', true)->count(),
        'totalOrder'   => ServiceOrder::count(),
    ];
}
}
