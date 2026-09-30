<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Brand;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Admin::factory()->create(), 'admin');
    }

    private function productData(): array
    {
        return ['name_mn' => 'Шинэ бүтээгдэхүүн', 'category_id' => Category::factory()->create()->id, 'price' => 125000, 'stock_quantity' => 5, 'is_active' => 1, 'is_featured' => 0, 'sort_order' => 0];
    }

    public function test_create_update_validation_and_specification_crud(): void
    {
        $data = [...$this->productData(), 'specifications_present' => 1, 'specifications' => [['label_mn' => 'Загвар', 'value_mn' => 'X1', 'sort_order' => 1]]];
        $this->post('/admin/products', $data)->assertSessionHasNoErrors()->assertRedirect();
        $product = Product::firstOrFail();
        $this->assertSame('X1', $product->specifications->first()->value_mn);
        $this->put('/admin/products/'.$product->id, ['sku' => 'SKU-1', 'slug' => $product->slug, 'price' => 150000, 'is_active' => 0, 'specifications_present' => 1, 'specifications' => [['label_mn' => 'Загвар', 'value_mn' => 'X2', 'sort_order' => 0], ['label_mn' => 'Жин', 'value_mn' => '2 кг']]])->assertSessionHasNoErrors();
        $this->assertFalse($product->fresh()->is_active);
        $this->assertSame(150000, $product->fresh()->price);
        $this->assertSame(['X2', '2 кг'], $product->fresh()->specifications->pluck('value_mn')->all());
        $this->put('/admin/products/'.$product->id, ['specifications_present' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('product_specifications', 0);
        $this->postJson('/admin/products', [...$data, 'category_id' => 99999, 'price' => -1])->assertUnprocessable()->assertJsonValidationErrors(['category_id', 'price']);
        $this->postJson('/admin/products', [...$data, 'name_mn' => ''])->assertUnprocessable()->assertJsonValidationErrors('name_mn');
        $this->postJson('/admin/products', [...$data, 'slug' => $product->slug])->assertUnprocessable()->assertJsonValidationErrors('slug');
    }

    public function test_product_list_filters_pagination_and_public_remain_separate(): void
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        Product::factory()->count(22)->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'name_mn' => 'Тест монитор', 'is_active' => false, 'is_featured' => true, 'stock_quantity' => 0]);
        $this->get('/admin/products?'.http_build_query(['q' => 'монитор', 'category' => $category->id, 'brand' => $brand->id, 'active' => '0', 'featured' => '1', 'stock' => 'out']))
            ->assertOk()->assertViewHas('products', fn ($items) => $items->total() === 22 && $items->count() === 20 && str_contains($items->nextPageUrl(), 'active=0'));
        $this->get('/products')->assertOk()->assertViewHas('products', fn ($items) => $items->isEmpty());
    }

    public function test_create_product_saves_uploaded_images_and_sets_the_first_primary(): void
    {
        Storage::fake('public');
        $this->post('/admin/products', [
            ...$this->productData(),
            'images' => [
                UploadedFile::fake()->image('front.png'),
                UploadedFile::fake()->image('side.jpg'),
                UploadedFile::fake()->image('detail.webp'),
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $product = Product::firstOrFail();
        $images = $product->images()->get();
        $this->assertCount(3, $images);
        $this->assertSame([true, false, false], $images->pluck('is_primary')->all());
        $this->assertSame([0, 1, 2], $images->pluck('sort_order')->all());
        foreach ($images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }
        $this->get('/products/'.$product->slug)->assertOk()->assertSee($images->first()->url);
    }

    public function test_update_product_appends_images_and_preserves_its_existing_primary(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        $this->put('/admin/products/'.$product->id, ['images' => [UploadedFile::fake()->image('first.png')]])
            ->assertSessionHasNoErrors();
        $primary = $product->images()->firstOrFail();

        $this->put('/admin/products/'.$product->id, [
            'name_mn' => 'Шинэчилсэн бүтээгдэхүүн',
            'images' => [UploadedFile::fake()->image('second.png'), UploadedFile::fake()->image('third.jpg')],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('Шинэчилсэн бүтээгдэхүүн', $product->fresh()->name_mn);
        $this->assertSame($primary->id, $product->fresh()->primaryImage->id);
        $this->assertSame(3, $product->images()->count());
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
        foreach ($product->images()->get() as $image) {
            Storage::disk('public')->assertExists($image->path);
        }
    }

    public function test_product_form_rejects_invalid_uploads_before_saving_changes(): void
    {
        Storage::fake('public');
        $data = $this->productData();
        foreach ([
            UploadedFile::fake()->create('fake.jpg', 1, 'text/plain'),
            UploadedFile::fake()->image('image.gif'),
            UploadedFile::fake()->image('image.php'),
            UploadedFile::fake()->image('large.png')->size(10241),
            UploadedFile::fake()->image('wide.png', 6001, 1),
            UploadedFile::fake()->image('tall.png', 1, 6001),
        ] as $file) {
            $this->postJson('/admin/products', [...$data, 'images' => [$file]])
                ->assertUnprocessable()->assertJsonValidationErrors('images.0');
        }
        $this->postJson('/admin/products', [...$data, 'images' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('images');
        $this->postJson('/admin/products', [
            ...$data,
            'images' => array_map(fn ($index) => UploadedFile::fake()->image('image-'.$index.'.png'), range(1, 11)),
        ])->assertUnprocessable()->assertJsonValidationErrors('images');
        $this->assertDatabaseCount('products', 0);

        $product = Product::factory()->create();
        $originalName = $product->name_mn;
        $this->putJson('/admin/products/'.$product->id, [
            'name_mn' => 'Should not be saved',
            'images' => [UploadedFile::fake()->create('bad.php', 1, 'text/plain')],
        ])->assertUnprocessable()->assertJsonValidationErrors('images.0');
        $this->assertSame($originalName, $product->fresh()->name_mn);
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_all_catalog_forms_render(): void
    {
        $product = Product::factory()->create();
        $category = $product->category;
        $brand = $product->brand;
        foreach (['/admin/products/create', '/admin/products/'.$product->id.'/edit', '/admin/categories', '/admin/categories/create', '/admin/categories/'.$category->id.'/edit', '/admin/brands', '/admin/brands/create', '/admin/brands/'.$brand->id.'/edit'] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_images_validate_primary_ownership_and_storage_cleanup(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        $this->post('/admin/products/'.$product->id.'/images', ['images' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.jpg')]])->assertSessionHasNoErrors();
        [$a,$b] = $product->images()->get()->all();
        foreach ([$a, $b] as $image) {
            $this->put('/admin/products/'.$product->id.'/images/'.$image->id, ['sort_order' => 0, 'is_primary' => 1])->assertSessionHasNoErrors();
        }
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
        $this->assertTrue($b->fresh()->is_primary);
        $other = Product::factory()->create();
        $this->delete('/admin/products/'.$other->id.'/images/'.$a->id)->assertNotFound();
        $this->postJson('/admin/products/'.$product->id.'/images', ['images' => [UploadedFile::fake()->create('bad.php', 1, 'text/plain')]])->assertUnprocessable();
        $this->delete('/admin/products/'.$product->id.'/images/'.$a->id)->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($a->path);
        $item = OrderItem::factory()->create(['product_id' => $product->id]);
        $this->delete('/admin/products/'.$product->id)->assertRedirect('/admin/products');
        Storage::disk('public')->assertMissing($b->path);
        $this->assertNull($item->fresh()->product_id);
        $this->assertSame('Тест бүтээгдэхүүний түүхэн нэр', $item->fresh()->product_name);
    }

    public function test_category_crud_cycles_and_safe_delete(): void
    {
        $parent = Category::factory()->create();
        $data = ['name_mn' => 'Дэд ангилал', 'slug' => 'child', 'parent_id' => $parent->id, 'sort_order' => 0, 'is_active' => 1];
        $this->post('/admin/categories', $data)->assertSessionHasNoErrors();
        $child = Category::where('slug', 'child')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);
        $this->putJson('/admin/categories/'.$child->id, [...$data, 'parent_id' => $child->id])->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->putJson('/admin/categories/'.$parent->id, [...$data, 'slug' => $parent->slug, 'parent_id' => $child->id])->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->put('/admin/categories/'.$child->id, [...$data, 'name_mn' => 'Шинэ нэр'])->assertSessionHasNoErrors();
        Product::factory()->create(['category_id' => $child->id]);
        $this->deleteJson('/admin/categories/'.$child->id)->assertUnprocessable()->assertJsonValidationErrors('delete');
        $this->deleteJson('/admin/categories/'.$parent->id)->assertUnprocessable();
        $this->assertDatabaseHas('categories', ['id' => $child->id, 'name_mn' => 'Шинэ нэр']);
    }

    public function test_slugs_are_generated_from_names_and_kept_on_rename(): void
    {
        $this->post('/admin/brands', ['name' => 'Omron Healthcare', 'sort_order' => 0, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/brands', ['name' => 'Omron Healthcare', 'sort_order' => 1, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame(['omron-healthcare', 'omron-healthcare-2'], Brand::orderBy('id')->pluck('slug')->all());
        $this->post('/admin/categories', ['name_mn' => 'Эмнэлгийн хэрэгсэл', 'sort_order' => 0, 'is_active' => 1])->assertSessionHasNoErrors();
        $category = Category::where('name_mn', 'Эмнэлгийн хэрэгсэл')->firstOrFail();
        $this->assertMatchesRegularExpression('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $category->slug);
        $slug = $category->slug;
        $this->put('/admin/categories/'.$category->id, ['name_mn' => 'Шинэ нэр', 'sort_order' => 0, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame($slug, $category->fresh()->slug);
        foreach (['/admin/products/create', '/admin/categories/create', '/admin/brands/create', '/admin/categories', '/admin/brands', '/admin/products'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('slug')->assertDontSee('Slug')->assertDontSee('SKU');
        }
    }

    public function test_brand_crud_logo_replacement_and_safe_delete(): void
    {
        Storage::fake('public');
        $data = ['name' => 'Тест брэнд', 'slug' => 'test-brand', 'country' => 'Монгол', 'website' => 'https://example.com', 'sort_order' => 0, 'is_active' => 1];
        $this->post('/admin/brands', [...$data, 'image' => UploadedFile::fake()->image('logo.png')])->assertSessionHasNoErrors();
        $brand = Brand::where('slug', 'test-brand')->firstOrFail();
        $old = $brand->logo_path;
        $this->put('/admin/brands/'.$brand->id, [...$data, 'image' => UploadedFile::fake()->image('new.png')])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing(substr($old, 8));
        $this->putJson('/admin/brands/'.$brand->id, [...$data, 'website' => 'javascript:alert(1)'])->assertUnprocessable();
        $product = Product::factory()->create(['brand_id' => $brand->id]);
        $this->deleteJson('/admin/brands/'.$brand->id)->assertUnprocessable();
        $product->delete();
        $path = $brand->fresh()->logo_path;
        $this->delete('/admin/brands/'.$brand->id)->assertRedirect('/admin/brands');
        Storage::disk('public')->assertMissing(substr($path, 8));
    }

    public function test_guests_cannot_mutate_catalog(): void
    {
        auth('admin')->logout();
        $this->post('/admin/products', $this->productData())->assertRedirect('/admin/login');
        $this->assertDatabaseCount('products', 0);
    }
}
