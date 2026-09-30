<?php

namespace Tests\Feature;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\ProductImageService;
use App\Services\ProductManagementService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ProductDomainTest extends TestCase
{
    public function test_parent_filter_includes_parent_and_direct_children_only(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        $grandchild = Category::factory()->create(['parent_id' => $child->id]);
        $a = Product::factory()->create(['category_id' => $parent->id]);
        $b = Product::factory()->create(['category_id' => $child->id]);
        Product::factory()->create(['category_id' => $grandchild->id]);
        $this->get('/products?category='.$parent->slug)->assertOk()
            ->assertViewHas('products', fn ($items) => $items->pluck('id')->sort()->values()->all() === [$a->id, $b->id]);
        $parent->update(['is_active' => false]);
        $this->get('/products/'.$b->slug)->assertNotFound();
    }

    public function test_invalid_and_inactive_filters_return_empty_catalog(): void
    {
        $brand = Brand::factory()->create(['is_active' => false]);
        Product::factory()->create(['brand_id' => $brand->id]);
        foreach (['brand=missing', 'brand='.$brand->slug, 'category=missing'] as $filter) {
            $this->get('/products?'.$filter)->assertOk()->assertViewHas('products', fn ($items) => $items->isEmpty());
        }
    }

    public function test_stock_price_and_mongolian_search_work_together(): void
    {
        $target = Product::factory()->create(['name_mn' => 'Даралт хэмжигч', 'price' => 100]);
        Product::factory()->outOfStock()->create(['name_mn' => 'Даралт хэмжигч', 'price' => 100]);
        Product::factory()->create(['name_mn' => 'Даралт хэмжигч', 'price' => 200]);
        $this->get('/products?'.http_build_query(['q' => 'Даралт', 'stock' => 'in', 'min_price' => 100, 'max_price' => 100]))
            ->assertOk()->assertViewHas('products', fn ($items) => $items->pluck('id')->all() === [$target->id]);
        $this->getJson('/products?min_price=200&max_price=100')->assertUnprocessable()->assertJsonValidationErrors('max_price');
        $this->getJson('/products?min_price=-1')->assertUnprocessable();
        $this->getJson('/products?sort='.urlencode('price desc; DROP TABLE products'))->assertUnprocessable();
        $this->assertDatabaseCount('products', 3);
    }

    public function test_sorting_is_deterministic_and_has_named_options(): void
    {
        $a = Product::factory()->create(['name_mn' => 'А', 'price' => 100, 'sort_order' => 2, 'created_at' => now()->subDay()]);
        $b = Product::factory()->create(['name_mn' => 'Б', 'price' => 200, 'sort_order' => 1]);
        foreach (['default' => $b->id, 'newest' => $b->id, 'price_asc' => $a->id, 'price_desc' => $b->id, 'name_asc' => $a->id] as $sort => $id) {
            $this->get('/products?sort='.$sort)->assertOk()->assertViewHas('products', fn ($items) => $items->first()->id === $id);
        }
    }

    public function test_slug_generation_handles_collisions_and_preserves_existing_urls(): void
    {
        $first = Product::factory()->create(['slug' => null, 'name_mn' => 'Даралт хэмжигч']);
        $second = Product::factory()->create(['slug' => null, 'name_mn' => 'Даралт хэмжигч']);
        $slug = $first->slug;
        $this->assertNotEmpty($slug);
        $this->assertNotSame($slug, $second->slug);
        $first->update(['name_mn' => 'Өөр нэр']);
        $this->assertSame($slug, $first->fresh()->slug);
        $this->get(route('products.show', $first))->assertOk();
    }

    public function test_specifications_are_ordered_escaped_and_hidden_when_empty(): void
    {
        $product = Product::factory()->create();
        $this->get('/products/'.$product->slug)->assertOk()->assertDontSee('ТЕХНИКИЙН МЭДЭЭЛЭЛ');
        $product->specifications()->create(['label_mn' => 'Хоёр', 'value_mn' => '<script>bad()</script>', 'sort_order' => 2]);
        $product->specifications()->create(['label_mn' => 'Нэг', 'value_mn' => 'Эхний утга', 'sort_order' => 1]);
        $this->get('/products/'.$product->slug)->assertOk()->assertSeeInOrder(['Нэг', 'Хоёр'])
            ->assertSee('&lt;script&gt;bad()', false)->assertDontSee('<script>bad()', false);
    }

    public function test_seo_overrides_are_escaped_and_canonical_has_no_query(): void
    {
        $product = Product::factory()->create(['seo_title_mn' => '</title><script>bad()</script>', 'seo_description_mn' => '" onload="bad()']);
        $this->get('/products/'.$product->slug.'?q=test')->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('products.show', $product).'">', false)
            ->assertSee('&lt;/title&gt;', false)->assertDontSee('<script>bad()', false)
            ->assertDontSee('content="" onload=', false)->assertSee('property="og:image"', false);
    }

    public function test_related_products_are_active_limited_and_deterministic(): void
    {
        $product = Product::factory()->create();
        Product::factory()->count(6)->create(['category_id' => $product->category_id]);
        $featured = Product::factory()->featured()->create(['category_id' => $product->category_id]);
        Product::factory()->inactive()->featured()->create(['category_id' => $product->category_id]);
        $this->get('/products/'.$product->slug)->assertOk()->assertViewHas('related', fn ($items) => $items->count() === 4 && $items->first()->id === $featured->id && ! $items->contains('id', $product->id));
    }

    public function test_cards_load_one_image_per_product_and_missing_files_use_placeholder(): void
    {
        $product = Product::factory()->create();
        ProductImage::factory()->count(20)->create(['product_id' => $product->id]);
        $primary = ProductImage::factory()->create(['product_id' => $product->id, 'is_primary' => true, 'path' => 'products/1/missing.png']);
        $loaded = Product::forCards()->findOrFail($product->id);
        $this->assertFalse($loaded->relationLoaded('images'));
        $this->assertSame($primary->id, $loaded->primaryImage->id);
        $this->assertStringEndsWith('product-placeholder.svg', $loaded->image_url);
        $primary->update(['path' => 'products/../secret.png']);
        $this->assertStringEndsWith('product-placeholder.svg', $primary->url);
    }

    public function test_upload_replace_and_delete_manage_files_and_primary_image(): void
    {
        Storage::fake('public');
        $service = app(ProductImageService::class);
        $product = Product::factory()->create();
        $first = $service->store($product, UploadedFile::fake()->image('original.png'), ['is_primary' => true]);
        $firstPath = $first->path;
        Storage::disk('public')->assertExists($firstPath);
        $this->assertStringNotContainsString('original', $firstPath);
        $this->assertStringContainsString('/storage/products/', $first->url);
        $second = $service->store($product, UploadedFile::fake()->image('second.jpg'), ['is_primary' => true]);
        $this->assertFalse($first->fresh()->is_primary);
        $second = $service->store($product, UploadedFile::fake()->image('primary.jpeg'), ['is_primary' => true], $second);
        $this->assertTrue($second->fresh()->is_primary);
        $replacement = $service->store($product, UploadedFile::fake()->image('replacement.webp'), [], $first);
        Storage::disk('public')->assertMissing($firstPath);
        $this->assertSame($first->id, $replacement->id);
        $service->delete($replacement);
        Storage::disk('public')->assertMissing($replacement->path);
        $this->assertDatabaseMissing('product_images', ['id' => $replacement->id]);
        $this->assertSame($second->id, $product->fresh()->primaryImage->id);
    }

    public function test_invalid_uploads_are_rejected_before_any_file_is_written(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        $files = [
            UploadedFile::fake()->create('fake.jpg', 1, 'text/plain'),
            UploadedFile::fake()->image('image.gif'),
            UploadedFile::fake()->image('image.php'),
            UploadedFile::fake()->image('large.png')->size(10241),
            UploadedFile::fake()->image('wide.png', 6001, 1),
        ];
        foreach ($files as $file) {
            try {
                app(ProductImageService::class)->store($product, $file);
                $this->fail('Invalid image accepted: '.$file->getClientOriginalName());
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('image', $exception->errors());
            }
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_upload_database_failure_cleans_up_new_file(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        $product->delete();
        try {
            app(ProductImageService::class)->store($product, UploadedFile::fake()->image('test.png'));
            $this->fail('Deleted product accepted.');
        } catch (ModelNotFoundException) {
            $this->assertSame([], Storage::disk('public')->allFiles());
        }
    }

    public function test_product_requests_validate_values_and_update_unique_fields_safely(): void
    {
        $product = Product::factory()->create();
        $request = new StoreProductRequest;
        $valid = ['category_id' => $product->category_id, 'name_mn' => 'Тест', 'price' => 0, 'stock_quantity' => 0];
        $this->assertFalse(Validator::make($valid, $request->rules())->fails());
        $invalid = [...$valid, 'category_id' => 999999, 'brand_id' => 999999, 'price' => -1, 'stock_quantity' => -1, 'sort_order' => -1, 'is_active' => 'yes', 'slug' => $product->slug, 'sku' => $product->sku];
        $errors = Validator::make($invalid, $request->rules())->errors();
        foreach (['category_id', 'brand_id', 'price', 'stock_quantity', 'sort_order', 'is_active', 'slug', 'sku'] as $field) {
            $this->assertTrue($errors->has($field), $field);
        }
        $update = new UpdateProductRequest;
        $route = new Route('PATCH', '/products/{product}', fn () => null);
        $route->bind(Request::create('/products/'.$product->slug, 'PATCH'));
        $route->setParameter('product', $product);
        $update->setRouteResolver(fn () => $route);
        $this->assertFalse(Validator::make(['slug' => $product->slug, 'sku' => $product->sku], $update->rules())->fails());
        $this->assertTrue(Validator::make(['slug' => ''], $update->rules())->fails());
    }

    public function test_product_creation_storage_failure_rolls_back_records_and_removes_partial_files(): void
    {
        $disk = Storage::fake('public');
        $writes = 0;
        $failingDisk = Mockery::mock($disk);
        $failingDisk->shouldReceive('putFileAs')->twice()->andReturnUsing(function ($folder, $file, $filename, $options) use ($disk, &$writes) {
            $path = $disk->putFileAs($folder, $file, $filename, $options);

            return ++$writes === 2 ? false : $path;
        });
        Storage::set('public', $failingDisk);

        try {
            app(ProductManagementService::class)->save(new Product, [
                'name_mn' => 'Upload rollback',
                'category_id' => Category::factory()->create()->id,
                'price' => 100,
                'stock_quantity' => 5,
                'specifications' => [['label_mn' => 'Загвар', 'value_mn' => 'X1']],
                'images' => [UploadedFile::fake()->image('first.png'), UploadedFile::fake()->image('second.jpg')],
            ]);
            $this->fail('Storage failure should abort product creation.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Unable to store the product image.', $exception->getMessage());
        }

        $this->assertSame(2, $writes);
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_images', 0);
        $this->assertDatabaseCount('product_specifications', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_product_update_database_failure_preserves_original_images_and_cleans_new_files(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['price' => 100]);
        $original = app(ProductImageService::class)->store($product, UploadedFile::fake()->image('original.png'), ['is_primary' => true]);
        $specification = $product->specifications()->create(['label_mn' => 'Загвар', 'value_mn' => 'Original']);
        $attempts = 0;
        ProductImage::creating(function (ProductImage $image) use (&$attempts) {
            if (++$attempts === 2) {
                $image->product_id = PHP_INT_MAX;
            }
        });

        try {
            app(ProductManagementService::class)->save($product, [
                'price' => 200,
                'specifications' => [['label_mn' => 'Загвар', 'value_mn' => 'Replacement']],
                'images' => [UploadedFile::fake()->image('first.png'), UploadedFile::fake()->image('second.jpg')],
            ]);
            $this->fail('Database failure should abort product changes.');
        } catch (QueryException) {
            $this->assertSame(100, $product->fresh()->price);
        } finally {
            ProductImage::getEventDispatcher()->forget('eloquent.creating: '.ProductImage::class);
        }

        $this->assertSame(2, $attempts);
        $this->assertSame([$original->path], Storage::disk('public')->allFiles());
        $this->assertSame($original->id, $product->fresh()->primaryImage->id);
        $this->assertSame('Original', $specification->fresh()->value_mn);
        $this->assertDatabaseCount('product_images', 1);
        $this->assertDatabaseCount('product_specifications', 1);
    }

    public function test_product_uploads_reject_outer_transactions_before_writing_files(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['price' => 100]);

        try {
            DB::transaction(fn () => app(ProductManagementService::class)->save($product, [
                'price' => 200,
                'images' => [UploadedFile::fake()->image('image.png')],
            ]));
            $this->fail('Uploads cannot outlive their owning transaction.');
        } catch (\LogicException $exception) {
            $this->assertSame('Save product uploads outside an existing database transaction.', $exception->getMessage());
        }

        $this->assertSame(100, $product->fresh()->price);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertDatabaseCount('product_images', 0);
    }

    public function test_checkout_removes_products_that_have_sold_out(): void
    {
        $product = Product::factory()->create();
        $this->actingAs(User::factory()->create());
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 1, 'price' => 1]);
        $product->update(['stock_quantity' => 0]);
        $this->get('/checkout')->assertRedirect('/cart')->assertSessionMissing('cart.items.'.$product->id);
        $this->get('/products/'.$product->slug)->assertOk()->assertSee('Дууссан')->assertSee('disabled', false);
    }

    public function test_compare_price_only_displays_a_real_reduction(): void
    {
        $product = Product::factory()->create(['price' => 1250000, 'compare_price' => 1000000]);
        $this->get('/products/'.$product->slug)->assertOk()->assertSee('1,250,000')->assertDontSee('<del', false);
        $product->update(['compare_price' => 1500000]);
        $this->get('/products/'.$product->slug)->assertOk()->assertSee('<del', false)->assertSee('1,500,000');
    }

    public function test_migration_preserves_legacy_specs_and_whole_mnt_prices(): void
    {
        $migration = require database_path('migrations/2026_09_27_115510_extend_product_domain.php');
        $migration->down();
        $product = Product::factory()->create(['price' => 1250000]);
        $legacy = json_encode(['Загвар' => 'DEMO-1', 'Жин' => '2 кг']);
        DB::table('products')->where('id', $product->id)->update(['specifications' => $legacy]);
        $migration->up();
        $this->assertSame(1250000, $product->fresh()->price);
        $this->assertSame($legacy, $product->fresh()->getRawOriginal('legacy_specifications'));
        $this->assertSame(['DEMO-1', '2 кг'], $product->fresh()->specifications->pluck('value_mn')->all());
    }

    public function test_html_validation_redirects_to_clean_catalog_instead_of_invalid_url(): void
    {
        $this->from('/products?sort=bad')->get('/products?sort=bad')
            ->assertRedirect('/products')->assertSessionHasErrors('sort');
    }

    public function test_zero_is_a_valid_search_term(): void
    {
        $target = Product::factory()->create(['sku' => 'NV-0', 'name_mn' => 'А', 'name_en' => 'A', 'model' => null]);
        Product::factory()->create(['sku' => 'NV-X', 'name_mn' => 'Б', 'name_en' => 'B', 'model' => null]);
        $this->get('/products?q=0')->assertOk()->assertViewHas('products', fn ($items) => $items->pluck('id')->all() === [$target->id]);
    }
}
