<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Product;
use Tests\TestCase;

class AdminProductStatusTest extends TestCase
{
    public function test_admin_toggles_product_from_the_list(): void
    {
        $product = Product::factory()->create(['is_active' => false, 'price' => 25000]);

        $this->actingAs(Admin::factory()->create(), 'admin')->get('/admin/products')->assertOk()->assertSee('aria-checked="false"', false);
        $this->from('/admin/products')->patch("/admin/products/{$product->id}/status", ['is_active' => 1])
            ->assertRedirect('/admin/products')->assertSessionHas('success');
        $this->assertTrue($product->fresh()->is_active);
        $this->patch("/admin/products/{$product->id}/status", ['is_active' => 0]);
        $this->assertFalse($product->fresh()->is_active);
    }

    public function test_activating_unpriced_product_warns(): void
    {
        $product = Product::factory()->create(['is_active' => false, 'price' => 0]);
        $this->actingAs(Admin::factory()->create(), 'admin')->patch("/admin/products/{$product->id}/status", ['is_active' => 1])
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'Үнэ 0'));
    }

    public function test_courier_cannot_toggle(): void
    {
        $product = Product::factory()->create(['is_active' => true]);
        $this->actingAs(Admin::factory()->courier()->create(), 'admin')->patch("/admin/products/{$product->id}/status", ['is_active' => 0]);
        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_unpriced_product_cannot_be_ordered(): void
    {
        $product = Product::factory()->create(['is_active' => true, 'price' => 0, 'stock_quantity' => 10]);

        $this->get('/products/'.$product->slug)->assertOk()->assertSee('Үнэ лавлана уу');
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 1])->assertSessionHasErrors('quantity');
        $this->assertEmpty(session('cart.items', []));
    }
}
