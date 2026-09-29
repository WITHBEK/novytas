@extends('layouts.app')
@section('title', 'Бүтээгдэхүүн — NOVYTAS')
@section('content')
<div class="page-heading"><div class="container"><x-breadcrumb :items="['Бүтээгдэхүүн' => null]" /><span class="eyebrow">NOVYTAS КАТАЛОГ</span><h1>Танд тохирох зөв сонголт.</h1><p>Эмнэлгийн тоног төхөөрөмж, эрүүл мэндийн бүтээгдэхүүнтэй танилцаарай.</p></div></div>
<div class="container catalog-layout section">
    <aside class="catalog-sidebar">
        <details class="filters" open><summary><span><x-icon name="filter" /> Шүүлтүүр</span><x-icon name="plus" /></summary>
            <form method="GET" action="{{ route('products.index') }}" class="filter-form">
                                    @if (filled($filters['q'] ?? null))<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif
                @if(!empty($filters['sort']))<input type="hidden" name="sort" value="{{ $filters['sort'] }}">@endif
                <fieldset><legend>Ангилал</legend><label class="radio-label"><input type="radio" name="category" value="" @checked(empty($filters['category']))> Бүх ангилал</label>@foreach($categories as $category)<label class="radio-label"><input type="radio" name="category" value="{{ $category->slug }}" @checked(($filters['category'] ?? '') === $category->slug)> {{ $category->name }}</label>@endforeach</fieldset>
                <fieldset><legend>Брэнд</legend><label class="sr-only" for="brand-filter">Брэнд сонгох</label><select id="brand-filter" name="brand"><option value="">Бүх брэнд</option>@foreach($brands as $brand)<option value="{{ $brand->slug }}" @selected(($filters['brand'] ?? '') === $brand->slug)>{{ $brand->name }}</option>@endforeach</select></fieldset>
                <fieldset><legend>Бэлэн байдал</legend><label class="radio-label"><input type="radio" name="availability" value="" @checked(empty($filters['availability']))> Бүгд</label><label class="radio-label"><input type="radio" name="availability" value="in_stock" @checked(($filters['availability'] ?? '') === 'in_stock')> Бэлэн</label><label class="radio-label"><input type="radio" name="availability" value="out_of_stock" @checked(($filters['availability'] ?? '') === 'out_of_stock')> Дууссан</label></fieldset>
                <fieldset><legend>Үнэ / ₮</legend><div class="price-inputs"><label><span>Доод</span><input name="min_price" type="number" min="0" max="999999999999" value="{{ $filters['min_price'] ?? '' }}" placeholder="0"></label><label><span>Дээд</span><input name="max_price" type="number" min="0" max="999999999999" value="{{ $filters['max_price'] ?? '' }}" placeholder="Дээд үнэ"></label></div></fieldset>
                <button class="button button-primary" type="submit">Шүүх <x-icon name="filter" /></button><a class="clear-filters" href="{{ route('products.index') }}">Шүүлтүүр цэвэрлэх</a>
            </form>
        </details>
        <div class="sidebar-help"><x-icon name="support" /><h3>Сонголт хийхэд тусламж хэрэгтэй юу?</h3><a class="text-link" href="{{ route('contact') }}">Бидэнтэй холбогдох <x-icon name="arrow" /></a></div>
    </aside>
    <div class="catalog-content">
        <form action="{{ route('products.index') }}" class="catalog-search search-form"><label class="sr-only" for="catalog-search">Нэр, загвар эсвэл кодоор хайх</label><x-icon name="search" /><input id="catalog-search" type="search" name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="Бүтээгдэхүүний нэр, загвар, кодоор хайх...">@foreach(collect($filters)->except(['q','page']) as $key => $value)@if($value !== null)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif @endforeach<button type="submit">Хайх</button></form>
        <div class="catalog-toolbar">                <p><strong>{{ $products->total() }}</strong> бүтээгдэхүүн @if (filled($filters['q'] ?? null))<span> · “{{ $filters['q'] }}”</span>@endif</p><form method="GET" action="{{ route('products.index') }}" class="sort-form">@foreach(collect($filters)->except(['sort','page']) as $key => $value)@if($value !== null)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif @endforeach<label for="sort">Эрэмбэ:</label><select id="sort" name="sort" data-auto-submit>                        @foreach (['default' => 'Үндсэн эрэмбэ', 'newest' => 'Шинэ эхэндээ', 'price_asc' => 'Үнэ: багаас их', 'price_desc' => 'Үнэ: ихээс бага', 'name_asc' => 'Нэрээр'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'default') === $value || ($value === 'name_asc' && ($filters['sort'] ?? '') === 'name'))>{{ $label }}</option>@endforeach</select><button class="sort-submit" type="submit">Сонгох</button></form></div>
        <div class="product-grid catalog-grid">@forelse($products as $product)                <x-product-card :product="$product" />@empty<x-empty-state title="Таны хайлтад тохирох бүтээгдэхүүн олдсонгүй." :href="route('products.index')" label="Шүүлтүүр цэвэрлэх" />@endforelse</div>
        @if($products->hasPages())<nav class="pagination" aria-label="Каталогийн хуудас">@if($products->onFirstPage())<span aria-disabled="true">← Өмнөх</span>@else<a href="{{ $products->previousPageUrl() }}" rel="prev">← Өмнөх</a>@endif<span>{{ $products->currentPage() }} / {{ $products->lastPage() }}</span>@if($products->hasMorePages())<a href="{{ $products->nextPageUrl() }}" rel="next">Дараах →</a>@else<span aria-disabled="true">Дараах →</span>@endif</nav>@endif
    </div>
</div>
<x-contact-cta />
@endsection
