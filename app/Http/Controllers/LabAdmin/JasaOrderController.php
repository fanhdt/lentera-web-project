<?php

namespace App\Http\Controllers\LabAdmin;

use App\Http\Controllers\Controller;
use App\Models\JasaOrder;
use App\Models\Lab;
use App\Services\JasaOrderService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class JasaOrderController extends Controller
{
    public function __construct(private JasaOrderService $service) {}

    // GET /lab-admin/{lab}/jasa-orders
    public function index(Request $request, Lab $lab)
    {
        abort_if(!auth()->user()->isAdminOfLab($lab->id), 403);

        $orders = JasaOrder::with(['user', 'photos'])
            ->where('lab_id', $lab->id)
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->when($request->search, fn($q, $s) =>
                $q->where('order_code', 'like', "%{$s}%")
                  ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$s}%"))
            )
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn($o) => [
                'id'             => $o->id,
                'order_code'     => $o->order_code,
                'status'         => $o->status,
                'user'           => ['name' => $o->user->name, 'email' => $o->user->email],
                'total_snaps'    => $o->total_snaps,
                'select_limit'   => $o->select_limit,
                'selected_count' => $o->photos->where('is_selected', true)->count(),
                'photo_count'    => $o->photos->count(),
                'checked_in_at'  => $o->checked_in_at?->format('d M Y H:i'),
                'completed_at'   => $o->completed_at?->format('d M Y H:i'),
                'files_delete_at'=> $o->files_delete_at?->format('d M Y'),
                'is_files_expired'=> $o->isFilesExpired(),
                'created_at'     => $o->created_at->format('d M Y'),
            ]);

        return Inertia::render('LabAdmin/JasaOrders/Index', [
            'lab'     => $lab,
            'orders'  => $orders,
            'filters' => $request->only('status', 'search'),
            'statusOptions' => [
                'pending', 'paid', 'checked_in', 'shooting',
                'uploading', 'selecting', 'editing', 'completed', 'cancelled',
            ],
        ]);
    }

    // GET /lab-admin/{lab}/jasa-orders/{order}
    public function show(Lab $lab, JasaOrder $jasaOrder)
    {
        abort_if(!auth()->user()->isAdminOfLab($lab->id), 403);
        abort_if($jasaOrder->lab_id !== $lab->id, 404);

        $jasaOrder->load(['user', 'photos.comments.user', 'serviceOrder']);

        return Inertia::render('LabAdmin/JasaOrders/Show', [
            'lab'   => $lab,
            'order' => [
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
            ],
        ]);
    }

    // POST /lab-admin/{lab}/jasa-orders/check-in
    public function checkIn(Request $request, Lab $lab)
    {
        abort_if(!auth()->user()->isAdminOfLab($lab->id), 403);
        $request->validate(['qr_token' => 'required|string']);

        try {
            $order = $this->service->checkIn($request->qr_token);
            return back()->with('success', "User {$order->user->name} berhasil check-in.");
        } catch (\Exception $e) {
            return back()->withErrors(['qr_token' => 'QR code tidak valid atau status tidak sesuai.']);
        }
    }

    // PATCH /lab-admin/{lab}/jasa-orders/{order}/start-shooting
    public function startShooting(Lab $lab, JasaOrder $jasaOrder)
    {
        abort_if(!auth()->user()->isAdminOfLab($lab->id), 403);
        $this->service->startShooting($jasaOrder);
        return back()->with('success', 'Sesi foto dimulai.');
    }

    // POST /lab-admin/{lab}/jasa-orders/{order}/upload-photos
    public function uploadPhotos(Request $request, Lab $lab, JasaOrder $jasaOrder)
    {
        abort_if(!auth()->user()->isAdminOfLab($lab->id), 403);
        $request->validate([
            'photos'   => 'required|array|min:1',
            'photos.*' => 'image|max:10240',
        ]);

        $this->service->uploadRawPhotos($jasaOrder, $request->file('photos'));
        return back()->with('success', count($request->file('photos')) . ' foto berhasil diupload.');
    }

    // POST /lab-admin/{lab}/jasa-orders/{order}/photos/{photo}/upload-final
    public function uploadFinal(Request $request, Lab $lab, JasaOrder $jasaOrder, $photoId)
    {
        abort_if(!auth()->user()->isAdminOfLab($lab->id), 403);
        $request->validate(['final' => 'required|image|max:20480']);

        $photo = $jasaOrder->photos()->findOrFail($photoId);
        $this->service->uploadFinalPhoto($photo, $request->file('final'));
        return back()->with('success', 'Foto final berhasil diupload.');
    }

    // PATCH /lab-admin/{lab}/jasa-orders/{order}/complete
    public function complete(Lab $lab, JasaOrder $jasaOrder)
    {
        abort_if(!auth()->user()->isAdminOfLab($lab->id), 403);
        $this->service->complete($jasaOrder);
        return back()->with('success', 'Order selesai. File akan otomatis dihapus dalam 7 hari.');
    }
}