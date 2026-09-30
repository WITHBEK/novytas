@extends('layouts.app')
@section('title', $product->seo_title_mn ?: $product->name . ' — NOVYTAS')
@section('description', $product->seo_description_mn ?: \Illuminate\Support\Str::limit(strip_tags($product->short_description ?: $product->name), 160))
@section('canonical', route('products.show', $product->slug))
@section('og_type', 'product')
@section('og_image', $product->image_url)
@section('content')
<div class="container">
    <x-breadcrumb :items="['Бүтээгдэхүүн' => route('products.index'), $product->category->name => route('products.index', ['category' => $product->category->slug]), $product->name => null]" />
    <div class="product-detail">
        <div class="product-gallery"><div class="main-product-image"><img id="main-product-image" src="{{ $product->image_url }}"                         alt="{{ $product->primaryImage?->alt_text ?: $product->name }}" width="600" height="480" data-image-fallback="{{ asset('images/product-placeholder.svg') }}"></div>@if($product->images->count() > 1)<div class="thumbnails" role="group" aria-label="Бүтээгдэхүүний зургууд">@foreach($product->images as $image)<button type="button" data-gallery-src="{{ $image->url }}"                                 data-gallery-alt="{{ $image->alt_text ?: $product->name }}" aria-label="{{ $loop->iteration }}-р зураг" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><img src="{{ $image->url }}" alt="" loading="lazy" width="100" height="80" data-image-fallback="{{ asset('images/product-placeholder.svg') }}"></button>@endforeach</div>@endif</div>
        <div class="product-information"><span class="eyebrow">{{ $product->brand?->name ?? 'NOVYTAS' }}</span><h1>{{ $product->name }}</h1><div class="detail-codes">@if($product->model)<span>Загвар: <strong>{{ $product->model }}</strong></span>@endif                    @if ($product->sku)
                        <span>Код: {{ $product->sku }}</span>
                    @endif
                    @if ($product->manufacturer_country)
                        <span>Гарал үүсэл: {{ $product->manufacturer_country }}</span>
                    @endif
                </div>
                @if (config('storefront.show_product_availability', true))
                    <span @class(['stock', 'out' => !$product->in_stock])><i></i>{{ $product->in_stock ? 'Бэлэн' : 'Дууссан' }}</span>
                @endif<p class="detail-intro">{{ $product->short_description }}</p><div class="detail-price"><x-price :amount="$product->price" :compare="$product->compare_price" ask /></div>
        <form method="POST" action="{{ route('cart.store') }}" class="detail-cart-form">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}"><label for="product-quantity">Тоо ширхэг</label><div class="detail-cart-row"><div class="quantity-control"><button type="button" data-quantity-step="-1" aria-label="Тоо ширхэг хасах" @disabled(!$product->purchasable)><x-icon name="minus" /></button><input id="product-quantity" name="quantity" type="number" min="1" max="{{ min(99, max(1, $product->stock_quantity)) }}" value="1" inputmode="numeric" @disabled(!$product->purchasable)><button type="button" data-quantity-step="1" aria-label="Тоо ширхэг нэмэх" @disabled(!$product->purchasable)><x-icon name="plus" /></button></div><button class="button button-primary" type="submit" @disabled(!$product->purchasable)><x-icon name="cart" /> {{ $product->purchasable ? 'Сагсанд хийх' : ($product->price > 0 ? 'Нөөц дууссан' : 'Үнэ лавлана уу') }}</button></div></form>
        <div class="product-assurances"><p><x-icon name="shield" /> Бүртгэл үүсгэхгүйгээр сагслах боломжтой</p><p><x-icon name="truck" /> Хүргэлтийн нөхцөлийг тусад нь тохирно</p></div><a class="text-link" href="{{ route('contact') }}">Энэ бүтээгдэхүүний талаар асуух <x-icon name="arrow" /></a></div>
    </div>
    <div class="product-details-bottom">
        <section><span class="eyebrow">БҮТЭЭГДЭХҮҮНИЙ ТУХАЙ</span><h2>Дэлгэрэнгүй мэдээлэл</h2><div class="prose-text">{{ $product->description ?: 'Дэлгэрэнгүй мэдээлэл авах бол бидэнтэй холбогдоорой.' }}</div></section>
        <div class="product-side">
            @if ($product->specifications->isNotEmpty())
                <section><span class="eyebrow">ТЕХНИКИЙН МЭДЭЭЛЭЛ</span>
                    <h2>Үзүүлэлтүүд</h2>
                    <dl class="specifications">
                        @foreach ($product->specifications as $specification)
                            <div>
                                <dt>{{ $specification->label_mn ?: $specification->label_en }}</dt>
                                <dd>{{ $specification->value_mn ?: $specification->value_en }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif
            @if ($product->brand?->description_mn || $product->brand?->description_en)
                <section class="brand-about"><span class="eyebrow">БРЭНДИЙН ТУХАЙ</span>
                    <h2>@if($product->brand->logo_path)<img src="{{ asset($product->brand->logo_path) }}" alt="" width="56" height="44" loading="lazy">@endif{{ $product->brand->name }}</h2>
                    <p class="prose-text">{{ $product->brand->description_mn ?: $product->brand->description_en }}</p>
                </section>
            @endif
        </div>
    </div>
    @if($related->isNotEmpty())<section class="section"><div class="section-heading"><div><span class="eyebrow">МӨН СОНИРХОЖ БОЛОХ</span><h2>Төстэй бүтээгдэхүүн</h2></div><a class="text-link" href="{{ route('products.index', ['category' => $product->category->slug]) }}">Ангилал үзэх <x-icon name="arrow" /></a></div><div class="product-grid">@foreach($related as $relatedProduct)<x-product-card :product="$relatedProduct" />@endforeach</div></section>@endif
</div>
@endsection
