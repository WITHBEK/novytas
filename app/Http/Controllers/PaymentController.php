<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentUnavailableException;
use App\Http\Requests\PaymentActionRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\Payments\FakeQPayGateway;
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
     * Polled by the payment page. Normally reads our own record, which the QPay callback updates.
     * With ?verify=1 (the customer came back from a bank app) it also asks QPay, at most once per
     * 10 seconds per order, so a missed callback does not leave the customer waiting.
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

    public function simulate(PaymentActionRequest $request, Order $order, FakeQPayGateway $gateway, PaymentService $payments, CartService $cart): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'testing']) && config('payments.driver') === 'fake', 404);
        $gateway->simulateSuccess($order);

        return $this->result($payments->check($order), $cart);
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
