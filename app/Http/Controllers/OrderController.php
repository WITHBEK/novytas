<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function success(Order $order, CartService $cart): View|RedirectResponse
    {
        if (! $order->isPaid()) {
            return to_route('payment.show', $order->order_number);
        }
        // Also reached straight from the payment page's status poll, so empty the cart here too.
        $cart->clearForOrder($order);

        return view('orders.success', ['order' => $order->load('items')]);
    }
}
