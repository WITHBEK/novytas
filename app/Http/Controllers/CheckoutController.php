<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentUnavailableException;
use App\Http\Requests\CheckoutRequest;
use App\OrderStatus;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(Request $request, CartService $cart, CheckoutService $checkout): View|RedirectResponse
    {
        $summary = $cart->summary();
        if (! $summary['count']) {
            return to_route('cart.index');
        }
        $token = $checkout->token();
        $order = $checkout->existing($token);
        if ($order?->order_status === OrderStatus::Cancelled && ! $order->isPaid()) {
            // The previous attempt expired; let the customer start a fresh order from the same cart.
            $checkout->forgetToken();
            [$token, $order] = [$checkout->token(), null];
        }
        if ($order) {
            return to_route($order->isPaid() ? 'orders.success' : 'payment.show', $order->order_number);
        }

        return view('pages.checkout', ['cart' => $summary, 'checkoutToken' => $token, 'prefill' => $this->prefill($request)]);
    }

    public function store(CheckoutRequest $request, CheckoutService $checkout, PaymentService $payments, CartService $cart): RedirectResponse
    {
        $order = $checkout->create($request->validated());
        if ($order->isPaid()) {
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

    /** Signed-in customers start from their profile and the address of their last order. */
    private function prefill(Request $request): array
    {
        $user = $request->user();
        if (! $user) {
            return [];
        }
        $last = $user->orders()->latest('id')->first(['customer_name', 'phone', 'delivery_address']);

        return [
            'customer_name' => $user->name ?: $last?->customer_name,
            'phone' => $user->phone ?: $last?->phone,
            'delivery_address' => $last?->delivery_address,
        ];
    }
}
