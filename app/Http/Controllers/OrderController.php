<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function success(Order $order): View|RedirectResponse
    {
        if ($order->payment_status !== 'paid') {
            return to_route('payment.show', $order->order_number);
        }

        return view('orders.success', ['order' => $order->load('items')]);
    }
}
