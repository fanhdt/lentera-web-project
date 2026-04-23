<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceOrder\StoreServiceOrderRequest;
use App\Models\Lab;
use App\Models\ServiceOrder;
use App\Services\PaymentService;
use App\Services\ServiceOrderService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class ServiceOrderController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private ServiceOrderService $orderService,
        private PaymentService $paymentService,
    ) {}

    /**
     * GET /labs/{lab}/services
     */
    public function browseServices(Lab $lab, Request $request)
    {
        $paginator = $this->orderService->getLabServices(
            $lab,
            $request->only('search')
        );

        $services = [
            'data'  => $paginator->items(),
            'links' => $paginator->linkCollection()->toArray(),
            'meta'  => [
                'current_page' => $paginator->currentPage(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
                'total'        => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
            ],
        ];

        return inertia('User/Services/Index', [
            'lab'      => $lab,
            'services' => $services,
            'filters'  => $request->only('search'),
        ]);
    }

    /**
     * POST /labs/{lab}/orders
     */
    public function store(StoreServiceOrderRequest $request, Lab $lab)
    {
        $order = $this->orderService->createOrder(
            $lab,
            auth()->user(),
            $request->validated()
        );

        return redirect()
            ->route('orders.show', $order->id)
            ->with('success', 'Order berhasil dibuat! Silakan lanjutkan pembayaran.');
    }

    /**
     * GET /orders/my
     */
    public function myOrders(Request $request)
    {
        $paginator = ServiceOrder::with(['lab', 'items', 'payment'])
            ->where('user_id', auth()->id())
            ->when(
                $request->status,
                fn($q, $s) => $q->where('status', $s)
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Samakan format dengan browseServices supaya AppPagination konsisten
        $orders = [
            'data'  => $paginator->items(),
            'links' => $paginator->linkCollection()->toArray(),
            'meta'  => [
                'current_page' => $paginator->currentPage(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
                'total'        => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
            ],
        ];

        return inertia('User/Orders/Index', [
            'orders'  => $orders,
            'filters' => $request->only('status'),
        ]);
    }

    /**
     * GET /orders/{order}
     */
    public function show(ServiceOrder $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        $order->load('lab', 'items.labService', 'payment');

        return inertia('User/Orders/Show', [
            'order' => $order,
        ]);
    }

    /**
     * POST /orders/{order}/pay
     */
    public function pay(ServiceOrder $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        if (! $order->isPending()) {
            return back()->with('error', 'Order ini tidak dalam status pending.');
        }

        $existingPayment = $order->payment;
        if ($existingPayment && $existingPayment->isPending() && $existingPayment->snap_token) {
            $payment = $existingPayment;
        } else {
            $payment = $this->paymentService->createSnapToken(
                $order->load('items', 'user')
            );
        }

        return inertia('User/Orders/Checkout', [
            'order'     => $order->load('items'),
            'payment'   => $payment,
            'clientKey' => config('services.midtrans.client_key'),
        ]);
    }

    /**
     * POST /orders/{order}/cancel
     */
    public function cancel(ServiceOrder $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        $this->orderService->cancelOrder($order);

        return back()->with('success', 'Order berhasil dibatalkan.');
    }
}
