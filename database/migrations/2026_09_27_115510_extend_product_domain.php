<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->text('description_en')->nullable();
            $table->index(['parent_id', 'is_active', 'sort_order']);
        });
        Schema::table('brands', function (Blueprint $table) {
            $table->string('country')->nullable();
            $table->text('description_mn')->nullable();
            $table->text('description_en')->nullable();
            $table->string('website', 2048)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->string('sku')->nullable()->change();
            // Whole MNT preserves the existing cart's integer monetary arithmetic.
            $table->decimal('price', 20, 0)->change();
            $table->decimal('compare_price', 20, 0)->nullable()->change();
            $table->string('manufacturer_country')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('seo_title_mn')->nullable();
            $table->string('seo_title_en')->nullable();
            $table->text('seo_description_mn')->nullable();
            $table->text('seo_description_en')->nullable();
            $table->renameColumn('specifications', 'legacy_specifications');
            $table->index(['category_id', 'is_active']);
            $table->index(['brand_id', 'is_active']);
            $table->index(['is_active', 'sort_order', 'created_at']);
        });
        Schema::table('product_images', function (Blueprint $table) {
            $table->string('alt_mn')->nullable();
            $table->string('alt_en')->nullable();
            $table->index(['product_id', 'is_primary', 'sort_order']);
        });
        Schema::create('product_specifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('label_mn');
            $table->string('label_en')->nullable();
            $table->text('value_mn');
            $table->text('value_en')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['product_id', 'sort_order']);
        });
        DB::table('products')->whereNotNull('legacy_specifications')
            ->orderBy('id')->chunkById(100, function ($products) {
                foreach ($products as $product) {
                    $position = 0;
                    foreach (json_decode($product->legacy_specifications, true) ?? [] as $label => $value) {
                        if (is_scalar($value)) {
                            DB::table('product_specifications')->insert([
                                'product_id' => $product->id, 'label_mn' => mb_substr((string) $label, 0, 255),
                                'value_mn' => (string) $value, 'sort_order' => $position++,
                                'created_at' => now(), 'updated_at' => now(),
                            ]);
                        }
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_specifications');
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropIndex(['product_id', 'is_primary', 'sort_order']);
            $table->dropColumn(['alt_mn', 'alt_en']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['category_id', 'is_active']);
            $table->dropIndex(['brand_id', 'is_active']);
            $table->dropIndex(['is_active', 'sort_order', 'created_at']);
            $table->dropColumn(['manufacturer_country', 'sort_order', 'seo_title_mn', 'seo_title_en', 'seo_description_mn', 'seo_description_en']);
            $table->renameColumn('legacy_specifications', 'specifications');
        });
        Schema::table('brands', fn (Blueprint $table) => $table->dropColumn(['country', 'description_mn', 'description_en', 'website', 'sort_order']));
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['parent_id', 'is_active', 'sort_order']);
            $table->dropColumn('description_en');
        });
    }
};
