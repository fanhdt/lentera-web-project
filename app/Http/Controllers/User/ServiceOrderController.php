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
use App\Models\LabService;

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
        $paginator = $this->orderService->getLabServices($lab, $request->only('search'));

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
     * GET /labs/{lab}/services/{service}
     */
    public function showService(Lab $lab, \App\Models\LabService $service)
    {
        if ($service->lab_id !== $lab->id) {
            abort(404);
        }

        return inertia('User/Services/ServiceDetail', [
            'lab' => $lab,
            'service' => $service,
        ]);
    }

    /**
     * POST /labs/{lab}/orders
     */
public function store(StoreServiceOrderRequest $request, Lab $lab = null)
{
    $items = $request->input('items');
    if (!$lab && !empty($items)) {
        $firstService = LabService::find($items[0]['lab_service_id']);
        if ($firstService) {
            $lab = $firstService->lab;
        }
    }
    if (!$lab) {
        return back()->withErrors(['lab' => 'Lab tidak ditemukan']);
    }

    // Buat order menggunakan ServiceOrderService
    $order = app(ServiceOrderService::class)->createOrder(
        $lab,
        auth()->user(),
        $request->validated()
    );

    // Redirect ke halaman detail order
    return redirect()->route('orders.show', $order->id);
}
    /**
     * GET /orders/my
     */
    public function myOrders(Request $request)
    {
        $paginator = ServiceOrder::with(['lab', 'items', 'payment'])
            ->where('user_id', auth()->id())
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(10)
            ->withQueryString();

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
     * Halaman Review Checkout ala Shopee (Show.vue)
     */
    public function show(ServiceOrder $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        $order->load('lab', 'items.labService', 'user', 'payment');

        return inertia('User/Orders/Show', [
            'order' => $order,
        ]);
    }

    /**
     * POST /orders/{order}/pay
     * Menyimpan hari, menghitung total, membuat token, dan lanjut ke Checkout
     */
    public function pay(Request $request, ServiceOrder $order)
{
    if ($order->user_id !== auth()->id()) abort(403);
    if (!$order->isPending()) return back()->with('error', 'Order tidak pending.');

    $validated = $request->validate([
        'days'   => 'nullable|array',
        'days.*' => 'required|integer|min:1',
    ]);

    if (isset($validated['days'])) {
        $order->loadMissing('items.labService');
        foreach ($order->items as $item) {
            $type = $item->type ?? $item->labService?->type;
            if ($type === 'sewa' && isset($validated['days'][$item->id])) {
                $days = $validated['days'][$item->id];
                $item->update([
                    'days'     => $days,
                    'subtotal' => $item->price * $days * $item->quantity,
                ]);
            }
        }
        $order->update(['total' => $order->items()->sum('subtotal')]);
    }


   $order->update([
    'pickup_deadline' => now()->addDays(3), // 3 hari untuk pickup setelah bayar
]);

$this->paymentService->createSnapToken($order->fresh(['items', 'user']));

    return redirect()->route('orders.checkout', $order->id);
}

// ── Keranjang ──────────────────────────────────────────────────────────────

/**
 * Tampilkan halaman keranjang
 */
public function cart()
{
    $cart = session()->get('cart', []);
    $serviceIds = array_keys($cart);
    $services = LabService::whereIn('id', $serviceIds)->get()->keyBy('id');

    $items = [];
    foreach ($cart as $id => $data) {
        if (isset($services[$id])) {
            $items[] = [
                'service'  => $services[$id],
                'quantity' => $data['quantity'] ?? 1,
                'days'     => $data['days'] ?? 1,
                'checked'  => $data['checked'] ?? true,
            ];
        }
    }

    return inertia('User/Cart/Index', [
        'items' => $items,
    ]);
}

/**
 * Tambah item ke keranjang (AJAX)
 */
public function addToCart(Request $request)
{
    $validated = $request->validate([
        'service_id' => 'required|exists:lab_services,id',
        'quantity'   => 'required|integer|min:1',
        'days'       => 'nullable|integer|min:1',
    ]);

    $cart = session()->get('cart', []);
    $id = $validated['service_id'];

    if (isset($cart[$id])) {
        $cart[$id]['quantity'] += $validated['quantity'];
        if (isset($validated['days'])) {
            $cart[$id]['days'] = $validated['days'];
        }
    } else {
        $cart[$id] = [
            'quantity' => $validated['quantity'],
            'days'     => $validated['days'] ?? 1,
            'checked'  => true,
        ];
    }

    session()->put('cart', $cart);

    return response()->json([
        'success' => true,
        'cart'    => $cart,
        'total'   => array_sum(array_column($cart, 'quantity')),
    ]);
}

/**
 * Hapus item dari keranjang
 */
public function removeFromCart($serviceId)
{
    $cart = session()->get('cart', []);
    unset($cart[$serviceId]);
    session()->put('cart', $cart);
    return back()->with('success', 'Item dihapus dari keranjang.');
}

/**
 * Update item (quantity/days/checked)
 */
public function updateCart(Request $request, $serviceId)
{
    $cart = session()->get('cart', []);
    if (!isset($cart[$serviceId])) {
        abort(404);
    }

    $validated = $request->validate([
        'quantity' => 'nullable|integer|min:1',
        'days'     => 'nullable|integer|min:1',
        'checked'  => 'nullable|boolean',
    ]);

    foreach ($validated as $key => $value) {
        if ($key !== 'checked') {
            $cart[$serviceId][$key] = $value;
        } else {
            $cart[$serviceId]['checked'] = $value;
        }
    }

    session()->put('cart', $cart);
    return back()->with('success', 'Keranjang diperbarui.');
}


public function checkoutCart(Request $request)
{
    $cart = session()->get('cart', []);
    $selectedIds = $request->input('items', array_keys($cart));

    // Ambil data service
    $services = LabService::whereIn('id', $selectedIds)->get()->keyBy('id');

    // Buat order item sementara (tanpa menyimpan dulu)
    $orderItems = [];
    $total = 0;
    foreach ($selectedIds as $id) {
        if (!isset($cart[$id])) continue;
        $service = $services[$id] ?? null;
        if (!$service) continue;

        $quantity = $cart[$id]['quantity'] ?? 1;
        $days = $cart[$id]['days'] ?? 1;
        $price = $service->type === 'sewa' ? $service->price_per_day : $service->price;
        $subtotal = $service->type === 'sewa' ? $price * $days * $quantity : $price * $quantity;

        $orderItems[] = [
            'lab_service_id' => $service->id,
            'service_name' => $service->name,
            'price' => $price,
            'unit' => $service->type === 'sewa' ? 'hari' : 'layanan',
            'quantity' => $service->type === 'sewa' ? $quantity * $days : $quantity,
            'subtotal' => $subtotal,
        ];
        $total += $subtotal;
    }

    // Hapus item yang sudah dipilih dari cart
    foreach ($selectedIds as $id) {
        unset($cart[$id]);
    }
    session()->put('cart', $cart);

    // Buat order di database
    $order = ServiceOrder::create([
        'order_number' => 'SO-' . date('Ymd') . '-' . strtoupper(uniqid()),
        'lab_id' => $services->first()->lab_id ?? null,
        'user_id' => auth()->id(),
        'status' => 'pending',
        'subtotal' => $total,
        'discount' => 0,
        'total' => $total,
        'pickup_deadline' => now()->addDays(3),
    ]);

    // Simpan items
    $order->items()->createMany($orderItems);

    // Redirect ke halaman order detail
    return redirect()->route('orders.show', $order->id);
}
    /**
     * GET /orders/{order}/checkout
     * Halaman khusus untuk menampilkan popup Midtrans
     */
    public function checkout(ServiceOrder $order)
{
    if ($order->user_id !== auth()->id()) abort(403);
    if (!$order->isPending()) {
        return redirect()->route('orders.show', $order->id);
    }

    $order->load('payment');

    return inertia('User/Orders/Checkout', [
        'order'     => $order,
        'payment'   => $order->payment,
        'clientKey' => config('services.midtrans.client_key'),
        'isLocal'   => app()->environment('local'), // <-- Tambahkan baris ini
    ]);
}

    /**
     * POST /orders/{order}/cancel
     */
    public function cancel(ServiceOrder $order)
    {
        if ($order->user_id !== auth()->id()) abort(403);
        $this->orderService->cancelOrder($order);
        return back()->with('success', 'Order berhasil dibatalkan.');
    }
}
