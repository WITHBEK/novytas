<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use Tests\TestCase;

class AdminCategoryStatusTest extends TestCase
{
    public function test_admin_toggles_category_from_the_list(): void
    {
        $admin = Admin::factory()->create();
        $category = Category::create(['name_mn' => 'Хуучин ангилал', 'slug' => 'old', 'sort_order' => 0, 'is_active' => false]);

        $this->actingAs($admin, 'admin')->get('/admin/categories')->assertOk()->assertSee('aria-checked="false"', false);
        $this->from('/admin/categories')->patch("/admin/categories/{$category->id}/status", ['is_active' => 1])
            ->assertRedirect('/admin/categories')->assertSessionHas('success');
        $this->assertTrue($category->fresh()->is_active);
        $this->patch("/admin/categories/{$category->id}/status", ['is_active' => 0]);
        $this->assertFalse($category->fresh()->is_active);
        $this->patch("/admin/categories/{$category->id}/status", ['is_active' => 'x'])->assertSessionHasErrors('is_active');
    }

    public function test_courier_and_guest_cannot_toggle(): void
    {
        $category = Category::create(['name_mn' => 'Ангилал', 'slug' => 'c', 'sort_order' => 0, 'is_active' => true]);
        $this->patch("/admin/categories/{$category->id}/status", ['is_active' => 0])->assertRedirect();
        $this->actingAs(Admin::factory()->courier()->create(), 'admin')->patch("/admin/categories/{$category->id}/status", ['is_active' => 0]);
        $this->assertTrue($category->fresh()->is_active);
    }
}
