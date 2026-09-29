@extends('admin.layouts.app')
@section('title', $product->exists ? 'Бүтээгдэхүүн засах' : 'Бүтээгдэхүүн нэмэх')
@section('content')
<div class="page-heading"><h1>@yield('title')</h1><a href="{{ route('admin.products.index') }}">← Жагсаалт</a></div>
<form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product->id) : route('admin.products.store') }}" class="editor-grid">
@csrf @if($product->exists) @method('PUT') @endif
<div class="editor-main">
<section class="panel"><h2>Үндсэн мэдээлэл</h2><div class="form-grid">
<x-admin.field name="name_mn" label="Монгол нэр" :value="$product->name_mn" required maxlength="255" />
<x-admin.field name="name_en" label="Англи нэр" :value="$product->name_en" maxlength="255" />


@foreach(['sku'=>'SKU', 'model'=>'Загвар', 'manufacturer_country'=>'Үйлдвэрлэсэн улс', 'slug'=>'URL slug'] as $field=>$label)
<x-admin.field :name="$field" :label="$label" :value="$product->$field" maxlength="255" :placeholder="$field==='slug' ? 'Хоосон бол нэрээс автоматаар үүснэ' : ''" />
@endforeach
</div></section>
<section class="panel"><h2>Тайлбар</h2><div class="form-grid">
@foreach(['short_description_mn'=>'Товч тайлбар MN', 'short_description_en'=>'Товч тайлбар EN', 'description_mn'=>'Дэлгэрэнгүй MN', 'description_en'=>'Дэлгэрэнгүй EN'] as $field=>$label)
<x-admin.field :name="$field" :label="$label" :value="$product->$field" type="textarea" rows="5" />
@endforeach
</div></section>
<section class="panel image-upload-panel"><h2>Бүтээгдэхүүний зураг</h2>
<p class="muted" id="product-images-help">10 хүртэл зураг сонгоно. JPG, PNG, WebP • тус бүр 5MB хүртэл, 6000 × 6000px хүртэл. Зураг бүтээгдэхүүнтэй хамт хадгалагдана.</p>
<label for="product-images">{{ $product->exists ? 'Зураг нэмэх' : 'Зураг сонгох' }}</label>
<input id="product-images" type="file" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp" data-image-upload aria-describedby="product-images-help product-images-error" @if($errors->has('images') || $errors->has('images.*')) aria-invalid="true" @endif>
<p id="product-images-error" class="field-error" data-upload-error role="alert">{{ $errors->first('images') ?: $errors->first('images.*') }}</p>
<p class="muted" data-upload-status aria-live="polite"></p>
<div class="upload-previews" data-upload-previews></div>
@if($errors->any())<p class="muted">Алдааг зассаны дараа зургаа дахин сонгоно уу.</p>@endif
</section>
<section class="panel"><div class="section-heading"><h2>Техникийн үзүүлэлт</h2><button type="button" class="secondary" data-add-spec>+ Мөр нэмэх</button></div>
<input type="hidden" name="specifications_present" value="1">
<div data-spec-rows>
@foreach(old('specifications', $product->exists ? $product->specifications->toArray() : []) as $index=>$row)
@include('admin.products.spec-row')
@endforeach
</div>
<template id="spec-template">@include('admin.products.spec-row', ['index'=>'__INDEX__','row'=>[]])</template>
</section>
<section class="panel"><h2>Хайлтын систем / SEO</h2><div class="form-grid">
@foreach(['seo_title_mn'=>'SEO гарчиг MN', 'seo_title_en'=>'SEO гарчиг EN', 'seo_description_mn'=>'SEO тайлбар MN', 'seo_description_en'=>'SEO тайлбар EN'] as $field=>$label)
<x-admin.field :name="$field" :label="$label" :value="$product->$field" :type="str_contains($field, 'description')?'textarea':'text'" />
@endforeach
</div></section>
</div>
<aside class="editor-rail" aria-label="Нийтлэх тохиргоо">
<section class="panel"><h2>Нийтлэх төлөв</h2><div class="stack"><x-admin.check name="is_active" label="Идэвхтэй" :value="$product->is_active" /><x-admin.check name="is_featured" label="Онцлох бүтээгдэхүүн" :value="$product->is_featured" />
</div></section>
<section class="panel"><h2>Үнэ ба нөөц</h2><div class="form-grid">
@foreach(['price'=>'Үнэ (₮)', 'compare_price'=>'Хуучин үнэ (₮)', 'stock_quantity'=>'Нөөцийн тоо', 'sort_order'=>'Эрэмбэ'] as $field=>$label)
<x-admin.field :name="$field" :label="$label" :value="$product->$field" type="number" min="0" step="1" :required="$field!=='compare_price'" />
@endforeach
</div></section>
<section class="panel"><h2>Ангилал ба брэнд</h2><div class="stack"><x-admin.field name="category_id" label="Ангилал" type="select" required><option value="">Сонгох</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $product->category_id)==$category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' (идэвхгүй)' }}</option>@endforeach</x-admin.field>
<x-admin.field name="brand_id" label="Брэнд" type="select"><option value="">Брэндгүй</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(old('brand_id', $product->brand_id)==$brand->id)>{{ $brand->name }}</option>@endforeach</x-admin.field>
</div></section>
<div class="actions"><button type="submit">Хадгалах</button><a class="button secondary" href="{{ route('admin.products.index') }}">Буцах</a></div></aside>
</form>
@if($product->exists)
<section class="panel image-section"><h2>Бүтээгдэхүүний зургууд</h2>
<div class="image-grid">@foreach($product->images as $image)
<div @class(['image-card', 'primary-image' => $image->is_primary])><img src="{{ $image->url }}" alt="{{ $image->alt_text ?: $product->name }}" width="240" height="180" data-image-fallback="{{ asset('images/product-placeholder.svg') }}">
<details><summary>{{ $image->is_primary ? 'Үндсэн зураг · Засах' : 'Зургийн тохиргоо' }}</summary><form method="POST" action="{{ route('admin.products.images.update', [$product->id, $image->id]) }}" class="stack">@csrf @method('PUT')
<x-admin.field name="alt_mn" label="Зургийн тайлбар MN" :id="'image-'.$image->id.'-mn'" :value="$image->alt_mn" maxlength="255" />
<x-admin.field name="alt_en" label="Зургийн тайлбар EN" :id="'image-'.$image->id.'-en'" :value="$image->alt_en" maxlength="255" />
<x-admin.field name="sort_order" label="Эрэмбэ" :id="'image-'.$image->id.'-sort'" :value="$image->sort_order" type="number" min="0" required />
<x-admin.check name="is_primary" label="Үндсэн зураг" :value="$image->is_primary" />
<button class="secondary">Шинэчлэх</button>
</form>
</details><x-admin.delete :action="route('admin.products.images.destroy', [$product->id, $image->id])" message="Энэ зургийг устгах уу?" />
</div>
@endforeach</div></section>
@endif
@endsection
