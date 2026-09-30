<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\HappyNozSeeder;
use Tests\TestCase;

class HappyNozSeederTest extends TestCase
{
    public function test_seeds_five_hidden_types_and_is_safe_to_run_again(): void
    {
        $this->seed(HappyNozSeeder::class);
        $product = Product::where('sku', 'HN-ANTICOUGH')->sole();
        $product->forceFill(['price' => 25000, 'stock_quantity' => 40, 'is_active' => true])->save();

        $this->seed(HappyNozSeeder::class);
        $this->assertSame(5, Product::where('sku', 'like', 'HN-%')->count());
        $this->assertSame(4, Product::where('sku', 'like', 'HN-%')->where('is_active', false)->count());
        // Staff edits to price, stock and visibility survive a re-run.
        $this->assertSame([25000, 40, true], [$product->fresh()->price, $product->fresh()->stock_quantity, $product->fresh()->is_active]);
        $this->assertSame(8, $product->specifications()->count());
        $this->get('/products/'.$product->slug)->assertOk()->assertSee('Цагаан гаа')->assertSee('1 хайрцагт 6 ширхэг');
        $this->get('/products/'.Product::where('sku', 'HN-ORIGINAL')->value('slug'))->assertNotFound();
    }
}
