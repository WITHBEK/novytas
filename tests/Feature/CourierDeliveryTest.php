<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Tests\TestCase;

class CourierDeliveryTest extends TestCase
{
    private function paidOrder(array $attributes = []): Order
    {
        $order = Order::factory()->create(['customer_name' => 'Нууц Нэр', 'phone' => '+97699112233', 'delivery_address' => 'СБД 8-р хороо, 12-р байр', 'total' => 777000, 'note' => 'Нууц тэмдэглэл']);
        $order->forceFill(['payment_status' => 'paid', 'order_status' => 'confirmed', ...$attributes])->save();
        OrderItem::factory()->create(['order_id' => $order->id, 'product_name' => 'Даралт хэмжигч', 'quantity' => 2]);

        return $order;
    }

    public function test_courier_signs_in_to_the_board_and_cannot_open_the_back_office(): void
    {
        $courier = Admin::factory()->courier()->create(['username' => 'bat', 'password' => 'courier-pass-1']);
        $this->post('/admin/login', ['username' => 'bat', 'password' => 'courier-pass-1'])->assertRedirect('/admin/deliveries');
        foreach (['/admin', '/admin/orders', '/admin/customers', '/admin/products', '/admin/couriers'] as $url) {
            $this->get($url)->assertRedirect('/admin/deliveries');
        }
        $this->get('/admin/deliveries')->assertOk()->assertSee('Миний хүргэлтүүд')->assertDontSee('Хяналтын самбар')->assertDontSee('Бүтээгдэхүүн хайх');
        $this->assertTrue($courier->isCourier());
    }

    public function test_board_shows_only_items_address_and_phone_after_claiming(): void
    {
        $order = $this->paidOrder();
        $this->actingAs(Admin::factory()->courier()->create(), 'admin');

        $pool = $this->get('/admin/deliveries')->assertOk()->assertSee($order->order_number)->assertSee('СБД 8-р хороо')->assertSee('Даралт хэмжигч');
        foreach (['Нууц Нэр', '99112233', '777,000', 'Нууц тэмдэглэл'] as $private) {
            $pool->assertDontSee($private);
        }
        $this->post('/admin/deliveries/'.$order->id.'/claim')->assertRedirect('/admin/deliveries');
        $mine = $this->get('/admin/deliveries')->assertSee('tel:+97699112233', false)->assertSee('Хүргэлтэд гарлаа');
        foreach (['Нууц Нэр', '777,000', 'Нууц тэмдэглэл'] as $private) {
            $mine->assertDontSee($private);
        }
    }

    public function test_only_one_courier_gets_an_order(): void
    {
        $order = $this->paidOrder();
        [$first, $second] = Admin::factory()->courier()->count(2)->create();
        $this->actingAs($first, 'admin')->post('/admin/deliveries/'.$order->id.'/claim');
        $this->actingAs($second, 'admin')->post('/admin/deliveries/'.$order->id.'/claim')->assertSessionHasErrors('delivery');
        $this->assertSame($first->id, $order->fresh()->courier_id);
        // The second courier cannot move or release it either.
        $this->post('/admin/deliveries/'.$order->id.'/ship')->assertSessionHasErrors('delivery');
        $this->post('/admin/deliveries/'.$order->id.'/release')->assertSessionHasErrors('delivery');
        $this->assertSame('confirmed', $order->fresh()->order_status->value);
    }

    public function test_unpaid_or_flagged_orders_never_reach_the_pool(): void
    {
        $unpaid = $this->paidOrder(['payment_status' => 'pending']);
        $flagged = $this->paidOrder(['attention_reason' => 'stock_shortage']);
        $this->actingAs(Admin::factory()->courier()->create(), 'admin');
        $this->get('/admin/deliveries')->assertDontSee($unpaid->order_number)->assertDontSee($flagged->order_number);
        $this->post('/admin/deliveries/'.$unpaid->id.'/claim')->assertSessionHasErrors('delivery');
    }

    public function test_ship_then_deliver_updates_the_customer_progress(): void
    {
        $customer = User::factory()->create();
        $order = $this->paidOrder(['user_id' => $customer->id]);
        $courier = Admin::factory()->courier()->create();
        $this->actingAs($courier, 'admin');
        $this->post('/admin/deliveries/'.$order->id.'/claim');
        $this->post('/admin/deliveries/'.$order->id.'/deliver')->assertSessionHasErrors('delivery');
        $this->post('/admin/deliveries/'.$order->id.'/ship')->assertRedirect();
        $this->assertSame('shipped', $order->fresh()->order_status->value);
        $this->assertNotNull($order->fresh()->shipped_at);
        $this->post('/admin/deliveries/'.$order->id.'/release')->assertSessionHasErrors('delivery');
        $this->post('/admin/deliveries/'.$order->id.'/deliver')->assertRedirect();
        $this->assertSame('delivered', $order->fresh()->order_status->value);
        $this->assertNotNull($order->fresh()->delivered_at);
        $this->get('/admin/deliveries')->assertSee('Өнөөдөр хүргэсэн');

        $this->actingAs($customer, 'web')->get('/orders/'.$order->order_number.'/success')->assertSee('Хүргэлтийн явц: Хүргэгдсэн');
    }

    public function test_release_returns_the_order_to_the_pool(): void
    {
        $order = $this->paidOrder();
        $this->actingAs(Admin::factory()->courier()->create(), 'admin');
        $this->post('/admin/deliveries/'.$order->id.'/claim');
        $this->post('/admin/deliveries/'.$order->id.'/release')->assertRedirect();
        $this->assertNull($order->fresh()->courier_id);
        $this->actingAs(Admin::factory()->courier()->create(), 'admin')->post('/admin/deliveries/'.$order->id.'/claim')->assertSessionHasNoErrors();
    }

    public function test_admin_manages_couriers_and_blocking_frees_their_orders(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->get('/admin/couriers')->assertOk()->assertSee('Хүргэгч нэмэх');
        $this->post('/admin/couriers', ['name' => 'Бат', 'username' => 'Bat.Courier', 'password' => 'short'])->assertSessionHasErrors('password');
        $this->post('/admin/couriers', ['name' => 'Бат', 'username' => 'bat.courier', 'password' => 'courier-pass-1'])->assertRedirect('/admin/couriers');
        $courier = Admin::where('username', 'bat.courier')->sole();
        $this->assertTrue($courier->isCourier());

        $order = $this->paidOrder();
        $order->forceFill(['courier_id' => $courier->id, 'claimed_at' => now()])->save();
        $this->patch('/admin/couriers/'.$courier->id.'/status', ['is_active' => 0])->assertRedirect('/admin/couriers');
        $this->assertFalse($courier->fresh()->is_active);
        $this->assertNull($order->fresh()->courier_id);
        $this->get('/admin/orders/'.$order->id)->assertOk()->assertSee('Хүргэгч: Аваагүй');

        auth('admin')->logout();
        $this->post('/admin/login', ['username' => 'bat.courier', 'password' => 'courier-pass-1'])->assertSessionHasErrors('username');
    }
}
