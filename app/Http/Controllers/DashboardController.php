<?php

// app/Http/Controllers/DashboardController.php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Lab;
use App\Models\Payment;
use App\Models\ServiceOrder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();

        return Inertia::render('Dashboard', [
            'stats'          => $this->getStats($user),
            'recentActivity' => $this->getRecentActivity($user),
            'quickActions'   => $this->getQuickActions($user),
            'schedules'      => $this->getSchedules($user),
            'chart'          => $this->getChart($user),
            'progress'       => $this->getProgress($user),
            'ctaLink'        => $this->getCtaLink($user),
            'ctaLabel'       => $this->getCtaLabel($user),
            'roleLabel'      => $this->getRoleLabel($user),
        ]);
    }

    // ─── Role label untuk hero banner ────────────────────────────────────────

    private function getRoleLabel(User $user): string
    {
        if ($user->isSuperAdmin()) return 'Super Admin';
        if ($user->isLabAdmin())   return 'Lab Admin';
        return 'Pengguna';
    }

    // ─── Stats per role ───────────────────────────────────────────────────────

    private function getStats(User $user): array
    {
        $now = Carbon::now();

        // ── Lab Admin ──────────────────────────────────────────────
        if ($user->isLabAdmin()) {
            $labIds = $user->adminLabs()->pluck('labs.id');

            $totalBooking = Booking::whereIn('lab_id', $labIds)->count();
            $active       = Booking::whereIn('lab_id', $labIds)
                ->whereIn('status', ['approved'])->count();
            $pending      = ServiceOrder::whereIn('lab_id', $labIds)
                ->where('status', 'pending')->count();
            $completed    = ServiceOrder::whereIn('lab_id', $labIds)
                ->where('status', 'completed')->count();

            // Pemasukan bulan ini
            $incomeMonth  = (float) Payment::where('status', 'paid')
                ->whereMonth('paid_at', $now->month)
                ->whereYear('paid_at', $now->year)
                ->whereHas('serviceOrder', fn($q) =>
                    $q->whereIn('lab_id', $labIds)
                )
                ->sum('amount');

            // Pemasukan bulan lalu (untuk tren)
            $incomePrev   = (float) Payment::where('status', 'paid')
                ->whereMonth('paid_at', $now->copy()->subMonth()->month)
                ->whereYear('paid_at', $now->copy()->subMonth()->year)
                ->whereHas('serviceOrder', fn($q) =>
                    $q->whereIn('lab_id', $labIds)
                )
                ->sum('amount');

            $incomeGrowth = $incomePrev > 0
                ? round(($incomeMonth - $incomePrev) / $incomePrev * 100)
                : null;

            return [
                'totalBooking' => $totalBooking,
                'active'       => $active,
                'pending'      => $pending,
                'completed'    => $completed,
                'incomeMonth'  => $incomeMonth,
                'incomeGrowth' => $incomeGrowth,
                'labCount'     => $labIds->count(),
                'memberCount'  => DB::table('lab_user')
                    ->whereIn('lab_id', $labIds)
                    ->distinct('user_id')
                    ->count('user_id'),
            ];
        }

        // ── User biasa ──────────────────────────────────────────────
        $totalBooking = Booking::where('user_id', $user->id)->count();
        $activeOrder  = ServiceOrder::where('user_id', $user->id)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->count();
        $completed    = ServiceOrder::where('user_id', $user->id)
            ->where('status', 'completed')
            ->count();
        $pending      = Booking::where('user_id', $user->id)
            ->where('status', 'pending')
            ->count();

        return [
            'totalBooking' => $totalBooking,
            'active'       => $activeOrder,
            'pending'      => $pending,
            'completed'    => $completed,
            'incomeMonth'  => null,
            'incomeGrowth' => null,
            'labCount'     => Lab::where('is_active', true)->count(),
            'memberCount'  => null,
        ];
    }

    // ─── Chart 6 bulan ────────────────────────────────────────────────────────

    private function getChart(User $user): array
    {
        $now    = Carbon::now();
        $months = collect(range(0, 5))
            ->map(fn($i) => $now->copy()->subMonths(5 - $i));

        $labels = $months
            ->map(fn($m) => $m->locale('id')->isoFormat('MMM'))
            ->values()
            ->toArray();

        // Lab Admin: booking masuk ke lab-nya per bulan
        if ($user->isLabAdmin()) {
            $labIds = $user->adminLabs()->pluck('labs.id');

            $bookingData = $months->map(fn($m) =>
                Booking::whereIn('lab_id', $labIds)
                    ->whereMonth('created_at', $m->month)
                    ->whereYear('created_at', $m->year)
                    ->count()
            )->values()->toArray();

            $incomeData = $months->map(fn($m) =>
                (float) Payment::where('status', 'paid')
                    ->whereMonth('paid_at', $m->month)
                    ->whereYear('paid_at', $m->year)
                    ->whereHas('serviceOrder', fn($q) =>
                        $q->whereIn('lab_id', $labIds)
                    )
                    ->sum('amount')
            )->values()->toArray();

            return [
                'labels'  => $labels,
                'data'    => $bookingData,      // primary line (existing prop)
                'income'  => $incomeData,        // secondary line
            ];
        }

        // User biasa: booking milik sendiri per bulan
        $bookingData = $months->map(fn($m) =>
            Booking::where('user_id', $user->id)
                ->whereMonth('created_at', $m->month)
                ->whereYear('created_at', $m->year)
                ->count()
        )->values()->toArray();

        $orderData = $months->map(fn($m) =>
            ServiceOrder::where('user_id', $user->id)
                ->whereMonth('created_at', $m->month)
                ->whereYear('created_at', $m->year)
                ->count()
        )->values()->toArray();

        return [
            'labels' => $labels,
            'data'   => $bookingData,
            'income' => $orderData,    // untuk user: dipakai sebagai "order" line
        ];
    }

    // ─── Schedules / jadwal terdekat ─────────────────────────────────────────

    private function getSchedules(User $user): array
    {
        // Lab Admin: booking di lab-nya yang upcoming
        if ($user->isLabAdmin()) {
            $labIds = $user->adminLabs()->pluck('labs.id');

            return Booking::whereIn('lab_id', $labIds)
                ->whereIn('status', ['pending', 'approved'])
                ->where('date', '>=', today())
                ->orderBy('date')
                ->orderBy('start_time')
                ->take(6)
                ->get()
                ->map(fn($b) => [
                    'title'  => $b->title ?? ('Booking ' . $b->code),
                    'date'   => Carbon::parse($b->date)->locale('id')->isoFormat('D MMM'),
                    'time'   => Carbon::parse($b->start_time)->format('H:i')
                        . ' – ' . Carbon::parse($b->end_time)->format('H:i'),
                    'status' => $b->status,
                    'lab'    => $b->lab?->name ?? '—',
                ])
                ->toArray();
        }

        // User biasa: booking milik sendiri yang upcoming
        return Booking::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'approved'])
            ->where('date', '>=', today())
            ->orderBy('date')
            ->take(5)
            ->get()
            ->map(fn($b) => [
                'title'  => $b->title ?? ('Booking ' . $b->code),
                'date'   => Carbon::parse($b->date)->locale('id')->isoFormat('D MMM'),
                'time'   => Carbon::parse($b->start_time)->format('H:i')
                    . ' – ' . Carbon::parse($b->end_time)->format('H:i'),
                'status' => $b->status,
                'lab'    => $b->lab?->name ?? '—',
            ])
            ->toArray();
    }

    // ─── Progress (persentase per status) ────────────────────────────────────

    private function getProgress(User $user): array
    {
        if ($user->isLabAdmin()) {
            $labIds = $user->adminLabs()->pluck('labs.id');
            $total  = max(ServiceOrder::whereIn('lab_id', $labIds)->count(), 1);

            return [
                'completionPct' => round(
                    ServiceOrder::whereIn('lab_id', $labIds)
                        ->where('status', 'completed')->count() / $total * 100
                ),
                'activePct'  => round(
                    ServiceOrder::whereIn('lab_id', $labIds)
                        ->where('status', 'processing')->count() / $total * 100
                ),
                'pendingPct' => round(
                    ServiceOrder::whereIn('lab_id', $labIds)
                        ->where('status', 'pending')->count() / $total * 100
                ),
            ];
        }

        $total = max(
            Booking::where('user_id', $user->id)->count() +
            ServiceOrder::where('user_id', $user->id)->count(),
            1
        );

        $completed = Booking::where('user_id', $user->id)->where('status', 'completed')->count()
            + ServiceOrder::where('user_id', $user->id)->where('status', 'completed')->count();

        $active = Booking::where('user_id', $user->id)->where('status', 'approved')->count()
            + ServiceOrder::where('user_id', $user->id)->where('status', 'processing')->count();

        $pending = Booking::where('user_id', $user->id)->where('status', 'pending')->count()
            + ServiceOrder::where('user_id', $user->id)->where('status', 'pending')->count();

        return [
            'completionPct' => round($completed / $total * 100),
            'activePct'     => round($active    / $total * 100),
            'pendingPct'    => round($pending   / $total * 100),
        ];
    }

    // ─── Recent Activity ──────────────────────────────────────────────────────

    private function getRecentActivity(User $user): array
    {
        $activities = collect();

        $bookingQuery = Booking::query()->with('lab')->latest('updated_at')->take(4);
        $orderQuery   = ServiceOrder::query()->with('lab')->latest('updated_at')->take(4);

        if ($user->isLabAdmin()) {
            $labIds = $user->adminLabs()->pluck('labs.id');
            $bookingQuery->whereIn('lab_id', $labIds);
            $orderQuery->whereIn('lab_id', $labIds);
        } elseif ($user->isUser()) {
            $bookingQuery->where('user_id', $user->id);
            $orderQuery->where('user_id', $user->id);
        }

        $bookingStatusMap = [
            'approved'  => ['label' => 'Disetujui',  'status' => 'approved'],
            'rejected'  => ['label' => 'Ditolak',    'status' => 'rejected'],
            'cancelled' => ['label' => 'Dibatalkan', 'status' => 'cancel'],
            'pending'   => ['label' => 'Menunggu',   'status' => 'pending'],
            'completed' => ['label' => 'Selesai',    'status' => 'success'],
        ];

        $bookingQuery->get()->each(function ($b) use (&$activities, $bookingStatusMap) {
            $map = $bookingStatusMap[$b->status] ?? ['label' => $b->status, 'status' => 'info'];
            $activities->push([
                'text'     => 'Booking ' . ($b->code ?? '#' . $b->id) . ' — ' . ($b->lab?->name ?? ''),
                'time'     => $b->updated_at->diffForHumans(),
                'status'   => $map['status'],
                'sortedAt' => $b->updated_at->timestamp,
            ]);
        });

        $orderStatusMap = [
            'pending'    => ['label' => 'Menunggu',  'status' => 'pending'],
            'paid'       => ['label' => 'Dibayar',   'status' => 'approved'],
            'processing' => ['label' => 'Diproses',  'status' => 'active'],
            'completed'  => ['label' => 'Selesai',   'status' => 'success'],
            'cancelled'  => ['label' => 'Dibatalkan','status' => 'cancel'],
        ];

        $orderQuery->get()->each(function ($o) use (&$activities, $orderStatusMap) {
            $map = $orderStatusMap[$o->status] ?? ['label' => $o->status, 'status' => 'info'];
            $activities->push([
                'text'     => 'Order ' . ($o->order_number ?? '#' . $o->id) . ' — ' . ($o->lab?->name ?? ''),
                'time'     => $o->updated_at->diffForHumans(),
                'status'   => $map['status'],
                'sortedAt' => $o->updated_at->timestamp,
            ]);
        });

        return $activities
            ->sortByDesc('sortedAt')
            ->take(6)
            ->values()
            ->map(fn($a) => collect($a)->except('sortedAt')->toArray())
            ->toArray();
    }

    // ─── Quick Actions ────────────────────────────────────────────────────────

    private function getQuickActions(User $user): array
    {
        if ($user->isLabAdmin()) {
            return [
                ['label' => 'Kelola Booking', 'desc' => 'Approve / tolak booking', 'href' => '/admin/bookings', 'icon' => 'calendar'],
                ['label' => 'Order Masuk',    'desc' => 'Proses order layanan',    'href' => '/admin/orders',   'icon' => 'clipboard'],
                ['label' => 'Anggota Lab',    'desc' => 'Kelola anggota lab',      'href' => '/admin/members',  'icon' => 'users'],
            ];
        }

        return [
            ['label' => 'Booking Lab',  'desc' => 'Buat booking baru',        'href' => '/booking',     'icon' => 'calendar-plus'],
            ['label' => 'Jelajahi Lab', 'desc' => 'Temukan lab & layanan',    'href' => '/labs',        'icon' => 'search'],
            ['label' => 'Order Saya',   'desc' => 'Lihat status order',       'href' => '/orders/my',   'icon' => 'package'],
            ['label' => 'Booking Saya', 'desc' => 'Riwayat & status booking', 'href' => '/my-bookings', 'icon' => 'bookmark'],
        ];
    }

    // ─── CTA ─────────────────────────────────────────────────────────────────

    private function getCtaLink(User $user): string
    {
        if ($user->isLabAdmin()) return '/admin/orders';
        return '/booking';
    }

    private function getCtaLabel(User $user): string
    {
        if ($user->isLabAdmin()) return 'Lihat Semua Order';
        return 'Booking Sekarang';
    }
}