<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminCustomersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Admin::factory()->create(), 'admin');
    }

    public function test_list_shows_customers_with_totals_and_filters(): void
    {
        $phone = User::factory()->create(['name' => 'Утастай Хэрэглэгч']);
        $google = User::factory()->google()->create(['name' => 'Google Хэрэглэгч', 'email' => 'g@example.com']);
        $paid = Order::factory()->create(['total' => 150000]);
        $paid->forceFill(['user_id' => $phone->id, 'payment_status' => 'paid'])->save();
        Order::factory()->create(['total' => 99000])->forceFill(['user_id' => $phone->id])->save();

        $this->get('/admin/customers')->assertOk()->assertSee('Утастай Хэрэглэгч')->assertSee('Google Хэрэглэгч')->assertSee('150,000 ₮');
        $this->get('/admin/customers?method=google')->assertOk()->assertSee('g@example.com')->assertDontSee('Утастай Хэрэглэгч');
        $this->get('/admin/customers?q=Утастай')->assertOk()->assertDontSee('Google Хэрэглэгч');
        $this->get('/admin/customers/'.$phone->id)->assertOk()->assertSee($paid->order_number)->assertSee('Идэвхгүй болгох');
        $this->get('/admin/orders/'.$paid->id)->assertOk()->assertSee('Бүртгэлтэй хэрэглэгч');
        $this->get('/admin')->assertOk()->assertSee('Хэрэглэгчид');
    }

    public function test_blocking_signs_the_customer_out_and_stops_sign_in(): void
    {
        $user = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $token = $user->getRememberToken();

        $this->patch('/admin/customers/'.$user->id.'/status', ['is_active' => 0])->assertRedirect('/admin/customers/'.$user->id);
        $this->assertFalse($user->fresh()->is_active);
        $this->assertNotSame($token, $user->fresh()->getRememberToken());
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);

        // A session that slipped through is ended on the next request.
        $this->actingAs($user->fresh(), 'web')->get('/account')->assertRedirect('/login');
        $this->assertGuest('web');

        $this->actingAs(Admin::factory()->create(), 'admin')->patch('/admin/customers/'.$user->id.'/status', ['is_active' => 1]);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_admin_issues_a_one_time_temporary_password(): void
    {
        $user = User::factory()->create(['phone' => '+97699112233']);
        $old = $user->password;
        $response = $this->post('/admin/customers/'.$user->id.'/password')->assertRedirect('/admin/customers/'.$user->id);
        $temporary = $response->getSession()->get('temporary_password');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $temporary);
        $this->assertNotSame($old, $user->fresh()->password);
        $this->get('/admin/customers/'.$user->id)->assertSee($temporary);
        $this->get('/admin/customers/'.$user->id)->assertDontSee($temporary);

        auth('admin')->logout();
        $this->post('/login', ['phone' => '99112233', 'password' => $temporary])->assertRedirect('/account');
        $this->assertAuthenticatedAs($user->fresh(), 'web');
    }

    public function test_admin_cannot_change_customer_identity_and_guests_cannot_see_customers(): void
    {
        $user = User::factory()->create(['phone' => '+97699112233']);
        $this->patch('/admin/customers/'.$user->id.'/status', ['is_active' => 1, 'phone' => '+97611111111', 'google_id' => 'x']);
        $this->assertSame('+97699112233', $user->fresh()->phone);
        $this->assertNull($user->fresh()->google_id);
        $this->patchJson('/admin/customers/'.$user->id.'/status', [])->assertUnprocessable();

        auth('admin')->logout();
        $this->get('/admin/customers')->assertRedirect('/admin/login');
        $this->get('/admin/customers/'.$user->id)->assertRedirect('/admin/login');
    }
}
