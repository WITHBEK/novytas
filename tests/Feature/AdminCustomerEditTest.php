<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCustomerEditTest extends TestCase
{
    public function test_admin_edits_customer_details(): void
    {
        $customer = User::factory()->create(['name' => 'Бат', 'phone' => '+97699112233']);
        $token = $customer->remember_token;
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')->get("/admin/customers/{$customer->id}")->assertOk()->assertSee('Хэрэглэгч устгах');
        $this->put("/admin/customers/{$customer->id}", ['name' => 'Бат-Эрдэнэ', 'phone' => '8811 2233', 'email' => 'Bat@Example.com'])
            ->assertRedirect("/admin/customers/{$customer->id}")->assertSessionHas('success');
        $customer->refresh();
        $this->assertSame(['Бат-Эрдэнэ', '+97688112233', 'bat@example.com'], [$customer->name, $customer->phone, $customer->email]);
        $this->assertNotSame($token, $customer->remember_token);
        // The sign-in code itself is untouched.
        $this->assertTrue(Hash::check('482915', $customer->password));
    }

    public function test_edit_rejects_duplicates_and_missing_phone(): void
    {
        User::factory()->create(['phone' => '+97699000000', 'email' => 'taken@example.com']);
        $customer = User::factory()->create(['phone' => '+97699112233']);
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->put("/admin/customers/{$customer->id}", ['phone' => '99000000'])->assertSessionHasErrors('phone');
        $this->put("/admin/customers/{$customer->id}", ['phone' => '99112233', 'email' => 'taken@example.com'])->assertSessionHasErrors('email');
        $this->put("/admin/customers/{$customer->id}", ['phone' => ''])->assertSessionHasErrors('phone');
        $this->put("/admin/customers/{$customer->id}", ['phone' => '123'])->assertSessionHasErrors('phone');
        $this->assertSame('+97699112233', $customer->fresh()->phone);
    }

    public function test_admin_deletes_customer_and_keeps_orders(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $customer->id]);

        $this->actingAs(Admin::factory()->create(), 'admin')->delete("/admin/customers/{$customer->id}")
            ->assertRedirect('/admin/customers')->assertSessionHas('success');
        $this->assertModelMissing($customer);
        $this->assertNull($order->fresh()->user_id);
    }

    public function test_courier_and_guest_cannot_edit_or_delete(): void
    {
        $customer = User::factory()->create(['name' => 'Бат']);
        $this->delete("/admin/customers/{$customer->id}")->assertRedirect();
        $this->actingAs(Admin::factory()->courier()->create(), 'admin')->put("/admin/customers/{$customer->id}", ['name' => 'X', 'phone' => '99112233']);
        $this->delete("/admin/customers/{$customer->id}");
        $this->assertSame('Бат', $customer->fresh()->name);
    }
}
