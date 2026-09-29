@extends('admin.layouts.app')
@section('title', $category->exists ? 'Ангилал засах' : 'Ангилал нэмэх')
@section('content')
<h1>@yield('title')</h1>
<form method="POST" enctype="multipart/form-data" action="{{ $category->exists ? route('admin.categories.update', $category->id) : route('admin.categories.store') }}" class="panel stack">
@csrf @if($category->exists) @method('PUT') @endif
<div class="form-grid">
<x-admin.field name="name_mn" label="Монгол нэр" :value="$category->name_mn" required maxlength="255" />
<x-admin.field name="name_en" label="Англи нэр" :value="$category->name_en" maxlength="255" />
<x-admin.field name="slug" label="Slug" :value="$category->slug" required maxlength="150" placeholder="medical-equipment" />
<x-admin.field name="parent_id" label="Дээд ангилал" type="select"><option value="">Үндсэн ангилал</option>@foreach($parents as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id)==$parent->id)>{{ $parent->name }}</option>@endforeach</x-admin.field>
<x-admin.field name="description_mn" label="Тайлбар MN" :value="$category->description_mn" type="textarea" maxlength="255" />
<x-admin.field name="description_en" label="Тайлбар EN" :value="$category->description_en" type="textarea" maxlength="10000" />
<x-admin.field name="sort_order" label="Эрэмбэ" :value="$category->sort_order" type="number" min="0" required />
<x-admin.check name="is_active" label="Идэвхтэй" :value="$category->is_active" />
<x-admin.field name="image" label="Зураг (5MB хүртэл)" type="file" accept=".jpg,.jpeg,.png,.webp" />
@if($category->image_path)<div><img class="preview" src="{{ asset($category->image_path) }}" alt="{{ $category->name }}"><x-admin.check name="remove_image" label="Одоогийн зургийг устгах" /></div>@endif
</div><div class="actions"><button>Хадгалах</button><a href="{{ route('admin.categories.index') }}">Буцах</a></div>
</form>
@endsection
