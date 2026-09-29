<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentUnavailableException;
use App\Http\Requests\CheckoutRequest;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(CartService $cart, CheckoutService $checkout): View|RedirectResponse
    {
        $summary = $cart->summary();
        if (! $summary['count']) {
            return to_route('cart.index');
        }
        $token = $checkout->token();
        if ($order = $checkout->existing($token)) {
            return to_route($order->payment_status === 'paid' ? 'orders.success' : 'payment.show', $order->order_number);
        }

        return view('pages.checkout', ['cart' => $summary, 'checkoutToken' => $token]);
    }

    public function store(CheckoutRequest $request, CheckoutService $checkout, PaymentService $payments, CartService $cart): RedirectResponse
    {
        $order = $checkout->create($request->validated());
        if ($order->payment_status === 'paid') {
            $cart->clearForOrder($order);

            return to_route('orders.success', $order->order_number);
        }
        try {
            $payments->invoice($order);
        } catch (PaymentUnavailableException $exception) {
            return to_route('payment.show', $order->order_number)->withErrors(['payment' => $exception->getMessage()]);
        }

        return to_route('payment.show', $order->order_number);
    }
}
