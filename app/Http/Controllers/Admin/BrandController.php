<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Http\Requests\Admin\ListRequest;
use App\Models\Brand;
use App\Services\TaxonomyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(ListRequest $request): View
    {
        return view('admin.brands.index', ['brands' => $request->filterQuery(Brand::withCount('products'), ['name', 'slug'])->orderBy('sort_order')->orderBy('id')->paginate(20)->withQueryString()]);
    }

    public function create(): View
    {
        return view('admin.brands.form', ['brand' => new Brand(['is_active' => true, 'sort_order' => 0])]);
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.form', compact('brand'));
    }

    public function store(BrandRequest $request, TaxonomyService $service): RedirectResponse
    {
        $service->save(new Brand, $request->validated());

        return to_route('admin.brands.index')->with('success', 'Брэнд нэмэгдлээ.');
    }

    public function update(BrandRequest $request, Brand $brand, TaxonomyService $service): RedirectResponse
    {
        $service->save($brand, $request->validated());

        return to_route('admin.brands.edit', $brand->id)->with('success', 'Брэнд шинэчлэгдлээ.');
    }

    public function status(Request $request, Brand $brand): RedirectResponse
    {
        $active = (bool) $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        $brand->forceFill(['is_active' => $active])->save();

        return back()->with('success', $brand->name.($active ? ' идэвхтэй боллоо.' : ' идэвхгүй боллоо.'));
    }

    public function destroy(Brand $brand, TaxonomyService $service): RedirectResponse
    {
        $service->delete($brand);

        return to_route('admin.brands.index')->with('success', 'Брэнд устгагдлаа.');
    }
}
