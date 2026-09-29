<?php

namespace Tests\Feature;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentUnavailableException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\PhoneNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GuestCheckoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Placing an order requires a signed-in customer.
        $this->actingAs(User::factory()->create());
    }

    protected function checkoutData(Product $product, int $quantity = 2): array
    {
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => $quantity])->assertRedirect();
        $this->get('/checkout')->assertOk()->assertDontSee('name="email"', false)->assertDontSee('name="password"', false);

        return ['customer_name' => 'Тест захиалагч', 'phone' => '+976 99112233', 'delivery_address' => 'Улаанбаатар, тест хаяг',
            'note' => 'Тест', 'checkout_token' => session('checkout.token')];
    }

    public function test_guest_order_uses_database_totals_and_immutable_snapshots_before_invoice(): void
    {
        config(['shop.delivery_fee' => 5000]);
        $product = Product::factory()->create(['price' => 125000, 'stock_quantity' => 8]);
        $data = $this->checkoutData($product);
        $this->post('/checkout', [...$data, 'price' => 1, 'subtotal' => 1, 'total_amount' => 1])->assertRedirect();
        $order = Order::sole();
        $this->assertSame(250000, $order->subtotal);
        $this->assertSame(255000, $order->total_amount);
        $this->assertSame('+97699112233', $order->phone);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('pending', $order->order_status->value);
        $this->assertMatchesRegularExpression('/^NV-[0-9]{8}-[A-Z0-9]{10}$/', $order->order_number);
        $item = $order->items()->sole();
        $this->assertSame($product->name, $item->product_name);
        $this->assertSame($product->sku, $item->sku);
        $this->assertSame(125000, $item->unit_price);
        $this->assertSame(2, $item->quantity);
        $payment = Payment::sole();
        $this->assertSame('fake_qpay', $payment->provider);
        $this->assertSame(255000, $payment->amount);
        $this->assertStringStartsWith('FAKE-NV-', $payment->invoice_id);
        $this->assertSame('pending', $payment->status);
        // Checkout holds the units until payment or expiry.
        $this->assertSame(6, $product->fresh()->stock_quantity);
        $this->assertSame('reserved', $order->fresh()->stock_state);
        $this->assertTrue($order->fresh()->reservation_expires_at->isFuture());
        $this->assertSame(2, session('cart.items.'.$product->id));
        $product->update(['price' => 999]);
        $this->assertSame(125000, $item->fresh()->unit_price);
        $this->assertSame(auth()->id(), $order->user_id);
    }

    public function test_empty_cart_and_required_fields_are_rejected(): void
    {
        $this->get('/checkout')->assertRedirect('/cart');
        $this->postJson('/checkout', [])->assertUnprocessable()->assertJsonValidationErrors(['customer_name', 'phone', 'delivery_address', 'checkout_token']);
        $product = Product::factory()->create();
        $data = $this->checkoutData($product);
        $this->delete('/cart')->assertRedirect('/cart')->assertSessionMissing('cart.items');
        $this->postJson('/checkout', $data)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
    }

    public static function phones(): array
    {
        return [['99112233'], ['97699112233'], ['+97699112233'], ['+976 99112233'], ['99-11-22-33']];
    }

    #[DataProvider('phones')]
    public function test_phone_formats_normalize(string $phone): void
    {
        $this->assertSame('+97699112233', app(PhoneNormalizer::class)->normalize($phone));
    }

    public function test_malformed_phone_and_frontend_payment_status_are_rejected(): void
    {
        $data = $this->checkoutData(Product::factory()->create());
        foreach (['123', 'abc99112233', '+199112233', '991122334'] as $phone) {
            $this->postJson('/checkout', [...$data, 'phone' => $phone])->assertUnprocessable()->assertJsonValidationErrors('phone');
        }
        $this->postJson('/checkout', [...$data, 'payment_status' => 'paid'])->assertUnprocessable()->assertJsonValidationErrors('payment_status');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_stock_or_visibility_changed_after_form_cannot_create_order(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $data = $this->checkoutData($product);
        $product->update(['stock_quantity' => 1]);
        $this->postJson('/checkout', $data)->assertUnprocessable()->assertJsonValidationErrors('cart');
        $product->update(['stock_quantity' => 5, 'is_active' => false]);
        $this->postJson('/checkout', $data)->assertUnprocessable()->assertJsonValidationErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_double_submit_reuses_order_and_invoice(): void
    {
        $data = $this->checkoutData(Product::factory()->create());
        $this->post('/checkout', $data)->assertRedirect();
        $order = Order::sole();
        $this->post('/checkout', $data)->assertRedirect('/payment/'.$order->order_number);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->get('/checkout')->assertRedirect('/payment/'.$order->order_number);
    }

    public function test_gateway_failure_preserves_committed_order_and_retry_creates_invoice(): void
    {
        $data = $this->checkoutData(Product::factory()->create());
        $gateway = $this->mock(PaymentGateway::class);
        $gateway->shouldReceive('provider')->andReturn('fake_qpay');
        $gateway->shouldReceive('createInvoice')->once()->andReturnUsing(function (Order $order) {
            $this->assertTrue($order->exists);
            $this->assertSame(1, $order->items()->count());
            throw new PaymentUnavailableException(safeToRetryInvoice: true);
        });
        $this->post('/checkout', $data)->assertRedirect()->assertSessionHasErrors('payment');
        $order = Order::sole();
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('retryable', Payment::sole()->metadata['invoice_state']);
        $this->app->forgetInstance(PaymentGateway::class);
        $this->post('/payment/'.$order->order_number.'/retry')->assertRedirect();
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_checkout_has_csrf_and_rate_limits(): void
    {
        $this->app->instance('env', 'local');
        $this->post('/checkout')->assertStatus(419);
        $this->app->instance('env', 'testing');
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/checkout')->assertUnprocessable();
        }
        $this->postJson('/checkout')->assertStatus(429);
    }
}
