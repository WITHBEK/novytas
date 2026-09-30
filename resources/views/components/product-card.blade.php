@props(['product'])
<article class="product-card" data-product="{{ $product->id }}">
    <a class="product-image" href="{{ route('products.show', $product->slug) }}" tabindex="-1" aria-hidden="true">
        <img src="{{ $product->image_url }}" alt="" loading="lazy" width="400" height="320" data-image-fallback="{{ asset('images/product-placeholder.svg') }}">
        @if($product->compare_price > $product->price)<span class="product-tag">Онцлох санал</span>@endif
    </a>
    <div class="product-card-body">
        <div class="product-meta"><span>{{ $product->brand?->name ?? 'NOVYTAS' }}</span><span @class(['stock', 'out' => !$product->in_stock])><i></i>{{ $product->in_stock ? 'Бэлэн' : 'Дууссан' }}</span></div>
        <h3><a href="{{ route('products.show', $product->slug) }}">{{ $product->name }}</a></h3>
        <p class="product-model">{{ $product->model ?: $product->category->name }}</p>
        <div class="price-line"><x-price :amount="$product->price" :compare="$product->compare_price" ask /></div>
        <div class="card-actions">
            <form method="POST" action="{{ route('cart.store') }}">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}"><input type="hidden" name="quantity" value="1"><button class="button button-add" type="submit" @disabled(!$product->purchasable) aria-label="{{ $product->name }} — Сагсанд хийх"><x-icon name="plus" /> Сагсанд хийх</button></form>
            <a class="detail-link" href="{{ route('products.show', $product->slug) }}" aria-label="{{ $product->name }} — Дэлгэрэнгүй"><x-icon name="arrow" /><span class="sr-only">Дэлгэрэнгүй</span></a>
        </div>
    </div>
</article>
