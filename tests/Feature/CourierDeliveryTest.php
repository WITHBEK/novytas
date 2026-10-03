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

    public function test_courier_signs_in_at_delivery_and_never_reaches_the_admin(): void
    {
        $courier = Admin::factory()->courier()->create(['username' => 'bat', 'password' => 'courier-pass-1']);
        $this->get('/delivery')->assertRedirect('/delivery/login');
        $this->post('/admin/login', ['username' => 'bat', 'password' => 'courier-pass-1'])->assertSessionHasErrors('username');
        $this->assertGuest('admin');
        $this->post('/delivery/login', ['username' => 'bat', 'password' => 'courier-pass-1'])->assertRedirect('/delivery');
        $this->assertAuthenticatedAs($courier, 'courier');
        $this->get('/delivery')->assertOk()->assertSee('Миний хүргэлтүүд')->assertDontSee('Хяналтын самбар');
        $this->get('/admin')->assertRedirect('/admin/login');
        // An admin cannot sign in to the courier site either.
        $this->post('/delivery/logout')->assertRedirect('/delivery/login');
        Admin::factory()->create(['username' => 'boss', 'password' => 'admin-pass-12']);
        $this->post('/delivery/login', ['username' => 'boss', 'password' => 'admin-pass-12'])->assertSessionHasErrors('username');
    }

    public function test_board_shows_only_items_address_and_phone_after_claiming(): void
    {
        $order = $this->paidOrder();
        $this->actingAs(Admin::factory()->courier()->create(), 'courier');

        $pool = $this->get('/delivery')->assertOk()->assertSee($order->order_number)->assertSee('СБД 8-р хороо')->assertSee('Даралт хэмжигч');
        foreach (['Нууц Нэр', '99112233', '777,000', 'Нууц тэмдэглэл'] as $private) {
            $pool->assertDontSee($private);
        }
        $this->post('/delivery/'.$order->id.'/claim')->assertRedirect('/delivery');
        $mine = $this->get('/delivery')->assertSee('tel:+97699112233', false)->assertSee('Хүргэлтэд гарлаа');
        foreach (['Нууц Нэр', '777,000', 'Нууц тэмдэглэл'] as $private) {
            $mine->assertDontSee($private);
        }
    }

    public function test_only_one_courier_gets_an_order(): void
    {
        $order = $this->paidOrder();
        [$first, $second] = Admin::factory()->courier()->count(2)->create();
        $this->actingAs($first, 'courier')->post('/delivery/'.$order->id.'/claim');
        $this->actingAs($second, 'courier')->post('/delivery/'.$order->id.'/claim')->assertSessionHasErrors('delivery');
        $this->assertSame($first->id, $order->fresh()->courier_id);
        // The second courier cannot move or release it either.
        $this->post('/delivery/'.$order->id.'/ship')->assertSessionHasErrors('delivery');
        $this->post('/delivery/'.$order->id.'/release')->assertSessionHasErrors('delivery');
        $this->assertSame('confirmed', $order->fresh()->order_status->value);
    }

    public function test_unpaid_or_flagged_orders_never_reach_the_pool(): void
    {
        $unpaid = $this->paidOrder(['payment_status' => 'pending']);
        $flagged = $this->paidOrder(['attention_reason' => 'stock_shortage']);
        $this->actingAs(Admin::factory()->courier()->create(), 'courier');
        $this->get('/delivery')->assertDontSee($unpaid->order_number)->assertDontSee($flagged->order_number);
        $this->post('/delivery/'.$unpaid->id.'/claim')->assertSessionHasErrors('delivery');
    }

    public function test_ship_then_deliver_updates_the_customer_progress(): void
    {
        $customer = User::factory()->create();
        $order = $this->paidOrder(['user_id' => $customer->id]);
        $courier = Admin::factory()->courier()->create();
        $this->actingAs($courier, 'courier');
        $this->post('/delivery/'.$order->id.'/claim');
        $this->post('/delivery/'.$order->id.'/deliver')->assertSessionHasErrors('delivery');
        $this->post('/delivery/'.$order->id.'/ship')->assertRedirect();
        $this->assertSame('shipped', $order->fresh()->order_status->value);
        $this->assertNotNull($order->fresh()->shipped_at);
        $this->post('/delivery/'.$order->id.'/release')->assertSessionHasErrors('delivery');
        $this->post('/delivery/'.$order->id.'/deliver')->assertRedirect();
        $this->assertSame('delivered', $order->fresh()->order_status->value);
        $this->assertNotNull($order->fresh()->delivered_at);
        $this->get('/delivery')->assertSee('Өнөөдөр хүргэсэн');

        $this->actingAs($customer, 'web')->get('/orders/'.$order->order_number.'/success')->assertSee('Хүргэлтийн явц: Хүргэгдсэн');
    }

    public function test_release_returns_the_order_to_the_pool(): void
    {
        $order = $this->paidOrder();
        $this->actingAs(Admin::factory()->courier()->create(), 'courier');
        $this->post('/delivery/'.$order->id.'/claim');
        $this->post('/delivery/'.$order->id.'/release')->assertRedirect();
        $this->assertNull($order->fresh()->courier_id);
        $this->actingAs(Admin::factory()->courier()->create(), 'courier')->post('/delivery/'.$order->id.'/claim')->assertSessionHasNoErrors();
    }

    public function test_admin_watches_and_confirms_deliveries_but_cannot_deliver(): void
    {
        $order = $this->paidOrder();
        $courier = Admin::factory()->courier()->create(['name' => 'Бат хүргэгч']);
        $this->actingAs($courier, 'courier');
        foreach (['claim', 'ship', 'deliver'] as $step) {
            $this->post('/delivery/'.$order->id.'/'.$step)->assertSessionHasNoErrors();
        }

        $admin = Admin::factory()->create(['name' => 'Ерөнхий админ']);
        $this->actingAs($admin, 'admin');
        $this->get('/admin/deliveries')->assertOk()->assertSee($order->order_number)->assertSee('Бат хүргэгч')->assertSee('Баталгаажуулах');
        $this->post('/admin/deliveries/'.$order->id.'/claim')->assertNotFound();
        $this->post('/admin/deliveries/'.$order->id.'/confirm')->assertRedirect();
        $this->assertSame($admin->id, $order->fresh()->delivery_confirmed_by);
        $this->assertNotNull($order->fresh()->delivery_confirmed_at);
        $this->post('/admin/deliveries/'.$order->id.'/confirm')->assertSessionHasErrors('delivery');
        $this->get('/admin/deliveries?view=confirmed')->assertSee('✓ Ерөнхий админ');
        $this->get('/admin/deliveries?view=bogus')->assertSessionHasErrors('view');
    }

    public function test_admin_deletes_a_courier_and_their_waiting_orders_return_to_the_pool(): void
    {
        $courier = Admin::factory()->courier()->create(['name' => 'Бат']);
        $taken = $this->paidOrder();
        $taken->forceFill(['courier_id' => $courier->id, 'claimed_at' => now()])->save();
        $delivered = $this->paidOrder();
        $delivered->forceFill(['courier_id' => $courier->id, 'order_status' => 'delivered', 'delivered_at' => now()])->save();

        $this->actingAs(Admin::factory()->create(), 'admin')->get('/admin/couriers')->assertOk()->assertSee('хүргэгчийг бүрмөсөн устгах уу');
        $this->delete('/admin/couriers/'.$courier->id)->assertRedirect('/admin/couriers')->assertSessionHas('success');
        $this->assertModelMissing($courier);
        $this->assertNull($taken->fresh()->courier_id);
        $this->assertNull($taken->fresh()->claimed_at);
        $this->assertSame('delivered', $delivered->fresh()->order_status->value);
    }

    public function test_courier_with_an_order_on_the_road_is_not_deleted(): void
    {
        $courier = Admin::factory()->courier()->create();
        $order = $this->paidOrder();
        $order->forceFill(['courier_id' => $courier->id, 'order_status' => 'shipped', 'shipped_at' => now()])->save();

        $this->actingAs(Admin::factory()->create(), 'admin')->delete('/admin/couriers/'.$courier->id)->assertSessionHasErrors('courier');
        $this->assertModelExists($courier);
        $this->assertSame($courier->id, $order->fresh()->courier_id);
    }

    public function test_only_couriers_can_be_deleted_from_the_courier_list(): void
    {
        $admin = Admin::factory()->create();
        $this->actingAs(Admin::factory()->create(), 'admin')->delete('/admin/couriers/'.$admin->id)->assertNotFound();
        $this->assertModelExists($admin);
    }

    public function test_dashboard_mentions_orders_on_the_road_only_when_there_are_some(): void
    {
        $courier = Admin::factory()->courier()->create();
        $this->actingAs($courier, 'courier')->get('/delivery')->assertOk()->assertDontSee('0 нь замдаа');
        $order = $this->paidOrder();
        $order->forceFill(['courier_id' => $courier->id, 'claimed_at' => now()])->save();
        $this->get('/delivery')->assertDontSee('нь замдаа');
        $order->forceFill(['order_status' => 'shipped', 'shipped_at' => now()])->save();
        $this->get('/delivery')->assertSee('1 нь замдаа');
    }

    public function test_courier_dashboard_shows_today_and_month_totals(): void
    {
        $courier = Admin::factory()->courier()->create(['name' => 'Бат']);
        $order = $this->paidOrder();
        $order->forceFill(['courier_id' => $courier->id, 'order_status' => 'delivered', 'delivered_at' => now()])->save();
        $this->actingAs($courier, 'courier')->get('/delivery')->assertOk()
            ->assertSee('Бат')->assertSee('Өнөөдөр хүргэсэн')->assertSee('Энэ сард')->assertSee($order->order_number);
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

        $this->post('/delivery/login', ['username' => 'bat.courier', 'password' => 'courier-pass-1'])->assertSessionHasErrors('username');
    }
}
