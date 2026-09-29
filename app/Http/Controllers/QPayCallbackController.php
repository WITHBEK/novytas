<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentUnavailableException;
use App\Models\Order;
use App\Services\Payments\QPayGateway;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class QPayCallbackController extends Controller
{
    public function __invoke(Request $request, QPayGateway $gateway, PaymentService $payments): JsonResponse
    {
        abort_unless(config('payments.driver') === 'qpay', 404);
        $number = $request->query('order');
        $reference = $request->query('reference');
        abort_unless(is_string($number) && strlen($number) <= 100 && is_string($reference) && strlen($reference) === 64, 404);
        $order = Order::where('order_number', $number)->firstOrFail();
        abort_unless(hash_equals($gateway->callbackReference($order), $reference), 404);
        $payment = $order->payments()->where('provider', 'qpay')->latest('id')->first();
        // The payload is an untrusted notification. Never log body, query or headers.
        Log::info('QPay callback received', ['order_number' => $order->order_number,
            'invoice_id' => $payment?->invoice_id, 'method' => $request->method()]);
        if (! $payment?->invoice_id || $payment->status === 'creating') {
            return response()->json(['message' => 'Retry later'], 503);
        }
        try {
            $payments->verifyAndFinalize($order, $payment);
        } catch (PaymentUnavailableException) {
            return response()->json(['message' => 'Verification unavailable'], 503);
        } catch (ValidationException) {
            // Persisted review state; acknowledge delivery, never claim it was paid.
            return response()->json(['received' => true]);
        }

        return response()->json(['received' => true]);
    }
}
