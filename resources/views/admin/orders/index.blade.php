@extends('admin.layouts.app')
@section('title', 'Захиалга')
@section('content')
<x-admin.page-header title="Захиалга" subtitle="Захиалга, хүргэлт болон төлбөрийн мэдээллийг удирдах" />
<div class="stats-grid kpi-strip order-kpis">
<x-admin.stat label="Бүх захиалга" :value="number_format($statusCounts->sum())" icon="orders" />
<x-admin.stat label="Хүлээгдэж буй" :value="number_format($statusCounts['pending'] ?? 0)" icon="clock" />
<x-admin.stat label="Төлөгдсөн" :value="number_format($paidOrders)" icon="payments" />
<x-admin.stat label="Бэлтгэж буй" :value="number_format($statusCounts['processing'] ?? 0)" icon="box" />
<x-admin.stat label="Хүргэгдсэн" :value="number_format($statusCounts['delivered'] ?? 0)" icon="check" />
</div>
<form class="panel filters" method="GET">
<x-admin.field name="q" label="Дугаар / нэр / утас" :value="request('q')" />
<x-admin.field name="order_status" label="Захиалгын төлөв" type="select"><option value="">Бүгд</option>@foreach(\App\OrderStatus::cases() as $status)<option value="{{ $status->value }}" @selected(request('order_status')===$status->value)>{{ $status->label() }}</option>@endforeach</x-admin.field>
<x-admin.field name="payment_status" label="Төлбөрийн төлөв" type="select"><option value="">Бүгд</option>@foreach(\App\PaymentStatus::cases() as $status)<option value="{{ $status->value }}" @selected(request('payment_status')===$status->value)>{{ $status->label() }}</option>@endforeach</x-admin.field>
<x-admin.field name="attention" label="Анхаарах" type="select"><option value="">Бүгд</option><option value="1" @selected(request('attention')==='1')>Зөвхөн анхаарах</option></x-admin.field>
<x-admin.field name="date_from" label="Эхлэх огноо" type="date" :value="request('date_from')" />
<x-admin.field name="date_to" label="Дуусах огноо" type="date" :value="request('date_to')" />
<button>Шүүх</button><a href="{{ route('admin.orders.index') }}">Цэвэрлэх</a>
</form>
<div class="panel">@include('admin.orders.table')<x-admin.pagination :items="$orders" /></div>
@endsection
