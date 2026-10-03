@extends('delivery.layout')
@section('title', 'Хүргэлт')
@section('content')
@php
    $mapUrl = fn ($address) => 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $address.', Улаанбаатар']);
    $phoneText = fn ($phone) => preg_replace('/^\+976(\d{4})(\d{4})$/', '$1 $2', $phone);
    $onRoad = $mine->where('order_status', \App\OrderStatus::Shipped)->count();
    $hour = (int) now()->format('G');
@endphp

<div class="courier-hello">
    <div>
        <p class="courier-date">{{ now()->locale('mn')->translatedFormat('Y.m.d, l') }}</p>
        <h1>{{ $hour < 12 ? 'Өглөөний мэнд' : ($hour < 18 ? 'Сайн байна уу' : 'Оройн мэнд') }}, {{ auth('courier')->user()->name }}</h1>
    </div>
</div>

<section class="courier-stats" aria-label="Өнөөдрийн тойм">
    <a class="courier-stat is-mine" href="#mine-title"><span>Миний хүргэлт</span><strong>{{ $mine->count() }}</strong><small>{{ $onRoad }} нь замдаа</small></a>
    <a class="courier-stat is-pool" href="#pool-title"><span>Авах боломжтой</span><strong>{{ $available->count() }}</strong><small>хүлээгдэж буй</small></a>
    <a class="courier-stat is-done" href="#done-title"><span>Өнөөдөр хүргэсэн</span><strong>{{ $deliveredToday->count() }}</strong><small>захиалга</small></a>
    <div class="courier-stat is-month"><span>Энэ сард</span><strong>{{ $deliveredThisMonth }}</strong><small>хүргэсэн</small></div>
</section>

<section class="courier-section" aria-labelledby="mine-title">
    <div class="courier-section-head"><h2 id="mine-title">Миний хүргэлтүүд</h2><span class="courier-count">{{ $mine->count() }}</span></div>
    @forelse($mine as $order)
        @php($out = $order->order_status === \App\OrderStatus::Shipped)
        <article @class(['courier-card', 'is-out' => $out])>
            <header class="courier-card-head">
                <strong>{{ $order->order_number }}</strong>
                <span @class(['badge', 'info' => $out, 'pending' => ! $out])>{{ $out ? 'Хүргэлтэд гарсан' : 'Авсан' }}</span>
            </header>
            <p class="courier-address"><x-admin.icon name="pin" />{{ $order->delivery_address }}</p>
            <ul class="courier-items">@foreach($order->items as $item)<li><span>{{ $item->product_name }}</span><b>× {{ $item->quantity }}</b></li>@endforeach</ul>
            <div class="courier-links">
                <a class="button secondary" href="tel:{{ $order->phone }}"><x-admin.icon name="phone" />{{ $phoneText($order->phone) }}</a>
                <a class="button secondary" href="{{ $mapUrl($order->delivery_address) }}" target="_blank" rel="noopener"><x-admin.icon name="pin" />Газрын зураг</a>
            </div>
            <div class="courier-actions">
                @if($out)
                    <form method="POST" action="{{ route('delivery.deliver', $order->id) }}" data-confirm="{{ $order->order_number }} захиалгыг хүлээлгэн өгсөн үү?" data-confirm-label="Хүргэсэн">@csrf<button type="submit" class="courier-primary">✓ Хүргэсэн</button></form>
                @else
                    <form method="POST" action="{{ route('delivery.ship', $order->id) }}">@csrf<button type="submit" class="courier-primary">Хүргэлтэд гарлаа</button></form>
                    <form method="POST" action="{{ route('delivery.release', $order->id) }}" data-confirm="Захиалгыг буцааж бусад хүргэгчид шилжүүлэх үү?" data-confirm-label="Буцаах">@csrf<button type="submit" class="secondary">Буцаах</button></form>
                @endif
            </div>
        </article>
    @empty
        <p class="courier-empty">Танд одоогоор хүргэх захиалга алга. Доорх жагсаалтаас захиалга аваарай.</p>
    @endforelse
</section>

<section class="courier-section" aria-labelledby="pool-title">
    <div class="courier-section-head"><h2 id="pool-title">Авах боломжтой захиалгууд</h2><span class="courier-count">{{ $available->count() }}</span></div>
    @forelse($available as $order)
        <article class="courier-card is-pool">
            <header class="courier-card-head"><strong>{{ $order->order_number }}</strong></header>
            <p class="courier-address"><x-admin.icon name="pin" />{{ $order->delivery_address }}</p>
            <ul class="courier-items">@foreach($order->items as $item)<li><span>{{ $item->product_name }}</span><b>× {{ $item->quantity }}</b></li>@endforeach</ul>
            <div class="courier-actions"><form method="POST" action="{{ route('delivery.claim', $order->id) }}">@csrf<button type="submit" class="courier-primary">Авах</button></form></div>
        </article>
    @empty
        <p class="courier-empty">Хүргэх захиалга одоогоор алга.</p>
    @endforelse
</section>

<section class="courier-section" aria-labelledby="done-title">
    <div class="courier-section-head"><h2 id="done-title">Өнөөдөр хүргэсэн</h2><span class="courier-count">{{ $deliveredToday->count() }}</span></div>
    @forelse($deliveredToday as $order)
        <div class="courier-done">
            <span class="courier-done-time">{{ $order->delivered_at->format('H:i') }}</span>
            <div><strong>{{ $order->order_number }}</strong><p>{{ $order->delivery_address }}</p></div>
        </div>
    @empty
        <p class="courier-empty">Өнөөдөр хүргэсэн захиалга алга.</p>
    @endforelse
</section>
@endsection
