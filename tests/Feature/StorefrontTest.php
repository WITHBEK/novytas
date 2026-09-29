<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Database\Seeders\CatalogDemoSeeder;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    public function test_home_displays_only_active_top_level_categories_featured_products_and_brands(): void
    {
        $active = Category::factory()->create(['name_mn' => 'Visible category']);
        $hidden = Category::factory()->create(['is_active' => false, 'name_mn' => 'Hidden category']);
        Category::factory()->create(['parent_id' => $active->id, 'name_mn' => 'Child category']);
        $brand = Brand::factory()->create(['name' => 'Visible brand']);
        Brand::factory()->create(['name' => 'Hidden brand', 'is_active' => false]);
        $featured = Product::factory()->featured()->create(['category_id' => $active->id, 'brand_id' => $brand->id]);
        $inactive = Product::factory()->featured()->inactive()->create();
        $ordinary = Product::factory()->create();
        $hiddenCategoryProduct = Product::factory()->featured()->create(['category_id' => $hidden->id]);

        $this->get('/')->assertOk()->assertSee('Visible category')->assertSee($featured->name)
            ->assertSee('Visible brand')->assertDontSee('Hidden category')->assertDontSee('Child category')
            ->assertDontSee('Hidden brand')->assertDontSee($inactive->name)->assertDontSee($ordinary->name)
            ->assertDontSee($hiddenCategoryProduct->name)->assertDontSee('/auth/login')->assertDontSee('/auth/request-otp');
    }

    public function test_catalog_paginates_and_excludes_inactive_products(): void
    {
        Product::factory()->count(15)->create();
        $hidden = Product::factory()->inactive()->create();

        $this->get('/products')->assertOk()->assertViewHas('products', fn ($products) => $products->count() === 12 && $products->total() === 15)
            ->assertDontSee($hidden->name);
        $this->get('/products?page=2')->assertOk()->assertViewHas('products', fn ($products) => $products->count() === 3);
    }

    public static function searchFields(): array
    {
        return [['name_mn'], ['name_en'], ['sku'], ['model']];
    }

    #[DataProvider('searchFields')]
    public function test_search_finds_each_supported_field(string $field): void
    {
        $target = Product::factory()->create([$field => 'UniqueMonitor']);
        $other = Product::factory()->create();
        $this->get('/products?q=UniqueMonitor')->assertOk()->assertSee($target->name)
            ->assertDontSee($other->name)->assertViewHas('products', fn ($products) => $products->total() === 1);
    }

    public function test_search_wildcards_are_literal_and_html_is_escaped(): void
    {
        Product::factory()->create(['name_mn' => 'Normal product']);
        $this->get('/products?q=%25')->assertOk()->assertViewHas('products', fn ($products) => $products->total() === 0);
        $this->get('/products?q='.urlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->getJson('/products?q[]=bad')->assertUnprocessable();
        $this->getJson('/products?q='.str_repeat('a', 101))->assertUnprocessable();
    }

    public function test_combined_category_brand_availability_price_and_sort_filters(): void
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $cheap = Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'price' => 100]);
        $expensive = Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'price' => 200]);
        Product::factory()->outOfStock()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'price' => 150]);
        Product::factory()->create(['price' => 150]);
        $query = http_build_query(['category' => $category->slug, 'brand' => $brand->slug, 'availability' => 'in_stock', 'min_price' => 90, 'max_price' => 250, 'sort' => 'price_desc']);

        $this->get('/products?'.$query)->assertOk()->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$expensive->id, $cheap->id]);
        $this->get('/products?sort=price_asc')->assertOk()->assertViewHas('products', fn ($products) => $products->first()->id === $cheap->id);
        $this->get('/products?availability=out_of_stock')->assertOk()->assertViewHas('products', fn ($products) => $products->total() === 1);
        $this->getJson('/products?sort=price;DROP')->assertUnprocessable();
    }

    public function test_pagination_preserves_query_filters(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(14)->create(['category_id' => $category->id, 'name_en' => 'monitor']);
        $this->get('/products?category='.$category->slug.'&q=monitor&sort=name')
            ->assertOk()->assertSee('category='.$category->slug, false)->assertSee('page=2', false)
            ->assertViewHas('products', fn ($products) => str_contains($products->nextPageUrl(), 'q=monitor'));
    }

    public function test_product_detail_uses_slug_mongolian_content_safe_html_and_related_products(): void
    {
        $product = Product::factory()->create(['description_mn' => '<script>unsafe()</script>']);
        $product->specifications()->create(['label_mn' => 'Жин', 'value_mn' => '2 кг']);
        $related = Product::factory()->create(['category_id' => $product->category_id]);
        Product::factory()->inactive()->create(['category_id' => $product->category_id]);

        $this->get('/products/'.$product->slug)->assertOk()->assertSee($product->name)->assertSee('2 кг')
            ->assertDontSee('<script>unsafe()</script>', false)->assertSee('&lt;script&gt;', false)
            ->assertViewHas('related', fn ($items) => $items->pluck('id')->all() === [$related->id]);
        $this->get('/products/'.$product->id)->assertNotFound();
    }

    public function test_inactive_product_category_and_brand_are_not_public(): void
    {
        $product = Product::factory()->inactive()->create();
        $this->get('/products/'.$product->slug)->assertNotFound();
        $product->update(['is_active' => true]);
        $product->category->update(['is_active' => false]);
        $this->get('/products/'.$product->slug)->assertNotFound();
        $product->category->update(['is_active' => true]);
        $product->brand->update(['is_active' => false]);
        $this->get('/products/'.$product->slug)->assertNotFound();
        $this->get('/products')->assertViewHas('products', fn ($products) => $products->total() === 0);
    }

    public function test_english_fallback_primary_image_priority_and_missing_image_placeholder(): void
    {
        $product = Product::factory()->create(['name_mn' => null, 'name_en' => 'English monitor', 'description_en' => 'English details']);
        $this->get('/products/'.$product->slug)->assertOk()->assertSee('English monitor')->assertSee('English details')->assertSee('product-placeholder.svg');
        ProductImage::factory()->create(['product_id' => $product->id, 'path' => 'images/pressure.svg', 'sort_order' => 1]);
        ProductImage::factory()->create(['product_id' => $product->id, 'path' => 'images/monitor.svg', 'sort_order' => 10, 'is_primary' => true]);
        $this->assertStringEndsWith('images/monitor.svg', $product->fresh()->image_url);
        $product->images()->update(['is_primary' => false]);
        $this->assertStringEndsWith('images/pressure.svg', $product->fresh()->image_url);
    }

    public function test_guest_cart_add_update_remove_uses_database_price_not_submitted_price(): void
    {
        $product = Product::factory()->create(['price' => 125000]);
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2, 'price' => 1])->assertRedirect()->assertSessionHas('cart.items.'.$product->id, 2);
        $this->get('/cart')->assertOk()->assertSee($product->name)->assertViewHas('cart', fn ($cart) => $cart['subtotal'] === 250000 && $cart['count'] === 2);
        $this->patch('/cart/'.$product->id, ['quantity' => 3])->assertRedirect('/cart');
        $this->get('/cart')->assertViewHas('cart', fn ($cart) => $cart['total'] === 375000);
        $this->delete('/cart/'.$product->id)->assertRedirect('/cart');
        $this->get('/cart')->assertOk()->assertSee('Таны сагс хоосон байна');
        $this->assertGuest();
    }

    public function test_cart_revalidates_stock_price_and_product_visibility(): void
    {
        $product = Product::factory()->create(['price' => 100, 'stock_quantity' => 5]);
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 4])->assertRedirect();
        $product->update(['price' => 200, 'stock_quantity' => 2]);
        $this->get('/cart')->assertViewHas('cart', fn ($cart) => $cart['count'] === 2 && $cart['subtotal'] === 400 && $cart['adjusted']);
        $product->update(['is_active' => false]);
        $this->get('/cart')->assertSee('Таны сагс хоосон байна')->assertSessionMissing('cart.items.'.$product->id);
    }

    public function test_cart_rejects_out_of_stock_inactive_and_excess_quantities(): void
    {
        $out = Product::factory()->outOfStock()->create();
        $inactive = Product::factory()->inactive()->create();
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $this->postJson('/cart', ['product_id' => $out->id, 'quantity' => 1])->assertUnprocessable();
        $this->postJson('/cart', ['product_id' => $inactive->id, 'quantity' => 1])->assertNotFound();
        $this->postJson('/cart', ['product_id' => $product->id, 'quantity' => 4])->assertUnprocessable();
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2])->assertRedirect();
        $this->postJson('/cart', ['product_id' => $product->id, 'quantity' => 2])->assertUnprocessable();
        $this->patchJson('/cart/'.$product->id, ['quantity' => 0])->assertUnprocessable();
        $this->patchJson('/cart/'.$product->id, ['quantity' => 1.5])->assertUnprocessable();
    }

    public function test_cart_preserves_csrf_protection(): void
    {
        $this->app->instance('env', 'local');
        $this->post('/cart', ['product_id' => 1, 'quantity' => 1])->assertStatus(419);
    }

    public function test_update_cannot_add_items_that_are_not_in_the_guest_cart(): void
    {
        $product = Product::factory()->create();
        $this->patchJson('/cart/'.$product->id, ['quantity' => 1])
            ->assertNotFound()->assertSessionMissing('cart.items.'.$product->id);
    }

    public function test_static_pages_remain_guest_accessible_and_empty_checkout_redirects(): void
    {
        foreach (['/about', '/news', '/contact', '/cart'] as $url) {
            $this->get($url)->assertOk();
        }
        // Placing an order needs an account; an empty cart sends a signed-in customer back to the cart.
        $this->get('/checkout')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/checkout')->assertRedirect('/cart');
        $this->post('/auth/request-otp')->assertNotFound();
    }

    public function test_company_profile_is_shown_on_about_contact_and_footer(): void
    {
        $this->get('/about')->assertOk()->assertSee('Новитас ХХК')->assertDontSee('6449808')->assertDontSee('Регистрийн дугаар')
            ->assertSee('Хүүхдийн эрхийн тухай конвенц')->assertSee('"@type":"Organization"', false);
        $this->get('/contact')->assertOk()->assertSee('+976 99034752')->assertSee('tel:+97672225222', false)
            ->assertSee('Novytas8383@gmail.com')->assertSee('Ц. Номин-Эрдэнэ')
            ->assertSee('https://mail.google.com/mail/?extsrc=mailto&amp;url=mailto%3ANovytas8383%40gmail.com', false)
            ->assertDontSee('mailto:', false);
        $this->get('/')->assertOk()->assertSee('+976 99034752');
    }

    public function test_contact_map_uses_embed_api_only_when_a_key_is_configured(): void
    {
        config(['storefront.map.key' => null]);
        $this->get('/contact')->assertOk()->assertDontSee('maps/embed', false)
            ->assertSee('https://www.google.com/maps/search/?api=1', false);

        config(['storefront.map.key' => 'test-key<"', 'storefront.map.query' => '47.9189,106.9176']);
        $this->get('/contact')->assertOk()
            ->assertSee('https://www.google.com/maps/embed/v1/place?key=test-key%3C%22&amp;q=47.9189%2C106.9176', false)
            ->assertSee('referrerpolicy="no-referrer-when-downgrade"', false);
    }

    public function test_catalog_eager_loads_relations_without_query_growth_per_card(): void
    {
        Product::factory()->count(12)->create();
        DB::enableQueryLog();
        $this->get('/products')->assertOk();
        $queries = collect(DB::getQueryLog())->filter(fn ($query) => str_starts_with(strtolower($query['query']), 'select'));
        $this->assertLessThanOrEqual(10, $queries->count());
        DB::disableQueryLog();
    }

    public function test_demo_seed_is_idempotent_and_cannot_run_in_production(): void
    {
        $this->seed(CatalogDemoSeeder::class);
        $this->seed(CatalogDemoSeeder::class);
        $this->assertDatabaseCount('products', 12);
        $this->assertDatabaseCount('categories', 4);
        $this->assertDatabaseCount('brands', 3);
        $this->app->instance('env', 'production');
        $this->expectException(\RuntimeException::class);
        (new CatalogDemoSeeder)->run();
    }
}
