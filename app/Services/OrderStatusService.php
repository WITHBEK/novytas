<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentUnavailableException;
use App\Models\Order;
use App\OrderStatus;
use App\PaymentStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    public function __construct(private StockService $stock, private PaymentGateway $gateway) {}

    public function update(Order $order, OrderStatus $next, OrderStatus $expected): void
    {
        $locked = DB::transaction(function () use ($order, $next, $expected) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->order_status !== $expected || ! in_array($next, $locked->order_status->next(), true)) {
                throw ValidationException::withMessages(['order_status' => 'Энэ төлөв рүү шилжүүлэх боломжгүй. Хуудсаа шинэчилнэ үү.']);
            }
            $locked->order_status = $next;
            // Keep the delivery timeline in step when staff move an order by hand.
            match ($next) {
                OrderStatus::Shipped => $locked->shipped_at ??= now(),
                OrderStatus::Delivered => $locked->delivered_at ??= now(),
                default => null,
            };
            $locked->save();
            if ($next === OrderStatus::Cancelled) {
                // Cancelled orders are never shipped, so their held units go back on sale.
                $this->stock->release($locked);
            }

            return $locked;
        });
        if ($next === OrderStatus::Cancelled && ! $locked->isPaid()) {
            $this->closeOpenInvoice($locked);
        }
    }

    /**
     * Removes an order with its items and payment records. An open QPay invoice is closed first (if that
     * fails nothing is deleted, so the customer can never pay for an order that no longer exists), and
     * units held for an undelivered order go back on sale.
     */
    public function delete(Order $order): void
    {
        $payment = $order->payments()->latest('id')->first();
        if ($payment?->status === PaymentStatus::Pending->value && $payment->invoice_id && $payment->provider === $this->gateway->provider()) {
            $this->gateway->cancelInvoice($payment);
        }
        DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->order_status, [OrderStatus::Shipped, OrderStatus::Delivered], true)) {
                $this->stock->release($locked);
            }
            $locked->items()->delete();
            $locked->payments()->delete();
            $locked->delete();
        });
    }

    /** Best effort: if this fails and the customer still pays, the payment is recorded and flagged for refund. */
    private function closeOpenInvoice(Order $order): void
    {
        $payment = $order->payments()->latest('id')->first();
        if ($payment?->status !== PaymentStatus::Pending->value || ! $payment->invoice_id || $payment->provider !== $this->gateway->provider()) {
            return;
        }
        try {
            $this->gateway->cancelInvoice($payment);
        } catch (PaymentUnavailableException) {
            // Logged by the gateway.
        }
    }
}
