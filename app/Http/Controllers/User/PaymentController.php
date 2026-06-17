<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use App\Models\Payment;
use App\Models\ServiceOrder;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    /**
     * POST /webhook/midtrans
     * Endpoint ini dipanggil oleh server Midtrans — bukan oleh user.
     * Harus dikecualikan dari CSRF middleware.
     */
    public function webhook(Request $request, PaymentService $paymentService)
    {
        try {
            $paymentService->handleWebhook($request->all());
            return response()->json(['status' => 'ok']);
        } catch (\Exception $e) {
            // Log error tapi tetap return 200 supaya Midtrans tidak retry
            \Log::error('Midtrans webhook error: ' . $e->getMessage(), [
                'payload' => $request->all(),
            ]);
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }
    }

    public function simulatePayment(ServiceOrder $order, Request $request)
    {
        // Validasi akses: hanya pemilik order atau super_admin
        if (auth()->id() !== $order->user_id && !auth()->user()->hasRole('super_admin')) {
            abort(403, 'Anda tidak memiliki akses ke order ini.');
        }

        // Pastikan order masih pending
        if (!$order->isPending()) {
            return back()->with('error', 'Order tidak dalam status pending, tidak bisa disimulasi.');
        }

        // Cek apakah sudah ada payment record
        $payment = $order->payment;

        if ($payment && $payment->status === 'paid') {
            return back()->with('info', 'Order ini sudah lunas.');
        }

        // Buat atau update payment dengan status paid
        if (!$payment) {
            $payment = new Payment();
            $payment->order_id = $order->id;
            $payment->user_id = $order->user_id;
            $payment->amount = $order->total;
            $payment->payment_method = 'simulate';
            $payment->status = 'paid';
            $payment->paid_at = now();
            $payment->snap_token = null; // kosongkan karena tidak pakai Midtrans
            $payment->save();
        } else {
            $payment->status = 'paid';
            $payment->paid_at = now();
            $payment->save();
        }

        // Update status order menjadi 'paid' (atau 'completed' jika langsung selesai)
        $order->status = 'paid';
        $order->save();

        // Log aktivitas (opsional)
        Log::info("Simulasi pembayaran untuk order {$order->order_number} oleh user " . auth()->id());

        // Redirect ke halaman detail order dengan pesan sukses
        return redirect()->route('orders.show', $order->id)
            ->with('success', '✅ Pembayaran berhasil disimulasikan! Order sekarang lunas.');
    }
}
