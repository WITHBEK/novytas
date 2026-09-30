<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Brand;
use Tests\TestCase;

class AdminBrandStatusTest extends TestCase
{
    public function test_admin_toggles_brand_from_the_list(): void
    {
        $brand = Brand::create(['name' => 'Хуучин брэнд', 'sort_order' => 0, 'is_active' => false]);

        $this->actingAs(Admin::factory()->create(), 'admin')->get('/admin/brands')->assertOk()->assertSee('aria-checked="false"', false);
        $this->from('/admin/brands')->patch("/admin/brands/{$brand->id}/status", ['is_active' => 1])
            ->assertRedirect('/admin/brands')->assertSessionHas('success');
        $this->assertTrue($brand->fresh()->is_active);
        $this->patch("/admin/brands/{$brand->id}/status", ['is_active' => 0]);
        $this->assertFalse($brand->fresh()->is_active);
    }

    public function test_guest_and_courier_cannot_toggle(): void
    {
        $brand = Brand::create(['name' => 'Брэнд', 'sort_order' => 0, 'is_active' => true]);
        $this->patch("/admin/brands/{$brand->id}/status", ['is_active' => 0])->assertRedirect();
        $this->actingAs(Admin::factory()->courier()->create(), 'admin')->patch("/admin/brands/{$brand->id}/status", ['is_active' => 0]);
        $this->assertTrue($brand->fresh()->is_active);
    }
}
