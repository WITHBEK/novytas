<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\HappyNozSeeder;
use Tests\TestCase;

class HappyNozSeederTest extends TestCase
{
    private const CORE = ['HN-ORIGINAL', 'HN-ANTIBAC', 'HN-ANTIVIRUS', 'HN-DETOX', 'HN-ANTICOUGH'];

    public function test_seeds_the_brochure_range_hidden_and_is_safe_to_run_again(): void
    {
        $this->seed(HappyNozSeeder::class);
        $product = Product::where('sku', 'HN-ANTICOUGH')->sole();
        $product->forceFill(['price' => 25000, 'stock_quantity' => 40, 'is_active' => true])->save();

        $this->seed(HappyNozSeeder::class);
        // Five core series plus Advanced (2), Focus, Bath Bombs, Pop Wipes, Bug Guard and Puppy Noz.
        $this->assertSame(12, Product::where('sku', 'like', 'HN-%')->orWhereIn('sku', ['BG-PATCH', 'PN-PATCH'])->count());
        $this->assertSame(1, Product::where('is_active', true)->count());
        // Staff edits to price, stock and visibility survive a re-run.
        $this->assertSame([25000, 40, true], [$product->fresh()->price, $product->fresh()->stock_quantity, $product->fresh()->is_active]);
        $this->assertSame(11, $product->specifications()->count());
        $this->assertSame(2, $product->images()->count());
        $this->get('/products/'.$product->slug)->assertOk()
            ->assertSee('Цагаан гааны тос (Ginger Oil)')->assertSee('1 хайрцагт 6 ширхэг')
            ->assertSee('Хэрэглэх заавар')->assertSee('G6PD')->assertSee('One Venture Company Limited');
        $this->get('/products/'.Product::where('sku', 'HN-ORIGINAL')->value('slug'))->assertNotFound();
        $this->assertSame('images/happynoz/logo.webp', Brand::where('name', 'Happy Noz')->value('logo_path'));
        $this->assertSame('images/happynoz/category.webp', Category::where('slug', 'happynoz')->value('image_path'));
    }

    public function test_series_colors_match_the_packaging(): void
    {
        $this->seed(HappyNozSeeder::class);
        $this->assertStringContainsString('(цэнхэр)', Product::where('sku', 'HN-ANTIBAC')->value('name_mn'));
        $this->assertStringContainsString('(ногоон)', Product::where('sku', 'HN-ANTIVIRUS')->value('name_mn'));
        $this->assertStringContainsString('Хадаасан цэцгийн тос', Product::where('sku', 'HN-DETOX')->sole()->description_mn);
    }

    public function test_staff_photos_stay_primary_on_re_run(): void
    {
        $this->seed(HappyNozSeeder::class);
        $product = Product::where('sku', 'HN-DETOX')->sole();
        $product->images()->delete();
        $product->images()->create(['path' => 'products/own.webp', 'is_primary' => true, 'sort_order' => 0]);

        $this->seed(HappyNozSeeder::class);
        $this->assertSame('products/own.webp', $product->images()->where('is_primary', true)->sole()->path);
        $this->assertSame(3, $product->images()->count());
    }

    public function test_catalog_search_matches_brand_and_ingredients(): void
    {
        $this->seed(HappyNozSeeder::class);
        Product::whereIn('sku', self::CORE)->update(['is_active' => true, 'price' => 25000, 'stock_quantity' => 5]);
        // SQLite compares Cyrillic case-sensitively; MySQL (production) also matches "цагаан гаа".
        $this->get('/products?q='.urlencode('Цагаан гаа'))->assertOk()->assertSee('Anti-Cough')->assertDontSee('Anti-Bac');
        $this->get('/products?q='.urlencode('happy noz'))->assertOk()->assertSee('Detox PM2.5')->assertSee('Original');
        $this->get('/products?category=happynoz&max_price=24000')->assertOk()->assertDontSee('Anti-Cough');
        $this->get('/products/'.Product::where('sku', 'HN-DETOX')->value('slug'))->assertOk()
            ->assertSee('images/happynoz/detox.webp', false)->assertSee('images/happynoz/layers.webp', false);
    }
}
