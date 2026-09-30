<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Tests\TestCase;

class StorefrontListingTest extends TestCase
{
    public function test_active_categories_show_but_empty_brands_do_not(): void
    {
        $full = Category::create(['name_mn' => 'Дүүрэн ангилал', 'slug' => 'full', 'sort_order' => 0, 'is_active' => true]);
        Category::create(['name_mn' => 'Хоосон ангилал', 'slug' => 'empty', 'sort_order' => 1, 'is_active' => true]);
        $brand = Brand::create(['name' => 'Зарагддаг брэнд', 'sort_order' => 0, 'is_active' => true]);
        $idle = Brand::create(['name' => 'Хоосон брэнд', 'sort_order' => 1, 'is_active' => true]);
        Product::factory()->create(['category_id' => $full->id, 'brand_id' => $brand->id, 'is_active' => true]);
        Product::factory()->create(['category_id' => $full->id, 'brand_id' => $idle->id, 'is_active' => false]);

        foreach (['/', '/products'] as $page) {
            $this->get($page)->assertOk()->assertSee('Дүүрэн ангилал')->assertSee('Хоосон ангилал')
                ->assertSee('Зарагддаг брэнд')->assertDontSee('Хоосон брэнд');
        }
    }
}
