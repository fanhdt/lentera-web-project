<?php

namespace App\Http\Controllers\LabAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LabAdmin\UpdateOrderStatusRequest;
use App\Models\ServiceOrder;
use App\Services\ServiceOrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private ServiceOrderService $orderService) {}

    // GET /lab-admin/orders
    public function index(Request $request)
    {
        $lab = auth()->user()->adminLabs()->firstOrFail();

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
        ]);
    }

    // GET /lab-admin/orders/{order}
    public function show(ServiceOrder $order)
    {
        $this->authorizeOrder($order);
        $order->load('user', 'items.labService', 'payment');

        return inertia('LabAdmin/Orders/Show', compact('order'));
    }

    // PATCH /lab-admin/orders/{order}/status
    public function updateStatus(UpdateOrderStatusRequest $request, ServiceOrder $order)
    {
        $this->authorizeOrder($order);

        $this->orderService->updateStatus(
            $order,
            $request->status,
            $request->lab_notes
        );

        return back()->with('success', 'Status order berhasil diperbarui.');
    }

    private function authorizeOrder(ServiceOrder $order): void
    {
        $lab = auth()->user()->adminLabs()->firstOrFail();
        if ($order->lab_id !== $lab->id) {
            abort(403);
        }
    }
}
