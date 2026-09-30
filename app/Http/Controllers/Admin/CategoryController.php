<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Requests\Admin\ListRequest;
use App\Models\Category;
use App\Services\TaxonomyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(ListRequest $request): View
    {
        return view('admin.categories.index', ['categories' => $request->filterQuery(Category::with('parent')->withCount('products'), ['name_mn', 'name_en', 'slug'])->orderBy('sort_order')->orderBy('id')->paginate(20)->withQueryString()]);
    }

    public function create(): View
    {
        return $this->form(new Category(['is_active' => true, 'sort_order' => 0]));
    }

    public function edit(Category $category): View
    {
        return $this->form($category);
    }

    private function form(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category, 'parents' => Category::whereKeyNot($category->id ?? 0)->orderBy('name_mn')->get()]);
    }

    public function store(CategoryRequest $request, TaxonomyService $service): RedirectResponse
    {
        $service->save(new Category, $request->validated());

        return to_route('admin.categories.index')->with('success', 'Ангилал нэмэгдлээ.');
    }

    public function update(CategoryRequest $request, Category $category, TaxonomyService $service): RedirectResponse
    {
        $service->save($category, $request->validated());

        return to_route('admin.categories.edit', $category->id)->with('success', 'Ангилал шинэчлэгдлээ.');
    }

    public function status(Request $request, Category $category): RedirectResponse
    {
        $active = (bool) $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        $category->forceFill(['is_active' => $active])->save();

        return back()->with('success', $category->name_mn.($active ? ' идэвхтэй боллоо.' : ' идэвхгүй боллоо.'));
    }

    public function destroy(Category $category, TaxonomyService $service): RedirectResponse
    {
        $service->delete($category);

        return to_route('admin.categories.index')->with('success', 'Ангилал устгагдлаа.');
    }
}
