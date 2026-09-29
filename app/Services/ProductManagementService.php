<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use LogicException;
use Throwable;

class ProductManagementService
{
    public function __construct(private ProductImageService $images) {}

    public function save(Product $product, array $data): Product
    {
        $uploads = $data['images'] ?? [];
        if ($uploads !== [] && DB::transactionLevel() !== 0) {
            throw new LogicException('Save product uploads outside an existing database transaction.');
        }
        $paths = [];

        try {
            return DB::transaction(function () use ($product, $data, $uploads, &$paths) {
                Category::whereKey($data['category_id'] ?? $product->category_id)->lockForUpdate()->firstOrFail();
                if ($brand = ($data['brand_id'] ?? $product->brand_id)) {
                    Brand::whereKey($brand)->lockForUpdate()->firstOrFail();
                }
                if ($product->exists) {
                    $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
                }
                $product->fill(Arr::except($data, ['images', 'specifications', 'specifications_present']));
                $product->save();
                if (array_key_exists('specifications', $data) || ($data['specifications_present'] ?? false)) {
                    $product->specifications()->delete();
                    $product->specifications()->createMany($data['specifications'] ?? []);
                }
                if ($uploads !== []) {
                    $hasPrimary = $product->images()->where('is_primary', true)->exists();
                    $sortOrder = ($product->images()->max('sort_order') ?? -1) + 1;
                    foreach ($uploads as $file) {
                        $path = $this->images->storeFile($product, $file);
                        $paths[] = $path;
                        $product->images()->create([
                            'path' => $path,
                            'is_primary' => ! $hasPrimary,
                            'sort_order' => $sortOrder++,
                        ]);
                        $hasPrimary = true;
                    }
                }

                return $product;
            }, $uploads === [] ? 3 : 1);
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                try {
                    $this->images->deleteOwnedFile($path);
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }
            throw $exception;
        }
    }

    public function delete(Product $product): void
    {
        $paths = DB::transaction(function () use ($product) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $paths = $locked->images()->pluck('path')->all();
            $locked->delete();

            return $paths;
        }, 3);
        foreach ($paths as $path) {
            app(ProductImageService::class)->deleteOwnedFile($path);
        }
    }
}
