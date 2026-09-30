@extends('admin.layouts.app')
@section('title', $product->exists ? 'Бүтээгдэхүүн засах' : 'Бүтээгдэхүүн нэмэх')
@section('back', route('admin.products.index'))
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product->id) : route('admin.products.store') }}" class="editor-grid">
@csrf @if($product->exists) @method('PUT') @endif
<div class="editor-main">
<section class="panel"><h2>1. Нэр ба тайлбар</h2><div class="stack">
<x-admin.field name="name_mn" label="Бүтээгдэхүүний нэр" :value="$product->name_mn" required maxlength="255" placeholder="Жишээ: Happy Noz Kids үнэрт наалт — Original" />
<x-admin.field name="short_description_mn" label="Товч тайлбар (нэрийн доор харагдана)" :value="$product->short_description_mn" type="textarea" rows="3" />
<x-admin.field name="description_mn" label="Дэлгэрэнгүй тайлбар, хэрэглэх заавар" :value="$product->description_mn" type="textarea" rows="10" />
</div></section>
<section class="panel image-upload-panel"><h2>2. Зураг</h2>
<p class="muted" id="product-images-help">Нэг дор 10 хүртэл зураг сонгож болно. JPG, PNG, WebP · тус бүр 10MB хүртэл. Эхний зураг нь үндсэн зураг болно.</p>
<label for="product-images">{{ $product->exists ? 'Зураг нэмэх' : 'Зураг сонгох' }}</label>
<input id="product-images" type="file" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp" data-image-upload aria-describedby="product-images-help product-images-error" @if($errors->has('images') || $errors->has('images.*')) aria-invalid="true" @endif>
<p id="product-images-error" class="field-error" data-upload-error role="alert">{{ $errors->first('images') ?: $errors->first('images.*') }}</p>
<p class="muted" data-upload-status aria-live="polite"></p>
<div class="upload-previews" data-upload-previews></div>
@if($errors->any())<p class="muted">Алдааг зассаны дараа зургаа дахин сонгоно уу.</p>@endif
</section>
<details class="panel optional-panel" @if($errors->hasAny(['model', 'manufacturer_country', 'sort_order', 'seo_title_mn', 'seo_description_mn']) || $errors->has('specifications.*')) open @endif>
<summary><h2>Нэмэлт мэдээлэл <span class="muted">(заавал биш)</span></h2></summary>
<div class="form-grid">
<x-admin.field name="model" label="Загвар / төрөл" :value="$product->model" maxlength="255" />
<x-admin.field name="manufacturer_country" label="Үйлдвэрлэсэн улс" :value="$product->manufacturer_country" maxlength="255" />
<x-admin.field name="sort_order" label="Жагсаалтын дараалал (бага нь түрүүнд)" :value="$product->sort_order ?? 0" type="number" min="0" step="1" />
</div>
<div class="section-heading"><h3>Үзүүлэлтүүд</h3><button type="button" class="secondary small" data-add-spec>+ Мөр нэмэх</button></div>
<input type="hidden" name="specifications_present" value="1">
<div data-spec-rows>
@foreach(old('specifications', $product->exists ? $product->specifications->toArray() : []) as $index=>$row)
@include('admin.products.spec-row')
@endforeach
</div>
<template id="spec-template">@include('admin.products.spec-row', ['index'=>'__INDEX__','row'=>[]])</template>
<h3>Google хайлт (SEO)</h3>
<div class="form-grid">
<x-admin.field name="seo_title_mn" label="Хайлтад харагдах гарчиг" :value="$product->seo_title_mn" maxlength="255" />
<x-admin.field name="seo_description_mn" label="Хайлтад харагдах тайлбар" :value="$product->seo_description_mn" type="textarea" rows="3" maxlength="1000" />
</div>
</details>
</div>
<aside class="editor-rail" aria-label="Нийтлэх тохиргоо">
<section class="panel"><h2>3. Үнэ ба нөөц</h2><div class="stack">
<x-admin.field name="price" label="Үнэ (₮)" :value="$product->price" type="number" min="0" step="1" required />
<x-admin.field name="stock_quantity" label="Нөөц (ширхэг)" :value="$product->stock_quantity" type="number" min="0" step="1" required />
<x-admin.field name="compare_price" label="Хямдралын өмнөх үнэ (заавал биш)" :value="$product->compare_price" type="number" min="0" step="1" />
</div></section>
<section class="panel"><h2>4. Ангилал</h2><div class="stack"><x-admin.field name="category_id" label="Ангилал" type="select" required><option value="">Сонгох</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $product->category_id ?? ($categories->count() === 1 ? $category->id : null))==$category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' (идэвхгүй)' }}</option>@endforeach</x-admin.field>
<x-admin.field name="brand_id" label="Брэнд" type="select"><option value="">Брэндгүй</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(old('brand_id', $product->brand_id)==$brand->id)>{{ $brand->name }}</option>@endforeach</x-admin.field>
</div></section>
<section class="panel"><h2>5. Сайтад харуулах</h2><div class="stack"><x-admin.check name="is_active" label="Сайт дээр харагдана" :value="$product->is_active" /><x-admin.check name="is_featured" label="Нүүр хуудсанд онцлох" :value="$product->is_featured" />
</div></section>
<div class="actions"><button type="submit">Хадгалах</button><a class="button secondary" href="{{ route('admin.products.index') }}">Буцах</a></div></aside>
</form>
@if($product->exists)
<section class="panel image-section"><h2>Бүтээгдэхүүний зургууд</h2>
<div class="image-grid">@foreach($product->images as $image)
<div @class(['image-card', 'primary-image' => $image->is_primary])><img src="{{ $image->url }}" alt="{{ $image->alt_text ?: $product->name }}" width="240" height="180" data-image-fallback="{{ asset('images/product-placeholder.svg') }}">
@if($image->is_primary)<span class="badge good">Үндсэн зураг</span>@else
<form method="POST" action="{{ route('admin.products.images.update', [$product->id, $image->id]) }}">@csrf @method('PUT')<input type="hidden" name="alt_mn" value="{{ $image->alt_mn }}"><input type="hidden" name="sort_order" value="{{ $image->sort_order }}"><input type="hidden" name="is_primary" value="1"><button class="secondary small">Үндсэн болгох</button></form>
@endif
<x-admin.delete :action="route('admin.products.images.destroy', [$product->id, $image->id])" message="Энэ зургийг устгах уу?" />
</div>
@endforeach</div></section>
<section class="panel"><h2>Бүтээгдэхүүн устгах</h2>
<p class="muted">Бүтээгдэхүүн бүрмөсөн устгагдана. Түр нуух бол дээрх "Сайт дээр харагдана"-г унтраахад хангалттай.</p>
<x-admin.delete :action="route('admin.products.destroy', $product->id)" :message="$product->name.' бүтээгдэхүүнийг устгах уу?'" />
</section>
@endif
@endsection
