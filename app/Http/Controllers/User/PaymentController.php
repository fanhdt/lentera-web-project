<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\Request;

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
}
