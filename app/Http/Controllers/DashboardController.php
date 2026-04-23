<?php

// app/Http/Controllers/DashboardController.php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Lab;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        return Inertia::render('Dashboard', [
            'stats'          => $this->getStats($user),
            'recentActivity' => $this->getRecentActivity($user),
            'quickActions'   => $this->getQuickActions($user),
            'ctaLink'        => $this->getCtaLink($user),
            'ctaLabel'       => $this->getCtaLabel($user),
        ]);
    }

    // ─── Icons (SVG path strings untuk DashboardStatsCard) ────────────────────

    private function icons(): array
    {
        return [
            'calendar' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>',
            'order'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z"/>',
            'users'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>',
            'lab'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>',
            'clock'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        ];
    }

    // ─── Stats ────────────────────────────────────────────────────────────────

    private function getStats(User $user): array
    {
        $icon = $this->icons();

        // ── Super Admin: ringkasan seluruh sistem ──
        if ($user->isSuperAdmin()) {
            return [
                [
                    'label' => 'Total Lab',
                    'value' => Lab::count(),
                    'trend' => null,
                    'icon'  => $icon['lab'],
                ],
                [
                    'label' => 'Total Pengguna',
                    'value' => User::count(),
                    'trend' => null,
                    'icon'  => $icon['users'],
                ],
                [
                    'label' => 'Booking Aktif',
                    // pending + approved = masih "hidup"
                    'value' => Booking::whereIn('status', ['pending', 'approved'])->count(),
                    'trend' => null,
                    'icon'  => $icon['calendar'],
                ],
                [
                    'label' => 'Order Bulan Ini',
                    'value' => ServiceOrder::whereMonth('created_at', now()->month)
                                           ->whereYear('created_at', now()->year)
                                           ->count(),
                    'trend' => null,
                    'icon'  => $icon['order'],
                ],
            ];
        }

        // ── Lab Admin: data terbatas pada lab yang dia kelola ──
        // Relasi: lab_user pivot dengan kolom role = 'lab_admin'
        if ($user->isLabAdmin()) {
            $labIds = $user->adminLabs()->pluck('labs.id');

            return [
                [
                    'label' => 'Booking Hari Ini',
                    'value' => Booking::whereIn('lab_id', $labIds)
                                      ->whereDate('date', today())
                                      ->count(),
                    'trend' => null,
                    'icon'  => $icon['calendar'],
                ],
                [
                    'label' => 'Order Pending',
                    'value' => ServiceOrder::whereIn('lab_id', $labIds)
                                           ->where('status', 'pending')
                                           ->count(),
                    'trend' => null,
                    'icon'  => $icon['clock'],
                ],
                [
                    'label' => 'Anggota Lab',
                    'value' => DB::table('lab_user')
                                 ->whereIn('lab_id', $labIds)
                                 ->distinct('user_id')
                                 ->count('user_id'),
                    'trend' => null,
                    'icon'  => $icon['users'],
                ],
                [
                    'label' => 'Lab Dikelola',
                    'value' => $labIds->count(),
                    'trend' => null,
                    'icon'  => $icon['lab'],
                ],
            ];
        }

        // ── User biasa: data milik sendiri ──
        return [
            [
                'label' => 'Booking Saya',
                'value' => Booking::where('user_id', $user->id)->count(),
                'trend' => null,
                'icon'  => $icon['calendar'],
            ],
            [
                'label' => 'Order Aktif',
                // order yang belum selesai / belum dibatalkan
                'value' => ServiceOrder::where('user_id', $user->id)
                                       ->whereNotIn('status', ['completed', 'cancelled'])
                                       ->count(),
                'trend' => null,
                'icon'  => $icon['order'],
            ],
            [
                'label' => 'Lab Tersedia',
                'value' => Lab::where('is_active', true)->count(),
                'trend' => null,
                'icon'  => $icon['lab'],
            ],
        ];
    }

    // ─── Recent Activity ──────────────────────────────────────────────────────

    private function getRecentActivity(User $user): array
    {
        $activities = collect();

        // ── Booking terbaru ──
        $bookingQuery = Booking::query()->latest('updated_at')->take(3);

        if ($user->isLabAdmin()) {
            $labIds = $user->adminLabs()->pluck('labs.id');
            $bookingQuery->whereIn('lab_id', $labIds);
        } elseif ($user->isUser()) {
            $bookingQuery->where('user_id', $user->id);
        }
        // super_admin: tanpa filter (semua booking)

        $statusLabel = [
            'approved'  => ['text' => 'disetujui',              'type' => 'success'],
            'rejected'  => ['text' => 'ditolak',                'type' => 'warn'],
            'cancelled' => ['text' => 'dibatalkan',             'type' => 'warn'],
            'pending'   => ['text' => 'menunggu persetujuan',   'type' => 'info'],
        ];

        $bookingQuery->get()->each(function ($booking) use (&$activities, $statusLabel) {
            $info = $statusLabel[$booking->status] ?? ['text' => $booking->status, 'type' => 'info'];
            $activities->push([
                'text'      => "Booking {$booking->code} {$info['text']}",
                'time'      => $booking->updated_at->diffForHumans(),
                'type'      => $info['type'],
                'sortedAt'  => $booking->updated_at->timestamp,
            ]);
        });

        // ── ServiceOrder terbaru ──
        $orderQuery = ServiceOrder::query()->latest('updated_at')->take(3);

        if ($user->isLabAdmin()) {
            $labIds = $user->adminLabs()->pluck('labs.id');
            $orderQuery->whereIn('lab_id', $labIds);
        } elseif ($user->isUser()) {
            $orderQuery->where('user_id', $user->id);
        }
        // super_admin: tanpa filter (semua order)

        $orderLabel = [
            'pending'    => ['text' => 'menunggu pembayaran', 'type' => 'info'],
            'paid'       => ['text' => 'sudah dibayar',       'type' => 'info'],
            'processing' => ['text' => 'sedang diproses',     'type' => 'info'],
            'completed'  => ['text' => 'selesai',             'type' => 'success'],
            'cancelled'  => ['text' => 'dibatalkan',          'type' => 'warn'],
        ];

        $orderQuery->get()->each(function ($order) use (&$activities, $orderLabel) {
            $info = $orderLabel[$order->status] ?? ['text' => $order->status, 'type' => 'info'];
            $activities->push([
                'text'     => "Order {$order->order_number} {$info['text']}",
                'time'     => $order->updated_at->diffForHumans(),
                'type'     => $info['type'],
                'sortedAt' => $order->updated_at->timestamp,
            ]);
        });

        // Gabung, urutkan terbaru, ambil 5, buang key sortedAt sebelum dikirim ke frontend
        return $activities
            ->sortByDesc('sortedAt')
            ->take(5)
            ->values()
            ->map(fn ($a) => ['text' => $a['text'], 'time' => $a['time'], 'type' => $a['type']])
            ->toArray();
    }

    // ─── Quick Actions ────────────────────────────────────────────────────────

    private function getQuickActions(User $user): array
    {
        if ($user->isSuperAdmin()) {
            return [
                ['label' => 'Kelola Lab',      'desc' => 'Tambah & edit lab',       'href' => '/super-admin/labs',      'emoji' => '🏛️'],
                ['label' => 'Manajemen User',  'desc' => 'Atur role & status user',  'href' => '/super-admin/users',     'emoji' => '👥'],
                ['label' => 'Dashboard Admin', 'desc' => 'Lihat ringkasan sistem',   'href' => '/super-admin/dashboard', 'emoji' => '📊'],
            ];
        }

        if ($user->isLabAdmin()) {
            return [
                ['label' => 'Kelola Booking', 'desc' => 'Approve / tolak booking', 'href' => '/admin/bookings', 'emoji' => '📅'],
                ['label' => 'Order Masuk',    'desc' => 'Proses order layanan',    'href' => '/admin/orders',   'emoji' => '📋'],
                ['label' => 'Anggota Lab',    'desc' => 'Kelola anggota lab',      'href' => '/admin/members',  'emoji' => '👤'],
            ];
        }

        return [
            ['label' => 'Booking Lab',  'desc' => 'Buat booking baru',        'href' => '/booking',     'emoji' => '📅'],
            ['label' => 'Jelajahi Lab', 'desc' => 'Temukan lab & layanan',    'href' => '/labs',        'emoji' => '🔬'],
            ['label' => 'Order Saya',   'desc' => 'Lihat status order',       'href' => '/orders/my',   'emoji' => '📦'],
            ['label' => 'Booking Saya', 'desc' => 'Riwayat & status booking', 'href' => '/my-bookings', 'emoji' => '📌'],
        ];
    }

    // ─── CTA hero button ──────────────────────────────────────────────────────

    private function getCtaLink(User $user): string
    {
        if ($user->isSuperAdmin()) return '/super-admin/dashboard';
        if ($user->isLabAdmin())   return '/admin/orders';
        return '/booking';
    }

    private function getCtaLabel(User $user): string
    {
        if ($user->isSuperAdmin()) return 'Lihat Dashboard';
        if ($user->isLabAdmin())   return 'Lihat Order';
        return 'Booking Sekarang';
    }
}
