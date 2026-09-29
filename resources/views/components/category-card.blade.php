@props(['category', 'index' => 0])
<a class="category-card" href="{{ route('products.index', ['category' => $category->slug]) }}">
    <div class="category-card-top"><span class="category-number">0{{ $index + 1 }}</span><x-icon name="arrow" /></div>
    <img src="{{ $category->image_path ? asset($category->image_path) : asset('images/product-placeholder.svg') }}" alt="" loading="lazy" width="400" height="320" data-image-fallback="{{ asset('images/product-placeholder.svg') }}">
    <h3>{{ $category->name }}</h3><p>{{ $category->description_mn ?: 'Бүтээгдэхүүнтэй танилцах' }}</p>
</a>
