@extends('admin.layouts.app')
@section('title', 'Захиалга '.$order->order_number)
@section('back', route('admin.orders.index'))
@section('content')
<div class="order-header-meta"><span class="muted">{{ $order->created_at->format('Y.m.d H:i') }}</span><span>Төлбөр: <x-admin.status :value="$order->payment_status" /></span><span>Захиалга: <x-admin.status :value="$order->order_status" /></span></div>
@if($order->attentionLabel())<div class="notice error attention-notice" role="alert"><x-admin.icon name="alert" /><span><strong>Анхаарал шаардлагатай.</strong> {{ $order->attentionLabel() }}</span></div>@endif
<div class="order-detail-grid">
<div class="order-main"><section class="panel"><h2>Захиалгын бүтээгдэхүүн</h2><div class="table-wrap"><table><thead><tr><th>Нэр</th><th>Нэгж үнэ</th><th>Тоо</th><th>Дүн</th></tr></thead><tbody>
@foreach($order->items as $item)<tr><td>{{ $item->product_name }}</td><td>{{ number_format($item->unit_price) }} ₮</td><td>{{ $item->quantity }}</td><td>{{ number_format($item->subtotal) }} ₮</td></tr>@endforeach
</tbody></table></div>

</section><section class="panel"><h2>Төлбөрийн мэдээлэл</h2>@include('admin.payments.table', ['payments'=>$order->payments])</section></div><aside class="order-rail"><section class="panel"><h2>Хэрэглэгч</h2><p>@if($order->user_id)<a class="badge info" href="{{ route('admin.customers.show', $order->user_id) }}">Бүртгэлтэй хэрэглэгч →</a>@else<span class="badge">Зочин</span>@endif</p><dl><dt>Нэр</dt><dd>{{ $order->customer_name }}</dd><dt>Утас</dt><dd>{{ $order->phone }}</dd><dt>Хаяг</dt><dd class="pre-line">{{ $order->delivery_address }}</dd><dt>Тэмдэглэл</dt><dd class="pre-line">{{ $order->note ?: '—' }}</dd></dl></section><section class="panel"><h2>Захиалгын хураангуй</h2><dl class="totals"><dt>Бүтээгдэхүүний дүн</dt><dd>{{ number_format($order->subtotal) }} ₮</dd><dt>Хүргэлт</dt><dd>{{ number_format($order->delivery_fee) }} ₮</dd><dt>Нийт</dt><dd><strong>{{ number_format($order->total) }} ₮</strong></dd></dl></section><section class="panel"><h2>Төлөв</h2><p>Төлбөр: <x-admin.status :value="$order->payment_status" /></p><p>Төлсөн огноо: {{ $order->paid_at?->format('Y-m-d H:i') ?: '—' }}</p><p>Захиалга: <x-admin.status :value="$order->order_status" /></p>
<p>Хүргэгч: {{ $order->courier?->name ?? 'Аваагүй' }}@if($order->claimed_at)<br><span class="muted">Авсан {{ $order->claimed_at->format('m.d H:i') }}@if($order->shipped_at) · Гарсан {{ $order->shipped_at->format('m.d H:i') }}@endif @if($order->delivered_at) · Хүргэсэн {{ $order->delivered_at->format('m.d H:i') }}@endif</span>@endif</p>
@if($order->order_status->next())
<form action="{{ route('admin.orders.status', $order->id) }}" method="POST" class="stack">@csrf @method('PATCH')
<input type="hidden" name="expected_status" value="{{ $order->order_status->value }}">
<x-admin.field name="order_status" label="Шинэ төлөв" type="select" required>@foreach($order->order_status->next() as $next)<option value="{{ $next->value }}">{{ $next->label() }}</option>@endforeach</x-admin.field><button>Төлөв шинэчлэх</button>
</form>
@endif
<p class="muted">Үүсгэсэн: {{ $order->created_at->format('Y-m-d H:i') }}<br>Шинэчилсэн: {{ $order->updated_at->format('Y-m-d H:i') }}</p>
</section>
<section class="panel"><h2>Захиалга устгах</h2>
<p class="muted">Захиалга, бараа, төлбөрийн бүртгэлтэй нь бүрмөсөн устгагдана. Хүргээгүй барааны тоо нөөцөд буцна.</p>
<x-admin.delete :action="route('admin.orders.destroy', $order->id)" :message="$order->isPaid() ? $order->order_number.' захиалга ТӨЛӨГДСӨН байна. Устгавал төлбөрийн бүртгэл ч устна. Үргэлжлүүлэх үү?' : $order->order_number.' захиалгыг устгах уу? Нээлттэй QPay нэхэмжлэх цуцлагдана.'" />
</section></aside></div>
@endsection
