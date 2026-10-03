<?php

namespace Tests\Feature;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentUnavailableException;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Testing\TestResponse;
use Tests\Support\FakeQPayGateway;
use Tests\TestCase;

class GuestPaymentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Placing an order requires a signed-in customer.
        $this->actingAs(User::factory()->create());
    }

    /** QPay reports the payment as paid; it is then confirmed through the real /check route, as in production. */
    private function paid(string $url): TestResponse
    {
        app(FakeQPayGateway::class)->simulateSuccess(Order::where('order_number', basename($url))->sole());

        return $this->post($url.'/check');
    }

    private function pending(): array
    {
        $product = Product::factory()->create(['price' => 10000, 'stock_quantity' => 5]);
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2])->assertRedirect();
        $this->get('/checkout')->assertOk();
        $data = ['customer_name' => 'Guest test', 'phone' => '99112233', 'delivery_address' => 'Test address', 'checkout_token' => session('checkout.token')];
        $this->post('/checkout', $data)->assertRedirect();

        return [$product, Order::sole(), $data];
    }

    public function test_order_can_be_deleted_from_the_list_menu(): void
    {
        [$product, $order] = $this->pending();
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->get('/admin/orders')->assertOk()->assertSee('action="'.route('admin.orders.destroy', $order->id).'"', false);
        $this->from('/admin/orders?order_status=pending')->delete('/admin/orders/'.$order->id)
            ->assertRedirect('/admin/orders?order_status=pending')->assertSessionHas('success');
        $this->assertModelMissing($order);
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_admin_deletes_an_unpaid_order_and_its_units_go_back_on_sale(): void
    {
        [$product, $order] = $this->pending();
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->actingAs(Admin::factory()->create(), 'admin')->get('/admin/orders/'.$order->id)->assertOk()->assertSee('Захиалга устгах');
        $this->delete('/admin/orders/'.$order->id)->assertRedirect('/admin/orders')->assertSessionHas('success');
        $this->assertModelMissing($order);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_deleting_a_delivered_order_keeps_stock_as_is(): void
    {
        [$product, $order] = $this->pending();
        $this->paid('/payment/'.$order->order_number);
        $order->fresh()->forceFill(['order_status' => 'delivered', 'delivered_at' => now()])->save();
        $this->actingAs(Admin::factory()->create(), 'admin')->get('/admin/orders/'.$order->id)->assertSee('ТӨЛӨГДСӨН байна');
        $this->delete('/admin/orders/'.$order->id)->assertRedirect('/admin/orders');
        $this->assertModelMissing($order);
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_order_is_kept_when_its_open_invoice_cannot_be_cancelled(): void
    {
        [$product, $order] = $this->pending();
        $gateway = new class extends FakeQPayGateway
        {
            public function cancelInvoice(Payment $payment): void
            {
                throw new PaymentUnavailableException;
            }
        };
        $this->app->instance(PaymentGateway::class, $gateway);
        $this->actingAs(Admin::factory()->create(), 'admin')->delete('/admin/orders/'.$order->id)->assertSessionHasErrors('order');
        $this->assertModelExists($order);
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_courier_cannot_delete_orders(): void
    {
        [, $order] = $this->pending();
        $this->actingAs(Admin::factory()->courier()->create(), 'admin')->delete('/admin/orders/'.$order->id);
        $this->assertModelExists($order);
    }

    public function test_verified_success_confirms_order_decrements_once_and_clears_cart(): void
    {
        [$product, $order, $data] = $this->pending();
        $url = '/payment/'.$order->order_number;
        $this->get($url)->assertOk()->assertSee('FAKE-NV-')->assertDontSee('fake_receipt');
        $this->post($url.'/check')->assertRedirect($url);
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->paid($url)->assertRedirect('/orders/'.$order->order_number.'/success')->assertSessionMissing('cart.items');
        $paidAt = $order->fresh()->paid_at->toISOString();
        $this->assertSame('confirmed', $order->fresh()->order_status->value);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('paid', Payment::sole()->status);
        $this->assertNotNull(Payment::sole()->verified_at);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->travel(1)->hours();
        $this->paid($url)->assertRedirect();
        $this->post($url.'/check')->assertRedirect();
        $this->post('/checkout', $data)->assertRedirect('/orders/'.$order->order_number.'/success');
        $this->assertSame($paidAt, $order->fresh()->paid_at->toISOString());
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->get('/orders/'.$order->order_number.'/success')->assertOk()->assertSee('Guest test')->assertSee('+97699112233')->assertSee($product->name);
    }

    public function test_frontend_cannot_supply_paid_flags_or_payment_amount(): void
    {
        [$product, $order] = $this->pending();
        foreach (['paid' => true, 'payment_status' => 'paid', 'amount' => 1] as $key => $value) {
            $this->postJson('/payment/'.$order->order_number.'/check', [$key => $value])->assertUnprocessable()->assertJsonValidationErrors($key);
        }
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_mismatched_verified_amount_is_rejected_without_stock_changes(): void
    {
        [$product, $order] = $this->pending();
        app(FakeQPayGateway::class)->simulateSuccess($order);
        $payment = Payment::sole();
        $metadata = $payment->metadata;
        $metadata['fake_receipt']['amount'] = 1;
        $payment->forceFill(['metadata' => $metadata])->save();
        $this->postJson('/payment/'.$order->order_number.'/check')->assertUnprocessable()->assertJsonValidationErrors('payment');
        $this->assertSame('failed', Payment::sole()->status);
        $this->assertSame('failed', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->paid_at);
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_reserved_stock_survives_catalog_changes_until_payment(): void
    {
        [$product, $order] = $this->pending();
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $product->update(['stock_quantity' => 0]);
        $this->paid('/payment/'.$order->order_number)->assertRedirect('/orders/'.$order->order_number.'/success');
        $this->assertSame(0, $product->fresh()->stock_quantity);
        $this->assertSame('committed', $order->fresh()->stock_state);
        $this->assertSame('confirmed', $order->fresh()->order_status->value);
        $this->assertNull($order->fresh()->attention_reason);
    }

    public function test_paid_legacy_order_without_stock_is_recorded_as_paid_and_flagged(): void
    {
        [$product, $order] = $this->pending();
        $order->forceFill(['stock_state' => null])->save();
        $product->update(['stock_quantity' => 1]);
        $this->paid('/payment/'.$order->order_number)->assertRedirect('/orders/'.$order->order_number.'/success');
        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('paid', Payment::sole()->status);
        $this->assertSame('pending', $order->fresh()->order_status->value);
        $this->assertSame('stock_shortage', $order->fresh()->attention_reason);
        $this->assertDatabaseCount('order_items', 1);
    }

    public function test_failed_gateway_result_cannot_mark_paid_and_retry_preserves_history(): void
    {
        [$product, $order] = $this->pending();
        $payment = Payment::sole();
        $payment->forceFill(['metadata' => ['fake_receipt' => ['status' => 'failed']]])->save();
        $this->postJson('/payment/'.$order->order_number.'/check')->assertUnprocessable();
        $this->assertSame('failed', $order->fresh()->payment_status);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->post('/payment/'.$order->order_number.'/retry')->assertRedirect();
        $this->assertDatabaseCount('payments', 2);
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_guest_order_access_requires_owning_session(): void
    {
        [, $order] = $this->pending();
        $this->get('/orders/'.$order->order_number.'/success')->assertRedirect('/payment/'.$order->order_number);
        // Another customer, in a different browser, cannot open this order.
        $this->flushSession();
        $this->actingAs(User::factory()->create());
        $this->get('/payment/'.$order->order_number)->assertNotFound()->assertDontSee('Guest test');
        $this->get('/orders/'.$order->order_number.'/success')->assertNotFound();
        $this->post('/payment/'.$order->order_number.'/fake-success')->assertNotFound();
        $this->get('/payment/'.$order->id)->assertNotFound();
    }

    public function test_production_disables_fake_success_even_when_fake_driver_is_configured(): void
    {
        [$product, $order] = $this->pending();
        $this->app->instance('env', 'production');
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->post('/payment/'.$order->order_number.'/fake-success')->assertNotFound();
        $this->get('/payment/'.$order->order_number)->assertOk()->assertDontSee('fake-success');
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_payment_posts_require_csrf(): void
    {
        [, $order] = $this->pending();
        $this->app->instance('env', 'local');
        $this->post('/payment/'.$order->order_number.'/check')->assertStatus(419);
    }

    public function test_payment_does_not_clear_newer_cart_edits(): void
    {
        [$product, $order] = $this->pending();
        $this->patch('/cart/'.$product->id, ['quantity' => 1])->assertRedirect();
        $this->paid('/payment/'.$order->order_number)->assertRedirect();
        $this->assertSame(1, session('cart.items.'.$product->id));
    }

    public function test_one_unavailable_line_prevents_all_stock_decrements(): void
    {
        [$product, $order] = $this->pending();
        $order->forceFill(['stock_state' => null])->save();
        $other = Product::factory()->create(['stock_quantity' => 0]);
        $order->items()->create(['product_id' => $other->id, 'product_name' => $other->name,
            'unit_price' => 0, 'quantity' => 1, 'subtotal' => 0]);
        $this->paid('/payment/'.$order->order_number)->assertRedirect();
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertSame(0, $other->fresh()->stock_quantity);
        $this->assertSame('stock_shortage', $order->fresh()->attention_reason);
    }

    public function test_payment_on_cancelled_order_is_recorded_and_flagged_for_refund(): void
    {
        [$product, $order] = $this->pending();
        $order->update(['order_status' => 'cancelled']);
        $this->paid('/payment/'.$order->order_number)->assertRedirect();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('cancelled', $order->fresh()->order_status->value);
        $this->assertSame('paid_after_cancel', $order->fresh()->attention_reason);
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_unpaid_cancelled_order_cannot_be_paid(): void
    {
        [, $order] = $this->pending();
        $order->update(['order_status' => 'cancelled']);
        $this->postJson('/payment/'.$order->order_number.'/check')->assertUnprocessable();
        $this->assertSame('cancelled', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->paid_at);
        $this->postJson('/payment/'.$order->order_number.'/retry')->assertUnprocessable();
    }

    public function test_expired_reservation_cancels_order_and_returns_stock(): void
    {
        [$product, $order] = $this->pending();
        $this->travel(31)->minutes();
        $this->artisan('orders:expire-reservations')->assertSuccessful();
        $order->refresh();
        $this->assertSame('cancelled', $order->order_status->value);
        $this->assertSame('expired', $order->payment_status);
        $this->assertSame('released', $order->stock_state);
        $this->assertSame('expired', Payment::sole()->status);
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->artisan('orders:expire-reservations')->assertSuccessful();
        $this->assertSame(5, $product->fresh()->stock_quantity);
        // The same cart can start a fresh order instead of being stuck on the expired one.
        $this->get('/checkout')->assertOk();
        $this->assertNotSame($order->checkout_token, session('checkout.token'));
    }

    public function test_reservation_is_not_expired_when_payment_arrived(): void
    {
        [$product, $order] = $this->pending();
        app(FakeQPayGateway::class)->simulateSuccess($order);
        $this->travel(31)->minutes();
        $this->artisan('orders:expire-reservations')->assertSuccessful();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('committed', $order->fresh()->stock_state);
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_status_endpoint_reads_state_and_verifies_only_when_asked(): void
    {
        [, $order] = $this->pending();
        $url = '/payment/'.$order->order_number.'/status';
        $this->get('/payment/'.$order->order_number)->assertSee('data-payment-poll', false);
        $this->getJson($url)->assertOk()->assertExactJson(['paid' => false, 'status' => 'pending', 'redirect' => null]);
        // Paid at the provider: a plain poll does not call QPay; returning from the bank app does.
        app(FakeQPayGateway::class)->simulateSuccess($order);
        $this->getJson($url)->assertJson(['paid' => false]);
        $this->getJson($url.'?verify=1')->assertJson(['paid' => true, 'redirect' => url('/orders/'.$order->order_number.'/success')]);
        $this->get('/orders/'.$order->order_number.'/success')->assertOk()->assertSessionMissing('cart.items');
        $this->flushSession();
        $this->actingAs(User::factory()->create())->getJson($url)->assertNotFound();
    }

    public function test_status_verification_is_limited_per_order(): void
    {
        [, $order] = $this->pending();
        $url = '/payment/'.$order->order_number.'/status?verify=1';
        $this->getJson($url)->assertJson(['paid' => false]);
        app(FakeQPayGateway::class)->simulateSuccess($order);
        $this->getJson($url)->assertJson(['paid' => false]);
        $this->travel(11)->seconds();
        $this->getJson($url)->assertJson(['paid' => true]);
    }

    public function test_payment_check_is_rate_limited(): void
    {
        [, $order] = $this->pending();
        for ($i = 0; $i < 30; $i++) {
            $response = $this->postJson('/payment/'.$order->order_number.'/check');
            $response->assertRedirect();
        }
        $this->postJson('/payment/'.$order->order_number.'/check')->assertStatus(429);
    }
}
