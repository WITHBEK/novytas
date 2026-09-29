<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ProductImageService
{
    /** Owns its transaction so a rollback can also remove the newly uploaded file. */
    public function store(Product $product, UploadedFile $file, array $attributes = [], ?ProductImage $replace = null): ProductImage
    {
        if (DB::transactionLevel() !== 0) {
            throw new \LogicException('Call the image service outside an existing database transaction.');
        }
        $attributes = Validator::make($attributes, [
            'alt_mn' => ['nullable', 'string', 'max:255'],
            'alt_en' => ['nullable', 'string', 'max:255'],
            'is_primary' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:4294967295'],
        ])->validate();
        abort_if($replace && $replace->product_id !== $product->id, 404);
        $path = $this->storeFile($product, $file);
        try {
            [$image, $oldPath] = DB::transaction(function () use ($product, $replace, $attributes, $path) {
                Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
                $image = $replace ? $product->images()->whereKey($replace->id)->lockForUpdate()->firstOrFail() : new ProductImage;
                $oldPath = $image->path;
                if ($attributes['is_primary'] ?? false) {
                    $product->images()->whereKeyNot($image->id ?? 0)->update(['is_primary' => false]);
                }
                $image->fill([...$attributes, 'product_id' => $product->id, 'path' => $path])->save();

                return [$image, $oldPath];
            });
        } catch (Throwable $exception) {
            $this->deleteOwnedFile($path);
            throw $exception;
        }
        if ($oldPath) {
            $this->deleteOwnedFile($oldPath);
        }

        return $image;
    }

    /**
     * Store a validated image; the caller owns its record and rollback cleanup.
     */
    public function storeFile(Product $product, UploadedFile $file): string
    {
        Validator::make(['image' => $file], ['image' => ['required', ...CatalogUploadService::rules()]])->validate();
        $folder = 'products/'.$product->id;
        $filename = Str::random(40).'.'.$file->extension();
        $path = $folder.'/'.$filename;

        try {
            if ($file->storeAs($folder, $filename, 'public') === false) {
                throw new RuntimeException('Unable to store the product image.');
            }
        } catch (Throwable $exception) {
            $this->deleteOwnedFile($path);
            throw $exception;
        }

        return $path;
    }

    public function delete(ProductImage $image): void
    {
        if (DB::transactionLevel() !== 0) {
            throw new \LogicException('Call the image service outside an existing database transaction.');
        }
        $path = DB::transaction(function () use ($image) {
            Product::whereKey($image->product_id)->lockForUpdate()->firstOrFail();
            $locked = ProductImage::whereKey($image->id)->lockForUpdate()->firstOrFail();
            $path = $locked->path;
            $locked->delete();

            return $path;
        });
        $this->deleteOwnedFile($path);
    }

    public function deleteOwnedFile(string $path): void
    {
        // Bundled demo images are shared assets and are never removed by uploads.
        if (preg_match('~\Aproducts/[0-9]+/[a-zA-Z0-9]+\.(?:jpg|jpeg|png|webp)\z~', $path)
            && ! ProductImage::where('path', $path)->exists()
            && ! Storage::disk('public')->delete($path)) {
            throw new RuntimeException('Unable to remove the old product image: '.$path);
        }
    }
}
