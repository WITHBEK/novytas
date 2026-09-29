@extends('admin.layouts.app')
@section('title', 'Төлбөр')
@section('content')
<x-admin.page-header title="Төлбөрийн хяналт" subtitle="Нэхэмжлэх болон баталгаажсан төлбөрийн мэдээлэл" />
<form class="panel filters" method="GET">
<x-admin.field name="status" label="Төлөв" type="select"><option value="">Бүгд</option>@foreach(['creating','pending','paid','failed','expired','refunded'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>@endforeach</x-admin.field>
<x-admin.field name="provider" label="Provider" type="select"><option value="">Бүгд</option>@foreach($providers as $provider)<option @selected(request('provider')===$provider)>{{ $provider }}</option>@endforeach</x-admin.field>
<x-admin.field name="date_from" label="Эхлэх огноо" type="date" :value="request('date_from')" />
<x-admin.field name="date_to" label="Дуусах огноо" type="date" :value="request('date_to')" />
<button>Шүүх</button><a href="{{ route('admin.payments.index') }}">Цэвэрлэх</a>
</form>
<div class="panel">@include('admin.payments.table')<x-admin.pagination :items="$payments" /></div>
@endsection
