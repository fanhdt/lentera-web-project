<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\ServiceOrder;
use Illuminate\Support\Str;
use Midtrans\Config as MidtransConfig;
use Midtrans\Notification;
use Midtrans\Snap;

class PaymentService
{
    public function __construct()
{
    MidtransConfig::$serverKey    = config('services.midtrans.server_key');
    MidtransConfig::$isProduction = config('services.midtrans.is_production');
    MidtransConfig::$isSanitized  = config('services.midtrans.is_sanitized');
    MidtransConfig::$is3ds        = config('services.midtrans.is_3ds');

    // Matikan verifikasi SSL — hanya untuk development di localhost
    // Hapus baris ini saat deploy ke production
    // MidtransConfig::$curlOptions = [
    //     64 => false,
    // ];
}

    /**
     * Buat record payment dan minta snap_token ke Midtrans.
     * Dipanggil saat user klik "Bayar" pada detail order.
     */
    public function createSnapToken(ServiceOrder $order): Payment
    {
        // Buat record payment dulu di database kita
        $payment = Payment::create([
            'service_order_id' => $order->id,
            'payment_number'   => $this->generatePaymentNumber(),
            'status'           => 'pending',
            'amount'           => $order->total,
            'expired_at'       => now()->addHours(24),
        ]);

        // Siapkan parameter untuk dikirim ke Midtrans
        $params = [
            'transaction_details' => [
                // order_id di Midtrans = payment_number kita
                // bukan service_order id, supaya tiap attempt punya ID unik
                'order_id'     => $payment->payment_number,
                'gross_amount' => (int) $order->total,
            ],
            'item_details' => $order->items->map(fn($item) => [
                'id'       => (string) $item->lab_service_id,
                'price'    => (int) $item->price,
                'quantity' => $item->quantity,
                'name'     => $item->service_name,
            ])->toArray(),
            'customer_details' => [
                'first_name' => $order->user->name,
                'email'      => $order->user->email,
                'phone'      => $order->user->phone ?? '-',
            ],
            // URL yang dibuka Midtrans setelah transaksi selesai
            'callbacks' => [
                'finish' => route('orders.show', $order->id),
            ],
        ];

        // Minta snap token ke Midtrans
        $snapToken = Snap::getSnapToken($params);

        // Simpan snap_token ke database
        $payment->update(['snap_token' => $snapToken]);

        return $payment;
    }

    /**
     * Handle notifikasi webhook dari Midtrans.
     * Dipanggil dari endpoint POST /webhook/midtrans.
     */
    public function handleWebhook(array $rawData): void
    {
        // Verifikasi signature — keamanan penting!
        $this->verifySignature($rawData);

        $notification = new Notification();

        $paymentNumber     = $notification->order_id;
        $transactionStatus = $notification->transaction_status;
        $fraudStatus       = $notification->fraud_status ?? null;

        $payment = Payment::where('payment_number', $paymentNumber)->firstOrFail();

        // Tentukan status payment kita berdasarkan status dari Midtrans
        $newStatus = match (true) {
            $transactionStatus === 'capture' && $fraudStatus === 'accept' => 'paid',
            $transactionStatus === 'settlement'                           => 'paid',
            $transactionStatus === 'pending'                              => 'pending',
            in_array($transactionStatus, ['deny', 'cancel', 'failure'])  => 'failed',
            $transactionStatus === 'expire'                               => 'expired',
            $transactionStatus === 'refund'                               => 'refunded',
            default                                                       => $payment->status,
        };

        $payment->update([
            'status'            => $newStatus,
            'transaction_id'    => $notification->transaction_id,
            'payment_type'      => $notification->payment_type,
            'midtrans_response' => $rawData,
            'paid_at'           => $newStatus === 'paid' ? now() : null,
        ]);

        // Kalau sudah bayar, update status order juga
        if ($newStatus === 'paid') {
    $serviceOrder = $payment->serviceOrder;
    $serviceOrder->update(['status' => 'paid']);

    // ── TAMBAHAN: Cek apakah ada item jasa foto, lalu buat JasaOrder ──
    $hasJasaFoto = $serviceOrder->items()
        ->whereHas('labService', fn($q) => $q->where('type', 'jasa'))
        ->exists();

    if ($hasJasaFoto) {
        app(\App\Services\JasaOrderService::class)
            ->createFromServiceOrder($serviceOrder);
    }
}
    }

    /**
     * Verifikasi bahwa request webhook benar-benar dari Midtrans.
     * Tanpa ini, siapapun bisa kirim request palsu ke endpoint webhook.
     */
    private function verifySignature(array $data): void
    {
        $signatureKey = hash('sha512',
            ($data['order_id'] ?? '') .
            ($data['status_code'] ?? '') .
            ($data['gross_amount'] ?? '') .
            config('services.midtrans.server_key')
        );

        if ($signatureKey !== ($data['signature_key'] ?? '')) {
            throw new \Exception('Invalid Midtrans signature.');
        }
    }

    private function generatePaymentNumber(): string
    {
        return 'PAY-' . date('Ymd') . '-' . strtoupper(Str::random(6));
    }
}
