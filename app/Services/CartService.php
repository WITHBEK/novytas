<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartService
{
    private ?array $snapshot = null;

    private ?Request $snapshotRequest = null;

    public function __construct(private Session $session) {}

    /** Session stores identifiers and quantities only. Every display rechecks database price and availability. */
    public function summary(): array
    {
        if ($this->snapshot !== null && $this->snapshotRequest === request()) {
            return $this->snapshot;
        }
        $stored = $this->items();
        $products = Product::published()->forCards()->whereIn('id', array_keys($stored))->get()->keyBy('id');
        $items = [];
        $clean = [];
        $subtotal = 0;
        $count = 0;
        foreach ($stored as $id => $quantity) {
            $product = $products->get($id);
            if (! $product || ! $product->in_stock) {
                continue;
            }
            $quantity = min(max(1, (int) $quantity), $product->stock_quantity, 99);
            $clean[$id] = $quantity;
            $lineTotal = $product->price * $quantity;
            $items[] = ['product' => $product, 'quantity' => $quantity, 'subtotal' => $lineTotal];
            $subtotal += $lineTotal;
            $count += $quantity;
        }
        $this->snapshotRequest = request();
        if ($clean != $stored) {
            $this->session->put('cart.items', $clean);
            $this->session->forget('checkout.token');
        }

        $fee = $count ? $this->deliveryFee() : 0;

        return $this->snapshot = ['items' => $items, 'subtotal' => $subtotal, 'delivery_fee' => $fee, 'total' => $subtotal + $fee, 'count' => $count, 'adjusted' => $clean != $stored];
    }

    public function add(int $id, int $quantity): void
    {
        $this->summary();
        $items = $this->session->get('cart.items', []);
        if (! isset($items[$id]) && count($items) >= 50) {
            throw ValidationException::withMessages(['cart' => 'Сагсанд 50 хүртэл төрлийн бүтээгдэхүүн нэмэх боломжтой.']);
        }
        $this->persistQuantity($id, ($items[$id] ?? 0) + $quantity);
    }

    public function set(int $id, int $quantity): void
    {
        abort_unless(array_key_exists($id, $this->session->get('cart.items', [])), 404);
        $this->persistQuantity($id, $quantity);
    }

    private function persistQuantity(int $id, int $quantity): void
    {
        $product = Product::published()->findOrFail($id);
        if ($product->price < 1) {
            throw ValidationException::withMessages(['quantity' => 'Энэ бүтээгдэхүүний үнэ хараахан тогтоогдоогүй байна. Бидэнтэй холбогдоно уу.']);
        }
        if ($quantity < 1 || $quantity > min(99, $product->stock_quantity)) {
            throw ValidationException::withMessages(['quantity' => 'Сонгосон тоо ширхэг бэлэн нөөцөөс хэтэрсэн байна.']);
        }
        $items = $this->session->get('cart.items', []);
        $items[$id] = $quantity;
        $this->session->put('cart.items', $items);
        $this->session->forget('checkout.token');
        $this->snapshot = null;
    }

    public function remove(int $id): void
    {
        $items = $this->session->get('cart.items', []);
        unset($items[$id]);
        $this->session->put('cart.items', $items);
        $this->session->forget('checkout.token');
        $this->snapshot = null;
    }

    public function items(): array
    {
        $items = $this->session->get('cart.items', []);

        return is_array($items) ? $items : [];
    }

    public function deliveryFee(): int
    {
        return max(0, (int) config('shop.delivery_fee', 0));
    }

    public function clear(): void
    {
        $this->session->forget(['cart.items', 'checkout.token']);
        $this->snapshot = null;
    }

    public function clearForOrder(Order $order): void
    {
        if ($order->isPaid() && $this->session->get('checkout.token') === $order->checkout_token) {
            $this->clear();
        }
    }
}
