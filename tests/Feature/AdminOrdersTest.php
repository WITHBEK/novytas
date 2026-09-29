<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\OrderStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminOrdersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Admin::factory()->create(), 'admin');
    }

    public function test_orders_show_guest_snapshots_and_hide_payment_secrets(): void
    {
        $order = Order::factory()->create(['customer_name' => 'Гост хэрэглэгч']);
        $item = OrderItem::factory()->create(['order_id' => $order->id, 'product_name' => 'Түүхэн бүтээгдэхүүн']);
        Payment::factory()->create(['order_id' => $order->id, 'provider_response' => ['token' => 'TOP-SECRET-TOKEN', 'password' => 'PRIVATE-PASSWORD']]);
        $this->get('/admin/orders')->assertOk()->assertSee('Гост хэрэглэгч');
        $this->get('/admin/orders/'.$order->id)->assertOk()->assertSee($item->product_name)->assertSee($order->delivery_address)->assertDontSee('TOP-SECRET-TOKEN')->assertDontSee('PRIVATE-PASSWORD');
        $this->get('/admin/payments')->assertOk()->assertSee($order->order_number)->assertDontSee('TOP-SECRET-TOKEN');
    }

    public function test_cancelling_returns_held_stock_once(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $order = Order::factory()->create();
        $order->forceFill(['stock_state' => 'reserved'])->save();
        OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 2]);
        $this->patch('/admin/orders/'.$order->id.'/status', ['order_status' => 'cancelled', 'expected_status' => 'pending'])->assertSessionHasNoErrors();
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame('released', $order->fresh()->stock_state);
    }

    public function test_paid_orders_needing_attention_are_surfaced(): void
    {
        $order = Order::factory()->create();
        $order->forceFill(['payment_status' => 'paid', 'attention_reason' => 'stock_shortage'])->save();
        Order::factory()->create(['customer_name' => 'Энгийн захиалга']);
        $this->get('/admin')->assertOk()->assertSee('1 захиалга анхаарал шаардаж байна.');
        $this->get('/admin/orders?attention=1')->assertOk()->assertSee($order->order_number)->assertDontSee('Энгийн захиалга');
        $this->get('/admin/orders/'.$order->id)->assertOk()->assertSee('Нөөц нэмэх эсвэл мөнгийг буцаах');
    }

    public function test_allowed_transitions_and_stale_updates(): void
    {
        $order = Order::factory()->create();
        $this->patch('/admin/orders/'.$order->id.'/status', ['order_status' => 'confirmed', 'expected_status' => 'pending'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->order_status);
        $this->patchJson('/admin/orders/'.$order->id.'/status', ['order_status' => 'cancelled', 'expected_status' => 'pending'])->assertUnprocessable();
        foreach ([['confirmed', 'processing'], ['processing', 'shipped'], ['shipped', 'delivered']] as [$before,$after]) {
            $this->patch('/admin/orders/'.$order->id.'/status', ['order_status' => $after, 'expected_status' => $before])->assertSessionHasNoErrors();
        }
        $this->patchJson('/admin/orders/'.$order->id.'/status', ['order_status' => 'pending', 'expected_status' => 'delivered'])->assertUnprocessable();
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->order_status);
    }

    public function test_admin_cannot_mark_paid_or_delete_history(): void
    {
        $order = Order::factory()->create();
        $payment = Payment::factory()->create(['order_id' => $order->id]);
        $this->patchJson('/admin/orders/'.$order->id.'/status', ['order_status' => 'confirmed', 'expected_status' => 'pending', 'payment_status' => 'paid', 'paid_at' => now()->toDateTimeString()])->assertUnprocessable();
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->paid_at);
        $this->delete('/admin/orders/'.$order->id)->assertStatus(405);
        $this->patch('/admin/payments/'.$payment->id, ['status' => 'paid'])->assertNotFound();
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_dashboard_counts_only_verified_payments_and_has_bounded_queries(): void
    {
        $paid = Order::factory()->create(['payment_status' => 'paid', 'paid_at' => now()]);
        Payment::factory()->paid()->count(2)->create(['order_id' => $paid->id, 'amount' => 65000]);
        Payment::factory()->create(['status' => 'paid', 'amount' => 900000, 'paid_at' => now(), 'verified_at' => null]);
        Order::factory()->count(8)->create();
        DB::enableQueryLog();
        $this->get('/admin')->assertOk()->assertViewHas('revenue', fn ($sum) => (int) $sum === 130000)->assertViewHas('paidOrders', 1);
        $this->assertLessThanOrEqual(12, count(DB::getQueryLog()));
        DB::disableQueryLog();
    }

    public function test_dashboard_revenue_periods_and_stock_alerts_use_actual_records(): void
    {
        $this->travelTo(Carbon::parse('2026-09-15 12:00:00'));
        Payment::factory()->paid()->create(['amount' => 1000, 'paid_at' => '2026-09-15 00:00:00']);
        Payment::factory()->paid()->create(['amount' => 2000, 'paid_at' => '2026-09-01 00:00:00']);
        Payment::factory()->paid()->create(['amount' => 3000, 'paid_at' => '2026-08-31 23:59:59']);
        Payment::factory()->paid()->create(['amount' => 4000, 'verified_at' => null]);
        $low = Product::factory()->create(['stock_quantity' => 5, 'is_active' => true]);
        Product::factory()->create(['stock_quantity' => 0, 'is_active' => true]);
        Product::factory()->create(['stock_quantity' => 6, 'is_active' => true]);
        Product::factory()->inactive()->create(['stock_quantity' => 0]);

        $this->get('/admin')->assertOk()
            ->assertViewHas('todayRevenue', 1000)
            ->assertViewHas('monthRevenue', 3000)
            ->assertViewHas('revenue', 6000)
            ->assertViewHas('lowStockCount', 2)
            ->assertViewHas('lowStock', fn ($products) => $products->count() === 2 && $products->contains($low));
    }

    public function test_order_and_payment_filters_preserve_state(): void
    {
        $order = Order::factory()->create(['customer_name' => 'Онцгой нэр', 'phone' => '99112233', 'order_status' => 'confirmed']);
        Order::factory()->count(3)->create();
        $this->get('/admin/orders?q=99112233&order_status=confirmed&payment_status=pending')->assertOk()->assertViewHas('orders', fn ($items) => $items->pluck('id')->all() === [$order->id]);
        Payment::factory()->paid()->count(22)->create(['provider' => 'test-pay', 'order_id' => $order->id]);
        Payment::factory()->create();
        $this->get('/admin/payments?provider=test-pay&status=paid&date_from='.today()->format('Y-m-d'))->assertOk()->assertViewHas('payments', fn ($items) => $items->total() === 22 && str_contains($items->nextPageUrl(), 'provider=test-pay'));
        $this->getJson('/admin/orders?date_from=2026-10-02&date_to=2026-10-01')->assertUnprocessable();
    }
}
