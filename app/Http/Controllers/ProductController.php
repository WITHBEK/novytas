<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(CatalogRequest $request): View
    {
        $filters = $request->validated();
        $query = Product::published()->forCards();
        if (isset($filters['q']) && trim($filters['q']) !== '') {
            // Escape LIKE wildcards; all values are bound query parameters.
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($filters['q'])).'%';
            $query->where(function ($search) use ($term) {
                foreach (['name_mn', 'name_en', 'sku', 'model'] as $column) {
                    $search->orWhereRaw("$column LIKE ? ESCAPE '!'", [$term]);
                }
                // Also match the brand ("happy noz") and specification values such as ingredients ("цагаан гаа").
                $search->orWhereHas('brand', fn ($brand) => $brand->whereRaw("name LIKE ? ESCAPE '!'", [$term]))
                    ->orWhereHas('specifications', fn ($spec) => $spec->whereRaw("value_mn LIKE ? ESCAPE '!'", [$term])->orWhereRaw("value_en LIKE ? ESCAPE '!'", [$term]));
            });
        }
        if ($category = ($filters['category'] ?? null)) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $category)
                ->orWhereHas('parent', fn ($parent) => $parent->active()->where('slug', $category)));
        }
        if ($brand = ($filters['brand'] ?? null)) {
            $query->whereHas('brand', fn ($q) => $q->where('slug', $brand));
        }
        if ($availability = ($filters['availability'] ?? null)) {
            $query->where('stock_quantity', $availability === 'in_stock' ? '>' : '=', 0);
        }
        foreach (['min_price' => '>=', 'max_price' => '<='] as $filter => $operator) {
            if (isset($filters[$filter])) {
                $query->where('price', $operator, $filters[$filter]);
            }
        }
        match ($filters['sort'] ?? 'default') {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name', 'name_asc' => $query->orderBy('name_mn'),
            'newest' => $query->latest('created_at'),
            default => $query->orderBy('sort_order')->latest('created_at'),
        };

        return view('products.index', [
            'products' => $query->orderByDesc('id')->paginate(12)->withQueryString(),
            'categories' => Category::active()->orderBy('sort_order')->get(),
            'brands' => Brand::withPublishedProducts()->orderBy('sort_order')->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function show(string $product): View
    {
        $product = Product::published()->forCards()->with(['images', 'specifications'])->where('slug', $product)->firstOrFail();

        return view('products.show', [
            'product' => $product,
            'related' => Product::published()->forCards()->where('category_id', $product->category_id)
                ->whereKeyNot($product->id)->orderByDesc('is_featured')->orderBy('sort_order')->latest('id')->limit(4)->get(),
        ]);
    }
}
