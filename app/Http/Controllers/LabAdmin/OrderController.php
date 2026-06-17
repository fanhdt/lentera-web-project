<?php

namespace App\Http\Controllers\LabAdmin;

use App\Models\Lab;
use App\Http\Controllers\Controller;
use App\Http\Requests\LabAdmin\UpdateOrderStatusRequest;
use App\Models\ServiceOrder;
use App\Services\ServiceOrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private ServiceOrderService $orderService) {}

    // GET /lab-admin/{lab}/orders
    // Tambahkan Lab $lab agar sinkron dengan parameter URL
    public function index(Request $request, Lab $lab)
    {
        // Pastikan admin ini memang berhak mengakses lab tersebut
        abort_if(!auth()->user()->isAdminOfLab($lab->id), 403, 'Akses ditolak.');

        $orders = ServiceOrder::with(['user', 'items', 'payment'])
            ->where('lab_id', $lab->id)
            ->when(
                $request->status,
                fn($q, $s) => $q->where('status', $s)
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return inertia('LabAdmin/Orders/Index', [
            'orders'  => $orders,
            'filters' => $request->only('status'),
            'lab'     => $lab // Kirim data lab ke Vue jika diperlukan
        ]);
    }

    // GET /lab-admin/{lab}/orders/{order}
    // BERSIHKAN DARI UpdateOrderStatusRequest
    public function show(Lab $lab, ServiceOrder $order)
    {
        $this->authorizeOrder($lab, $order);

        // Load relasi datanya
        $order->load('user', 'items.labService', 'payment');

        return inertia('LabAdmin/Orders/Show', [
            'lab' => $lab,
            'order' => $order
        ]);
    }

    // PATCH /lab-admin/{lab}/orders/{order}/status
    // Tambahkan Lab $lab di tengah agar urutan parameternya pas dengan URL
    public function updateStatus(UpdateOrderStatusRequest $request, Lab $lab, ServiceOrder $order)
    {
        $this->authorizeOrder($lab, $order);

        $this->orderService->updateStatus(
            $order,
            $request->status,
            $request->lab_notes
        );

        return back()->with('success', 'Status order berhasil diperbarui.');
    }

    // Perbarui fungsi helper ini agar lebih presisi mengecek lab dari URL vs lab dari Order
    private function authorizeOrder(Lab $lab, ServiceOrder $order): void
    {
        // 1. Cek apakah admin berhak di lab ini
        abort_if(!auth()->user()->isAdminOfLab($lab->id), 403, 'Anda bukan admin di lab ini.');

        // 2. Cek apakah order ini memang milik lab ini
        abort_if($order->lab_id !== $lab->id, 404, 'Order tidak ditemukan di lab ini.');
    }
}
