@extends('admin.layouts.app')
@section('title', 'Хүргэлт')
@section('title_count', $mine->count())
@section('actions')<a class="button secondary topbar-add" href="{{ route('admin.deliveries.index') }}" aria-label="Шинэчлэх"><span aria-hidden="true">↻</span><span class="topbar-add-label">Шинэчлэх</span></a>@endsection
@section('content')
@php
    $mapUrl = fn ($address) => 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $address.', Улаанбаатар']);
    $phoneText = fn ($phone) => preg_replace('/^\+976(\d{4})(\d{4})$/', '$1 $2', $phone);
@endphp

<section class="delivery-section" aria-labelledby="mine-title">
    <h2 id="mine-title">Миний хүргэлтүүд <span class="muted">{{ $mine->count() }}</span></h2>
    @forelse($mine as $order)
        @php($out = $order->order_status === \App\OrderStatus::Shipped)
        <article @class(['delivery-card', 'is-out' => $out])>
            <header><strong>{{ $order->order_number }}</strong><span @class(['badge', 'info' => $out, 'pending' => ! $out])>{{ $out ? 'Хүргэлтэд гарсан' : 'Авсан' }}</span></header>
            <div class="delivery-address"><x-admin.icon name="pin" /><div><p>{{ $order->delivery_address }}</p><a href="{{ $mapUrl($order->delivery_address) }}" target="_blank" rel="noopener">Газрын зурагт нээх ↗</a></div></div>
            <a class="button secondary delivery-call" href="tel:{{ $order->phone }}"><x-admin.icon name="phone" />Залгах · {{ $phoneText($order->phone) }}</a>
            <ul class="delivery-items">@foreach($order->items as $item)<li><span>{{ $item->product_name }}</span><b>× {{ $item->quantity }}</b></li>@endforeach</ul>
            <div class="delivery-actions">
                @if($out)
                    <form method="POST" action="{{ route('admin.deliveries.deliver', $order->id) }}" data-confirm="{{ $order->order_number }} захиалгыг хүлээлгэн өгсөн үү?" data-confirm-label="Хүргэсэн">@csrf<button type="submit">✓ Хүргэсэн</button></form>
                @else
                    <form method="POST" action="{{ route('admin.deliveries.ship', $order->id) }}">@csrf<button type="submit"><x-admin.icon name="truck" />Хүргэлтэд гарлаа</button></form>
                    <form method="POST" action="{{ route('admin.deliveries.release', $order->id) }}" data-confirm="Захиалгыг буцааж бусад хүргэгчид шилжүүлэх үү?" data-confirm-label="Буцаах">@csrf<button type="submit" class="secondary">Буцаах</button></form>
                @endif
            </div>
        </article>
    @empty
        <p class="delivery-empty">Танд одоогоор хүргэх захиалга алга. Доорх жагсаалтаас захиалга аваарай.</p>
    @endforelse
</section>

<section class="delivery-section" aria-labelledby="pool-title">
    <h2 id="pool-title">Хүлээгдэж буй захиалгууд <span class="muted">{{ $available->count() }}</span></h2>
    @forelse($available as $order)
        <article class="delivery-card">
            <header><strong>{{ $order->order_number }}</strong></header>
            <div class="delivery-address"><x-admin.icon name="pin" /><div><p>{{ $order->delivery_address }}</p></div></div>
            <ul class="delivery-items">@foreach($order->items as $item)<li><span>{{ $item->product_name }}</span><b>× {{ $item->quantity }}</b></li>@endforeach</ul>
            <div class="delivery-actions"><form method="POST" action="{{ route('admin.deliveries.claim', $order->id) }}">@csrf<button type="submit">Авах</button></form></div>
        </article>
    @empty
        <p class="delivery-empty">Хүргэх захиалга одоогоор алга.</p>
    @endforelse
</section>

@if($deliveredToday->isNotEmpty())
<section class="delivery-section" aria-labelledby="done-title">
    <h2 id="done-title">Өнөөдөр хүргэсэн <span class="muted">{{ $deliveredToday->count() }}</span></h2>
    <ul class="delivery-done">
        @foreach($deliveredToday as $order)
            <li><strong>{{ $order->order_number }}</strong><span>{{ $order->delivery_address }}</span><time>{{ $order->delivered_at->format('H:i') }}</time></li>
        @endforeach
    </ul>
</section>
@endif
@endsection
