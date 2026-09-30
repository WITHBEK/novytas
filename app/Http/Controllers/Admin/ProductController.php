<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(ListRequest $request): View
    {
        $query = $request->filterQuery(Product::forCards(), ['name_mn', 'name_en', 'sku', 'model'], ['category' => 'category_id', 'brand' => 'brand_id', 'active' => 'is_active', 'featured' => 'is_featured']);
        if ($stock = $request->validated('stock')) {
            $query->where('stock_quantity', $stock === 'in' ? '>' : '=', 0);
        }

        return view('admin.products.index', ['products' => $query->latest('updated_at')->latest('id')->paginate(20)->withQueryString(), ...$this->options()]);
    }

    public function create(): View
    {
        return $this->form(new Product(['is_active' => true, 'stock_quantity' => 0, 'sort_order' => 0]));
    }

    public function edit(Product $product): View
    {
        return $this->form($product->load(['images', 'specifications']));
    }

    private function form(Product $product): View
    {
        return view('admin.products.form', ['product' => $product, ...$this->options()]);
    }

    private function options(): array
    {
        return ['categories' => Category::orderBy('sort_order')->get(), 'brands' => Brand::orderBy('name')->get()];
    }

    public function store(StoreProductRequest $request, ProductManagementService $service): RedirectResponse
    {
        $product = $service->save(new Product, $request->validated());

        return to_route('admin.products.edit', $product->id)->with('success', 'Бүтээгдэхүүн амжилттай нэмэгдлээ.');
    }

    public function update(UpdateProductRequest $request, Product $product, ProductManagementService $service): RedirectResponse
    {
        $service->save($product, $request->validated());

        return to_route('admin.products.edit', $product->id)->with('success', 'Бүтээгдэхүүн шинэчлэгдлээ.');
    }

    public function status(Request $request, Product $product): RedirectResponse
    {
        $active = (bool) $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        $product->forceFill(['is_active' => $active])->save();
        $message = $product->name_mn.($active ? ' идэвхтэй боллоо.' : ' идэвхгүй боллоо.');
        if ($active && $product->price < 1) {
            $message .= ' Үнэ 0 байгаа тул сайт дээр "Үнэ лавлана уу" гэж харагдах бөгөөд захиалах боломжгүй. Засах хэсгээс үнээ оруулна уу.';
        }

        return back()->with('success', $message);
    }

    public function destroy(Product $product, ProductManagementService $service): RedirectResponse
    {
        $service->delete($product);

        return to_route('admin.products.index')->with('success', 'Бүтээгдэхүүн устгагдлаа.');
    }
}
