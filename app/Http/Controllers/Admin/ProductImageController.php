<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductImageRequest;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProductImageController extends Controller
{
    public function store(ProductImageRequest $request, Product $product, ProductImageService $service): RedirectResponse
    {
        $created = [];
        try {
            foreach ($request->validated('images') as $file) {
                $created[] = $service->store($product, $file);
            }
        } catch (Throwable $exception) {
            foreach ($created as $image) {
                $service->delete($image);
            }
            throw $exception;
        }

        return to_route('admin.products.edit', $product->id)->with('success', 'Зургууд нэмэгдлээ.');
    }

    public function update(ProductImageRequest $request, Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);
        DB::transaction(function () use ($request, $product, $image) {
            Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $locked = $product->images()->whereKey($image->id)->firstOrFail();
            if ($request->boolean('is_primary')) {
                $product->images()->whereKeyNot($locked->id)->update(['is_primary' => false]);
            }
            $locked->update($request->validated());
        }, 3);

        return to_route('admin.products.edit', $product->id)->with('success', 'Зураг шинэчлэгдлээ.');
    }

    public function destroy(Product $product, ProductImage $image, ProductImageService $service): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);
        $service->delete($image);

        return to_route('admin.products.edit', $product->id)->with('success', 'Зураг устгагдлаа.');
    }
}
