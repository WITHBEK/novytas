<?php

namespace App\Services;

use App\Models\Order;
use App\OrderStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    public function update(Order $order, OrderStatus $next, OrderStatus $expected): void
    {
        DB::transaction(function () use ($order, $next, $expected) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->order_status !== $expected || ! in_array($next, $locked->order_status->next(), true)) {
                throw ValidationException::withMessages(['order_status' => 'Энэ төлөв рүү шилжүүлэх боломжгүй. Хуудсаа шинэчилнэ үү.']);
            }
            $locked->order_status = $next;
            $locked->save();
        });
    }
}
