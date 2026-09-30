@extends('admin.layouts.app')
@section('title', 'Хэрэглэгчид')
@section('title_count', $customers->total())
@section('content')
<form class="panel filters" method="GET">
<x-admin.field name="q" label="Нэр / утас / имэйл" :value="request('q')" />
<x-admin.field name="method" label="Нэвтрэх арга" type="select"><option value="">Бүгд</option><option value="phone" @selected(request('method')==='phone')>Утас</option><option value="google" @selected(request('method')==='google')>Google</option></x-admin.field>
<x-admin.field name="active" label="Төлөв" type="select"><option value="">Бүгд</option><option value="1" @selected(request('active')==='1')>Идэвхтэй</option><option value="0" @selected(request('active')==='0')>Идэвхгүй</option></x-admin.field>
<button>Шүүх</button><a href="{{ route('admin.customers.index') }}">Цэвэрлэх</a>
</form>
<div class="panel"><div class="table-wrap"><table><thead><tr><th>Хэрэглэгч</th><th>Утас</th><th>Нэвтрэх арга</th><th>Захиалга</th><th>Худалдан авалт</th><th>Бүртгүүлсэн</th><th>Сүүлд нэвтэрсэн</th><th>Төлөв</th><th>Үйлдэл</th></tr></thead><tbody>
@forelse($customers as $customer)
<tr>
    <td><a href="{{ route('admin.customers.show', $customer->id) }}">{{ $customer->name ?: 'Нэргүй' }}</a>@if($customer->email)<small>{{ $customer->email }}</small>@endif</td>
    <td class="nowrap">{{ $customer->phone ?: '—' }}</td>
    <td>@if($customer->password)<span class="badge info">Утас</span> @endif @if($customer->google_id)<span class="badge info">Google</span>@endif</td>
    <td>{{ number_format($customer->orders_count) }}</td>
    <td class="nowrap">{{ number_format((int) $customer->paid_total) }} ₮</td>
    <td class="nowrap">{{ $customer->created_at->format('Y-m-d') }}</td>
    <td class="nowrap">{{ $customer->last_login_at?->format('Y-m-d H:i') ?? '—' }}</td>
    <td><x-admin.status :value="(int) $customer->is_active" /></td>
    <td><x-admin.actions><a href="{{ route('admin.customers.show', $customer->id) }}#edit">Засах</a><x-admin.delete :action="route('admin.customers.destroy', $customer->id)" :message="$customer->displayName().' хэрэглэгчийг бүрмөсөн устгах уу? Захиалгын түүх хадгалагдана.'" /></x-admin.actions></td>
</tr>
@empty<tr><td colspan="9" class="empty">Хэрэглэгч олдсонгүй. Сайтад нэвтэрсэн хэрэглэгчид энд харагдана.</td></tr>@endforelse
</tbody></table></div><x-admin.pagination :items="$customers" /></div>
@endsection
