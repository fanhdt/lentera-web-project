<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Lab;
use App\Models\Payment;
use App\Models\ServiceOrder;
use App\Models\User;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $now  = Carbon::now();
        $prev = $now->copy()->subMonth();

        // ── Stat cards ─────────────────────────────────────────────
        $incomeMonth = Payment::where('status', 'paid')
            ->whereMonth('paid_at', $now->month)
            ->whereYear('paid_at', $now->year)
            ->sum('amount');

        $incomePrev = Payment::where('status', 'paid')
            ->whereMonth('paid_at', $prev->month)
            ->whereYear('paid_at', $prev->year)
            ->sum('amount');

        $stats = [
            'total_labs'    => Lab::count(),
            'active_labs'   => Lab::where('is_active', true)->count(),
            'total_users'   => User::where('role', '!=', 'super_admin')->count(),
            'income_month'  => (float) $incomeMonth,
            'income_prev'   => (float) $incomePrev,
            // Booking aktif bulan ini (dari tabel bookings)
            'booking_month' => Booking::whereMonth('created_at', $now->month)
                ->whereYear('created_at', $now->year)
                ->count(),
        ];

        // ── Tren 6 bulan: booking (Booking) + pemasukan (Payment) ──
        $months = collect(range(0, 5))
            ->map(fn($i) => $now->copy()->subMonths(5 - $i));

        $trend = [
            'labels'  => $months->map(fn($m) => $m->locale('id')->isoFormat('MMM'))->values(),
            'booking' => $months->map(fn($m) =>
                Booking::whereMonth('created_at', $m->month)
                    ->whereYear('created_at', $m->year)
                    ->count()
            )->values(),
            'income'  => $months->map(fn($m) =>
                (float) Payment::where('status', 'paid')
                    ->whereMonth('paid_at', $m->month)
                    ->whereYear('paid_at', $m->year)
                    ->sum('amount')
            )->values(),
        ];

        // ── Lab terpopuler (by Booking count) ──────────────────────
        $topLab = Lab::withCount('bookings')
            ->orderByDesc('bookings_count')
            ->first();

        $maxBookings = $topLab?->bookings_count ?? 1;

        $popularLabs = Lab::withCount('bookings')
            ->orderByDesc('bookings_count')
            ->take(6)
            ->get()
            ->map(fn($lab) => [
                'name'  => $lab->name,
                'count' => $lab->bookings_count,
                'pct'   => $maxBookings > 0
                    ? round($lab->bookings_count / $maxBookings * 100)
                    : 0,
            ])
            ->values();

        // ── Pemasukan per Lab bulan ini (via ServiceOrder → Payment) ─
        $incomePerLab = Lab::query()
            ->get()
            ->map(function (Lab $lab) use ($now, $prev) {
                // Pemasukan bulan ini
                $current = (float) Payment::where('status', 'paid')
                    ->whereMonth('paid_at', $now->month)
                    ->whereYear('paid_at', $now->year)
                    ->whereHas('serviceOrder', fn($q) => $q->where('lab_id', $lab->id))
                    ->sum('amount');

                // Pemasukan bulan lalu (untuk hitung tren %)
                $previous = (float) Payment::where('status', 'paid')
                    ->whereMonth('paid_at', $prev->month)
                    ->whereYear('paid_at', $prev->year)
                    ->whereHas('serviceOrder', fn($q) => $q->where('lab_id', $lab->id))
                    ->sum('amount');

                $trend = $previous > 0
                    ? round(($current - $previous) / $previous * 100)
                    : null;

                // Jumlah order selesai bulan ini
                $count = ServiceOrder::where('lab_id', $lab->id)
                    ->where('status', 'completed')
                    ->whereMonth('completed_at', $now->month)
                    ->whereYear('completed_at', $now->year)
                    ->count();

                return [
                    'name'  => $lab->name,
                    'total' => $current,
                    'count' => $count,
                    'trend' => $trend,
                ];
            })
            ->filter(fn($l) => $l['total'] > 0)   // hanya lab yang ada pemasukannya
            ->sortByDesc('total')
            ->values()
            ->take(6);

        // ── Status pembayaran keseluruhan ──────────────────────────
        $paymentStatus = [
            'paid'    => Payment::where('status', 'paid')->count(),
            'pending' => Payment::where('status', 'pending')->count(),
            'expired' => Payment::where('status', 'expired')->count(),
        ];

        return Inertia::render('SuperAdmin/Dashboard', compact(
            'stats', 'trend', 'popularLabs', 'incomePerLab', 'paymentStatus'
        ));
    }
}