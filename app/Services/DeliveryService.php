<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Order;
use App\OrderStatus;
use App\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Couriers pick paid orders from a shared pool. Every step locks the order row, so two couriers
 * pressing "Авах" together can never both get the same order.
 */
class DeliveryService
{
    public const READY = [OrderStatus::Confirmed, OrderStatus::Processing];

    /** Paid, not yet taken, and not waiting on staff (stock/refund issues). */
    public function available(): Builder
    {
        return Order::query()->whereNull('courier_id')->whereNull('attention_reason')
            ->where('payment_status', PaymentStatus::Paid->value)
            ->whereIn('order_status', array_map(fn ($status) => $status->value, self::READY));
    }

    public function claim(Admin $courier, Order $order): void
    {
        $this->locked($order, function (Order $locked) use ($courier) {
            if (! $this->available()->whereKey($locked->id)->exists()) {
                $this->fail('Энэ захиалгыг өөр хүргэгч авсан эсвэл хүргэх боломжгүй болсон байна.');
            }
            $locked->forceFill(['courier_id' => $courier->id, 'claimed_at' => now()])->save();
        });
    }

    public function ship(Admin $courier, Order $order): void
    {
        $this->locked($order, function (Order $locked) use ($courier) {
            $this->ensureOwn($courier, $locked, self::READY);
            $locked->forceFill(['order_status' => OrderStatus::Shipped, 'shipped_at' => now()])->save();
        });
    }

    public function deliver(Admin $courier, Order $order): void
    {
        $this->locked($order, function (Order $locked) use ($courier) {
            $this->ensureOwn($courier, $locked, [OrderStatus::Shipped]);
            $locked->forceFill(['order_status' => OrderStatus::Delivered, 'delivered_at' => now()])->save();
        });
    }

    /** An admin checks a delivery the courier reported as handed over. */
    public function confirm(Admin $admin, Order $order): void
    {
        $this->locked($order, function (Order $locked) use ($admin) {
            if ($locked->order_status !== OrderStatus::Delivered || $locked->delivery_confirmed_at) {
                $this->fail('Зөвхөн хүргэгдсэн, баталгаажаагүй захиалгыг баталгаажуулна.');
            }
            $locked->forceFill(['delivery_confirmed_at' => now(), 'delivery_confirmed_by' => $admin->id])->save();
        });
    }

    /** Hands an order back to the pool before it has left for delivery. */
    public function release(Admin $courier, Order $order): void
    {
        $this->locked($order, function (Order $locked) use ($courier) {
            $this->ensureOwn($courier, $locked, self::READY);
            $locked->forceFill(['courier_id' => null, 'claimed_at' => null])->save();
        });
    }

    private function ensureOwn(Admin $courier, Order $order, array $statuses): void
    {
        if ($order->courier_id !== $courier->id || ! in_array($order->order_status, $statuses, true)) {
            $this->fail('Энэ үйлдлийг хийх боломжгүй. Хуудсаа шинэчилнэ үү.');
        }
    }

    private function locked(Order $order, callable $change): void
    {
        DB::transaction(fn () => $change(Order::whereKey($order->id)->lockForUpdate()->firstOrFail()), 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['delivery' => $message]);
    }
}
