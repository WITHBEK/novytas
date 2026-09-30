<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\OrderStatus;
use App\PaymentStatus;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private Session $session, private CartService $cart) {}

    public function token(): string
    {
        if (! $this->session->has('guest.order_token')) {
            $this->session->put('guest.order_token', Str::random(64));
        }
        if (! $this->session->has('checkout.token')) {
            $this->session->put('checkout.token', (string) Str::uuid());
        }

        return $this->session->get('checkout.token');
    }

    public function forgetToken(): void
    {
        $this->session->forget('checkout.token');
    }

    public function existing(string $token): ?Order
    {
        $owner = $this->session->get('guest.order_token');

        return is_string($owner) ? Order::where('checkout_token', $token)->where('guest_token_hash', hash('sha256', $owner))->first() : null;
    }

    public function create(array $data): Order
    {
        if ($existing = $this->existing($data['checkout_token'])) {
            return $existing;
        }
        if (! is_string($this->session->get('checkout.token')) || ! hash_equals($this->session->get('checkout.token'), $data['checkout_token'])) {
            throw ValidationException::withMessages(['checkout_token' => 'Хуудсаа шинэчлээд дахин оролдоно уу.']);
        }
        $stored = $this->cart->items();
        if ($stored === [] || count($stored) > 50) {
            throw ValidationException::withMessages(['cart' => 'Таны сагс хоосон эсвэл хүчингүй байна.']);
        }
        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $stored) {
                    $products = Product::published()->whereIn('id', array_keys($stored))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                    $items = [];
                    $subtotal = 0;
                    foreach ($stored as $id => $quantity) {
                        $product = $products->get($id);
                        if (! $product || $product->price < 1 || ! is_int($quantity) || $quantity < 1 || $quantity > 99 || $quantity > $product->stock_quantity) {
                            throw ValidationException::withMessages(['cart' => 'Бүтээгдэхүүний нөөц эсвэл төлөв өөрчлөгдсөн. Сагсаа дахин шалгана уу.']);
                        }
                        $lineTotal = $product->price * $quantity;
                        $subtotal += $lineTotal;
                        $items[] = ['product_id' => $product->id, 'product_name' => $product->name, 'sku' => $product->sku,
                            'unit_price' => $product->price, 'quantity' => $quantity, 'subtotal' => $lineTotal];
                    }
                    $fee = $this->cart->deliveryFee();
                    $order = new Order;
                    $order->forceFill([
                        ...Arr::only($data, ['customer_name', 'phone', 'delivery_address', 'note']),
                        'order_number' => 'NV-'.now()->format('Ymd').'-'.Str::upper(Str::random(10)),
                        'subtotal' => $subtotal, 'delivery_fee' => $fee, 'total_amount' => $subtotal + $fee,
                        'payment_status' => PaymentStatus::Pending->value, 'order_status' => OrderStatus::Pending,
                        'checkout_token' => $data['checkout_token'],
                        'user_id' => Auth::guard('web')->id(),
                        'stock_state' => StockService::RESERVED,
                        'reservation_expires_at' => now()->addMinutes(max(5, (int) config('shop.reservation_minutes', 30))),
                        'guest_token_hash' => hash('sha256', $this->session->get('guest.order_token')),
                    ])->save();
                    $order->items()->createMany($items);
                    // Hold the units while the customer pays so two buyers cannot pay for the last one.
                    foreach ($items as $item) {
                        $products[$item['product_id']]->decrement('stock_quantity', $item['quantity']);
                    }

                    return $order;
                }, 3);
            } catch (UniqueConstraintViolationException $exception) {
                if ($existing = $this->existing($data['checkout_token'])) {
                    return $existing;
                }
                if ($attempt === 2) {
                    throw $exception;
                }
            }
        }
        throw new \LogicException('Unable to create order.');
    }
}
