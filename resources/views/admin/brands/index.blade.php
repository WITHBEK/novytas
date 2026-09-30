@extends('admin.layouts.app')
@section('title', 'Брэнд')
@section('title_count', $brands->total())
@section('actions')<a class="button topbar-add" href="{{ route('admin.brands.create') }}" aria-label="Брэнд нэмэх"><span aria-hidden="true">+</span><span class="topbar-add-label">Брэнд нэмэх</span></a>@endsection
@section('content')
<form class="panel filters" method="GET"><x-admin.field name="q" label="Нэр" :value="request('q')" /><button>Хайх</button><a href="{{ route('admin.brands.index') }}">Цэвэрлэх</a></form>
<div class="panel"><div class="table-wrap"><table><thead><tr><th>Нэр</th><th>Улс</th><th>Бүтээгдэхүүн</th><th>Эрэмбэ</th><th>Төлөв</th><th>Шинэчилсэн</th><th>Үйлдэл</th></tr></thead><tbody>
@forelse($brands as $brand)<tr><td><div class="table-product">@if($brand->logo_path)<img class="brand-logo" src="{{ asset($brand->logo_path) }}" alt="" width="44" height="40">@else<span class="brand-logo"><x-admin.icon name="brands" /></span>@endif<strong>{{ $brand->name }}</strong></div></td><td>{{ $brand->country ?: '—' }}</td><td>{{ $brand->products_count }}</td><td>{{ $brand->sort_order }}</td><td><x-admin.toggle :action="route('admin.brands.status', $brand->id)" :active="$brand->is_active" :name="$brand->name" /></td><td>{{ $brand->updated_at->format('Y.m.d') }}</td><td><x-admin.actions><a href="{{ route('admin.brands.edit', $brand->id) }}">Засах</a><x-admin.delete :action="route('admin.brands.destroy', $brand->id)" /></x-admin.actions></td></tr>
@empty<tr><td colspan="7" class="empty">Брэнд олдсонгүй.</td></tr>@endforelse
</tbody></table></div><x-admin.pagination :items="$brands" /></div>
@endsection
