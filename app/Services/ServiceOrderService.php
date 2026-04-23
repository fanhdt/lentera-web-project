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
     */
    public function getLabServices(Lab $lab, array $filters = [])
    {
        return LabService::where('lab_id', $lab->id)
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
    }

    /**
     * Buat order baru dari keranjang user.
     *
     * Untuk tipe SEWA:
     *   $item harus mengandung 'days' (jumlah hari sewa)
     *   harga = price_per_day × days × quantity
     *
     * Untuk tipe JASA:
     *   harga = price × quantity
     *
     * $data['items'] berisi array of:
     *   { lab_service_id, quantity, days? }
     */
    public function createOrder(Lab $lab, User $user, array $data): ServiceOrder
    {
        return DB::transaction(function () use ($lab, $user, $data) {
            // Ambil semua service yang dipesan sekaligus (1 query)
            $serviceIds = collect($data['items'])->pluck('lab_service_id');

            $services = LabService::whereIn('id', $serviceIds)
                ->where('lab_id', $lab->id)
                ->active()
                ->get()
                ->keyBy('id');

            // Validasi: semua service harus ditemukan
            if ($services->count() !== $serviceIds->unique()->count()) {
                throw new \Exception('Beberapa layanan tidak tersedia.');
            }

            // Hitung subtotal tiap item dan total keseluruhan
            $orderItems = [];
            $subtotal   = 0;

            foreach ($data['items'] as $item) {
                $service  = $services[$item['lab_service_id']];
                $quantity = (int) ($item['quantity'] ?? 1);

                // ── Hitung harga berdasarkan tipe ────────────────────────────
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
                        'price'          => $unitPrice,   // snapshot harga per hari
                        'unit'           => 'hari',
                        'quantity'       => $days * $quantity,
                        'subtotal'       => $itemSubtotal,
                    ];
                } else {
                    // Jasa — price boleh null (custom/negosiasi), set 0 jika null
                    $unitPrice    = (float) ($service->price ?? 0);
                    $itemSubtotal = $unitPrice * $quantity;

                    $orderItems[] = [
                        'lab_service_id' => $service->id,
                        'service_name'   => $service->name,
                        'price'          => $unitPrice,   // snapshot
                        'unit'           => 'layanan',
                        'quantity'       => $quantity,
                        'subtotal'       => $itemSubtotal,
                    ];
                }

                $subtotal += $itemSubtotal;
            }

            // Buat record order
            $order = ServiceOrder::create([
                'order_number' => $this->generateOrderNumber(),
                'lab_id'       => $lab->id,
                'user_id'      => $user->id,
                'status'       => 'pending',
                'notes'        => $data['notes'] ?? null,
                'subtotal'     => $subtotal,
                'discount'     => 0,
                'total'        => $subtotal,
            ]);

            // Buat semua item sekaligus (1 query)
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
