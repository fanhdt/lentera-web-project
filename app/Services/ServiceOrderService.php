<?php

namespace App\Services;

use App\Models\Lab;
use App\Models\LabService;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ServiceOrderService
{
    /**
     * Ambil daftar layanan aktif milik sebuah lab (untuk halaman browse user).
     *
     * BUG FIX: Sebelumnya paginator dikembalikan tanpa memanggil ->append(),
     * sehingga accessor `image_url_formatted`, `formatted_price`, dll. tidak
     * ikut dalam response JSON. Akibatnya Vue selalu mendapat null untuk gambar.
     *
     * Solusi: iterasi collection hasil paginator dan panggil ->append() pada
     * setiap model sebelum dikembalikan.
     */
    public function getLabServices(Lab $lab, array $filters = [])
    {
        $paginator = LabService::where('lab_id', $lab->id)
            ->active()
            ->when(
                $filters['search'] ?? null,
                fn($q, $s) => $q->where('name', 'like', "%{$s}%")
                                ->orWhere('description', 'like', "%{$s}%")
            )
            ->when(
                $filters['type'] ?? null,
                fn($q, $t) => $q->where('type', $t)
            )
            ->paginate(12)
            ->withQueryString();

        // FIX: append semua accessor yang dibutuhkan Vue ke setiap item
        $paginator->getCollection()->transform(function (LabService $service) {
            return $service->append([
                'image_url_formatted',
                'is_external',
                'formatted_price',
                'formatted_price_per_day',
            ]);
        });

        return $paginator;
    }

    /**
     * Buat order baru dari keranjang user.
     */
    public function createOrder(Lab $lab, User $user, array $data): ServiceOrder
    {
        return DB::transaction(function () use ($lab, $user, $data) {
            $serviceIds = collect($data['items'])->pluck('lab_service_id');

            $services = LabService::whereIn('id', $serviceIds)
                ->where('lab_id', $lab->id)
                ->active()
                ->get()
                ->keyBy('id');

            if ($services->count() !== $serviceIds->unique()->count()) {
                throw new \Exception('Beberapa layanan tidak tersedia.');
            }

            $orderItems = [];
            $subtotal   = 0;

            foreach ($data['items'] as $item) {
                $service  = $services[$item['lab_service_id']];
                $quantity = (int) ($item['quantity'] ?? 1);

                if ($service->type === 'sewa') {
                    $days = (int) ($item['days'] ?? 1);

                    if (! $service->price_per_day) {
                        throw new \Exception("Layanan \"{$service->name}\" belum memiliki harga per hari.");
                    }

                    $unitPrice    = (float) $service->price_per_day;
                    $itemSubtotal = $unitPrice * $days * $quantity;

                    $orderItems[] = [
                        'lab_service_id' => $service->id,
                        'service_name'   => $service->name,
                        'price'          => $unitPrice,
                        'unit'           => 'hari',
                        'quantity'       => $days * $quantity,
                        'subtotal'       => $itemSubtotal,
                    ];
                } else {
                    $unitPrice    = (float) ($service->price ?? 0);
                    $itemSubtotal = $unitPrice * $quantity;

                    $orderItems[] = [
                        'lab_service_id' => $service->id,
                        'service_name'   => $service->name,
                        'price'          => $unitPrice,
                        'unit'           => 'layanan',
                        'quantity'       => $quantity,
                        'subtotal'       => $itemSubtotal,
                    ];
                }

                $subtotal += $itemSubtotal;
            }

            $order = ServiceOrder::create([
                'order_number'    => $this->generateOrderNumber(),
                'lab_id'          => $lab->id,
                'user_id'         => $user->id,
                'status'          => 'pending',
                'notes'           => $data['notes'] ?? null,
                'subtotal'        => $subtotal,
                'discount'        => 0,
                'total'           => $subtotal,
                'pickup_deadline' => now()->addHours(24),
            ]);

            $order->items()->createMany($orderItems);

            return $order->load('items', 'lab');
        });
    }

    /**
     * Update status order oleh lab admin.
     */
    public function updateStatus(
        ServiceOrder $order,
        string $status,
        ?string $labNotes = null
    ): ServiceOrder {
        $data = ['status' => $status];

        if ($labNotes !== null) {
            $data['lab_notes'] = $labNotes;
        }
        if ($status === 'completed') {
            $data['completed_at'] = now();
        }

        $order->update($data);

        return $order->fresh();
    }

    /**
     * Batalkan order — hanya bisa kalau masih pending/paid.
     */
    public function cancelOrder(ServiceOrder $order): ServiceOrder
    {
        if (! $order->isCancellable()) {
            throw new \Exception('Order tidak dapat dibatalkan pada status saat ini.');
        }

        return $this->updateStatus($order, 'cancelled');
    }

    private function generateOrderNumber(): string
    {
        return 'SO-' . date('Ymd') . '-' . strtoupper(Str::random(6));
    }
}