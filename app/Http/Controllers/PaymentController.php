<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentUnavailableException;
use App\Http\Requests\PaymentActionRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function show(Order $order): View|RedirectResponse
    {
        if ($order->isPaid()) {
            return to_route('orders.success', $order->order_number);
        }

        $payment = $order->payments()->latest('id')->first();

        return view('payments.show', ['order' => $order, 'payment' => $payment,
            'invoice' => $payment?->metadata['invoice'] ?? [],
        ]);
    }

    public function check(PaymentActionRequest $request, Order $order, PaymentService $payments, CartService $cart): RedirectResponse
    {
        try {
            $order = $payments->verifyAndFinalize($order);
        } catch (PaymentUnavailableException $exception) {
            return to_route('payment.show', $order->order_number)->withErrors(['payment' => $exception->getMessage()]);
        }

        return $this->result($order, $cart);
    }

    /**
     * Polled by the payment page with ?verify=1: asks QPay whether the invoice is paid, at most once per
     * 10 seconds per order, so the order confirms without a button even if the callback is late or lost.
     * Between QPay checks it answers from our own record, which the callback also updates.
     */
    public function status(Request $request, Order $order, PaymentService $payments): JsonResponse
    {
        if (! $order->isPaid() && $request->boolean('verify') && Cache::add('payment-verify:'.$order->id, true, 10)) {
            try {
                $order = $payments->verifyAndFinalize($order);
            } catch (PaymentUnavailableException|ValidationException) {
                $order = $order->fresh();
            }
        }

        return response()->json([
            'paid' => $order->isPaid(),
            'status' => $order->payment_status,
            'redirect' => $order->isPaid() ? route('orders.success', $order->order_number) : null,
        ]);
    }

    public function retry(PaymentActionRequest $request, Order $order, PaymentService $payments): RedirectResponse
    {
        try {
            $payments->invoice($order);
        } catch (PaymentUnavailableException $exception) {
            return to_route('payment.show', $order->order_number)->withErrors(['payment' => $exception->getMessage()]);
        }

        return to_route('payment.show', $order->order_number);
    }

    private function result(Order $order, CartService $cart): RedirectResponse
    {
        if ($order->isPaid()) {
            $cart->clearForOrder($order);

            return to_route('orders.success', $order->order_number);
        }

        return to_route('payment.show', $order->order_number)->with('payment_notice', 'Төлбөрийн төлөв шалгагдлаа.');
    }
}
