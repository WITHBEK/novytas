@extends('admin.layouts.app')
@section('title', 'Бүтээгдэхүүн')
@section('title_count', $products->total())
@section('actions')<a class="button topbar-add" href="{{ route('admin.products.create') }}" aria-label="Бүтээгдэхүүн нэмэх"><span aria-hidden="true">+</span><span class="topbar-add-label">Бүтээгдэхүүн нэмэх</span></a>@endsection
@section('content')
<form method="GET" class="panel filters">
<x-admin.field name="q" label="Хайх" :value="request('q')" placeholder="Нэр, загвар" />
<x-admin.field name="category" label="Ангилал" type="select"><option value="">Бүгд</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>@endforeach</x-admin.field>
<x-admin.field name="brand" label="Брэнд" type="select"><option value="">Бүгд</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(request('brand') == $brand->id)>{{ $brand->name }}</option>@endforeach</x-admin.field>
@foreach(['active'=>'Идэвхтэй', 'featured'=>'Онцлох'] as $key=>$label)
<x-admin.field :name="$key" :label="$label" type="select"><option value="">Бүгд</option><option value="1" @selected(request($key)==='1')>Тийм</option><option value="0" @selected(request($key)==='0')>Үгүй</option></x-admin.field>
@endforeach
<x-admin.field name="stock" label="Нөөц" type="select"><option value="">Бүгд</option><option value="in" @selected(request('stock')==='in')>Бэлэн</option><option value="out" @selected(request('stock')==='out')>Дууссан</option></x-admin.field>
<button>Шүүх</button><a href="{{ route('admin.products.index') }}">Цэвэрлэх</a>
</form>
<div class="panel"><div class="table-wrap"><table><thead><tr><th>Бүтээгдэхүүн</th><th>Загвар</th><th>Ангилал / Брэнд</th><th>Үнэ</th><th>Нөөц</th><th>Онцлох</th><th>Төлөв</th><th>Шинэчилсэн</th><th>Үйлдэл</th></tr></thead><tbody>
@forelse($products as $product)
<tr><td><div class="table-product"><img src="{{ $product->image_url }}" alt="" width="52" height="52"><a href="{{ route('admin.products.edit', $product->id) }}">{{ $product->name }}</a></div></td><td>{{ $product->model ?: "—" }}</td><td>{{ $product->category->name }}<small>{{ $product->brand?->name }}</small></td><td class="nowrap">{{ number_format($product->price) }} ₮</td><td>{{ $product->stock_quantity }}</td><td>{{ $product->is_featured ? 'Тийм' : 'Үгүй' }}</td><td><x-admin.status :value="(int) $product->is_active" /></td><td>{{ $product->updated_at->format('Y-m-d') }}</td><td><x-admin.actions><form method="POST" action="{{ route('admin.products.update', $product->id) }}">@csrf @method('PUT')<input type="hidden" name="is_active" value="{{ $product->is_active ? 0 : 1 }}"><button class="secondary small">{{ $product->is_active ? 'Идэвхгүй болгох' : 'Идэвхжүүлэх' }}</button></form><a href="{{ route('admin.products.edit', $product->id) }}">Засах</a><x-admin.delete :action="route('admin.products.destroy', $product->id)" :message="$product->name.' бүтээгдэхүүнийг устгах уу?'" /></x-admin.actions></td></tr>
@empty<tr><td colspan="9" class="empty">Бүтээгдэхүүн олдсонгүй.</td></tr>@endforelse
</tbody></table></div><x-admin.pagination :items="$products" /></div>
@endsection
