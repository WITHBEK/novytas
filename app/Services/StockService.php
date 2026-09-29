<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;

/** Callers must hold a lock on the order row and run inside a transaction. */
class StockService
{
    public const RESERVED = 'reserved';

    public const COMMITTED = 'committed';

    public const RELEASED = 'released';

    /** Takes stock for an order that holds no reservation. Returns false (and changes nothing) when any line is short. */
    public function take(Order $order): bool
    {
        $quantities = $this->quantities($order);
        if ($quantities === []) {
            return false;
        }
        $products = Product::published()->whereIn('id', array_keys($quantities))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        foreach ($quantities as $id => $quantity) {
            if (! $products->has($id) || $quantity < 1 || $products[$id]->stock_quantity < $quantity) {
                return false;
            }
        }
        foreach ($quantities as $id => $quantity) {
            $products[$id]->decrement('stock_quantity', $quantity);
        }
        $order->forceFill(['stock_state' => self::COMMITTED])->save();

        return true;
    }

    /** Returns held stock to the catalog. Unpublished or deleted products still get their units back. */
    public function release(Order $order): void
    {
        if (! in_array($order->stock_state, [self::RESERVED, self::COMMITTED], true)) {
            return;
        }
        $quantities = $this->quantities($order);
        $products = Product::whereIn('id', array_keys($quantities))->orderBy('id')->lockForUpdate()->get();
        foreach ($products as $product) {
            $product->increment('stock_quantity', $quantities[$product->id]);
        }
        $order->forceFill(['stock_state' => self::RELEASED])->save();
    }

    /** @return array<int, int> product id => total quantity */
    private function quantities(Order $order): array
    {
        return $order->items()->whereNotNull('product_id')->get()
            ->groupBy('product_id')->map(fn ($rows) => (int) $rows->sum('quantity'))->all();
    }
}
