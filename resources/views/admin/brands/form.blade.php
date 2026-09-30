@extends('admin.layouts.app')
@section('title', $brand->exists ? 'Брэнд засах' : 'Брэнд нэмэх')
@section('back', route('admin.brands.index'))
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $brand->exists ? route('admin.brands.update', $brand->id) : route('admin.brands.store') }}" class="panel stack">
@csrf @if($brand->exists) @method('PUT') @endif
<div class="form-grid">
@foreach(['name'=>'Нэр', 'country'=>'Улс', 'website'=>'Вэбсайт'] as $field=>$label)
<x-admin.field :name="$field" :label="$label" :value="$brand->$field" :required="$field === 'name'" :type="$field==='website'?'url':'text'" />
@endforeach
<x-admin.field name="description_mn" label="Тайлбар MN" :value="$brand->description_mn" type="textarea" maxlength="10000" />
<x-admin.field name="description_en" label="Тайлбар EN" :value="$brand->description_en" type="textarea" maxlength="10000" />
<x-admin.field name="sort_order" label="Эрэмбэ" :value="$brand->sort_order" type="number" min="0" required />
<x-admin.check name="is_active" label="Идэвхтэй" :value="$brand->is_active" />
<x-admin.field name="image" label="Лого (10MB хүртэл)" type="file" accept=".jpg,.jpeg,.png,.webp" />
@if($brand->logo_path)<div><img class="preview" src="{{ asset($brand->logo_path) }}" alt="{{ $brand->name }}"><x-admin.check name="remove_image" label="Одоогийн логог устгах" /></div>@endif
</div><div class="actions"><button>Хадгалах</button><a href="{{ route('admin.brands.index') }}">Буцах</a></div>
</form>
@endsection
