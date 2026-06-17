<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\JasaOrder;
use App\Models\JasaPhoto;
use App\Services\JasaOrderService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\ValidationException;

class JasaOrderController extends Controller
{
    public function __construct(private JasaOrderService $service) {}

    /**
     * Daftar order jasa foto milik user
     */
    public function index(Request $request)
    {
        $orders = JasaOrder::with(['lab', 'photos'])
            ->where('user_id', auth()->id())
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn($order) => [
                'id'              => $order->id,
                'order_code'      => $order->order_code,
                'status'          => $order->status,
                'lab'             => ['name' => $order->lab->name],
                'photo_count'     => $order->photos->count(),
                'selected_count'  => $order->photos->where('is_selected', true)->count(),
                'select_limit'    => $order->select_limit,
                'files_delete_at' => $order->files_delete_at?->format('d M Y'),
                'is_files_expired'=> $order->isFilesExpired(),
                'created_at'      => $order->created_at->format('d M Y'),
            ]);

        return Inertia::render('User/Jasa/Index', [
            'orders'  => $orders,
            'filters' => $request->only('status'),
        ]);
    }

    /**
     * Detail satu order jasa foto
     */
    public function show(JasaOrder $jasaOrder)
    {
        // Pastikan order milik user yang sedang login
        abort_if($jasaOrder->user_id !== auth()->id(), 403);

        $jasaOrder->load(['photos.comments.user', 'lab', 'serviceOrder']);

        // Format data untuk Vue
        $order = [
            'id'              => $jasaOrder->id,
            'order_code'      => $jasaOrder->order_code,
            'qr_token'        => $jasaOrder->qr_token,
            'status'          => $jasaOrder->status,
            'total_snaps'     => $jasaOrder->total_snaps,
            'select_limit'    => $jasaOrder->select_limit,
            'selected_count'  => $jasaOrder->selectedCount(),
            'checked_in_at'   => $jasaOrder->checked_in_at?->format('d M Y H:i'),
            'shooting_at'     => $jasaOrder->shooting_at?->format('d M Y H:i'),
            'completed_at'    => $jasaOrder->completed_at?->format('d M Y H:i'),
            'files_delete_at' => $jasaOrder->files_delete_at?->format('d M Y'),
            'is_files_expired'=> $jasaOrder->isFilesExpired(),
            'user'            => $jasaOrder->user,
            'lab'             => $jasaOrder->lab,
            'photos'          => $jasaOrder->photos->map(fn($p) => [
                'id'            => $p->id,
                'url'           => $p->url,
                'thumbnail_url' => $p->thumbnail_url,
                'final_url'     => $p->final_url,
                'status'        => $p->status,
                'is_selected'   => $p->is_selected,
                'sort_order'    => $p->sort_order,
                'comments'      => $p->comments->map(fn($c) => [
                    'id'           => $c->id,
                    'comment_text' => $c->comment_text,
                    'user'         => ['name' => $c->user->name],
                    'created_at'   => $c->created_at->diffForHumans(),
                ]),
            ]),
        ];

        return Inertia::render('User/Jasa/Show', [
            'order' => $order,
        ]);
    }

    /**
     * User toggle pilih/batal pilih foto (hanya di fase selecting)
     */
    public function toggleSelect(Request $request, JasaOrder $jasaOrder, JasaPhoto $photo)
    {
        abort_if($jasaOrder->user_id !== auth()->id(), 403);
        abort_if($photo->jasa_order_id !== $jasaOrder->id, 404);

        try {
            $result = $this->service->toggleSelectPhoto($jasaOrder, $photo);
            return response()->json($result);
        } catch (\Exception $e) {
            throw ValidationException::withMessages([
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * User tambah komentar ke foto (hanya fase selecting)
     */
    public function addComment(Request $request, JasaOrder $jasaOrder, JasaPhoto $photo)
    {
        abort_if($jasaOrder->user_id !== auth()->id(), 403);
        abort_if($photo->jasa_order_id !== $jasaOrder->id, 404);

        $request->validate([
            'comment' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->service->addComment($photo, auth()->id(), $request->comment);
            return back()->with('success', 'Komentar berhasil ditambahkan.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * User mengirim seleksi foto ke editor (fase selecting -> editing)
     */
    public function submitSelection(JasaOrder $jasaOrder)
    {
        abort_if($jasaOrder->user_id !== auth()->id(), 403);

        try {
            $this->service->submitSelection($jasaOrder);
            return back()->with('success', 'Seleksi foto berhasil dikirim ke editor.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}