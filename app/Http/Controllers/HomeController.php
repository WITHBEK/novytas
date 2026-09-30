<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'categories' => Category::active()->whereNull('parent_id')->orderBy('sort_order')->limit(8)->get(),
            'products' => Product::published()->forCards()->where('is_featured', true)->latest('id')->limit(4)->get(),
            'brands' => Brand::withPublishedProducts()->orderBy('name')->limit(12)->get(),
        ]);
    }
}
