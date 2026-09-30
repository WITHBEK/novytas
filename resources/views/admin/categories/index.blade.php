@extends('admin.layouts.app')
@section('title', 'Ангилал')
@section('title_count', $categories->total())
@section('actions')<a class="button topbar-add" href="{{ route('admin.categories.create') }}" aria-label="Ангилал нэмэх"><span aria-hidden="true">+</span><span class="topbar-add-label">Ангилал нэмэх</span></a>@endsection
@section('content')
<form class="panel filters" method="GET"><x-admin.field name="q" label="Нэр" :value="request('q')" /><button>Хайх</button><a href="{{ route('admin.categories.index') }}">Цэвэрлэх</a></form>
<div class="panel"><div class="table-wrap"><table><thead><tr><th>Нэр</th><th>Дээд ангилал</th><th>Бүтээгдэхүүн</th><th>Эрэмбэ</th><th>Төлөв</th><th>Үйлдэл</th></tr></thead><tbody>
@forelse($categories as $category)<tr><td><span @class(['tree-child' => $category->parent_id])>{{ $category->name }}</span></td><td>{{ $category->parent?->name ?: '—' }}</td><td>{{ $category->products_count }}</td><td>{{ $category->sort_order }}</td><td><x-admin.toggle :action="route('admin.categories.status', $category->id)" :active="$category->is_active" :name="$category->name" /></td><td><x-admin.actions><a href="{{ route('admin.categories.edit', $category->id) }}">Засах</a><x-admin.delete :action="route('admin.categories.destroy', $category->id)" /></x-admin.actions></td></tr>
@empty<tr><td colspan="6" class="empty">Ангилал олдсонгүй.</td></tr>@endforelse
</tbody></table></div><x-admin.pagination :items="$categories" /></div>
@endsection
