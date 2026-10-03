@extends('delivery.layout')
@section('title', 'Хүргэлт')
@section('content')
@php
    $mapUrl = fn ($address) => 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $address.', Улаанбаатар']);
    $phoneText = fn ($phone) => preg_replace('/^\+976(\d{4})(\d{4})$/', '$1 $2', $phone);
    // "12 мин", "1 цаг 5 мин": short elapsed time for phone screens.
    $since = function ($time) { if (! $time) { return '—'; } $m = max(0, (int) $time->diffInMinutes(now())); return $m < 60 ? $m.' мин' : intdiv($m, 60).' цаг'.($m % 60 ? ' '.($m % 60).' мин' : ''); };
    $onRoad = $mine->where('order_status', \App\OrderStatus::Shipped)->count();
    $doneToday = $deliveredToday->count();
    $planned = $doneToday + $mine->count();
    $progress = $planned > 0 ? (int) round($doneToday / $planned * 100) : 0;
    $hour = (int) now()->format('G');
    $weekMax = max(1, $week->max('count'));
    $firstName = \Illuminate\Support\Str::of(auth('courier')->user()->name)->explode(' ')->first();
    $openTab = $mine->isNotEmpty() ? 'mine' : ($available->isNotEmpty() ? 'pool' : 'done');
@endphp

<section class="courier-hero" aria-label="Өнөөдрийн тойм">
    <div class="courier-hero-text">
        <p class="courier-date">{{ now()->locale('mn')->translatedFormat('Y.m.d, l') }}</p>
        <h1>{{ $hour < 12 ? 'Өглөөний мэнд' : ($hour < 18 ? 'Сайн байна уу' : 'Оройн мэнд') }}, {{ $firstName }}</h1>
        <p class="courier-hero-sub">
            @if($mine->isNotEmpty()){{ $mine->count() }} хүргэлт хүлээгдэж байна{{ $onRoad ? ', '.$onRoad.' нь замдаа' : '' }}.
            @elseif($available->isNotEmpty())Танд {{ $available->count() }} шинэ захиалга авах боломжтой.
            @else Одоогоор шинэ захиалга алга. Амжилт хүсье!@endif
        </p>
    </div>
    <div class="courier-ring" role="img" aria-label="Өнөөдрийн явц {{ $progress }} хувь: {{ $doneToday }} хүргэсэн, нийт {{ $planned }}">
        <svg viewBox="0 0 120 120" aria-hidden="true">
            <circle class="courier-ring-track" cx="60" cy="60" r="50" />
            <circle class="courier-ring-value" cx="60" cy="60" r="50" pathLength="100" stroke-dasharray="{{ $progress }} 100" />
        </svg>
        <div><strong>{{ $doneToday }}/{{ $planned }}</strong><span>өнөөдөр</span></div>
    </div>
    <div class="courier-week" aria-label="Сүүлийн 7 хоногийн хүргэлт">
        <p>Сүүлийн 7 хоног</p>
        <ol>
            @foreach($week as $day)
                <li @class(['is-today' => $day['today']]) title="{{ $day['count'] }} хүргэлт">
                    <b>{{ $day['count'] ?: '' }}</b>
                    <span class="courier-bar" style="--h: {{ max(6, (int) round($day['count'] / $weekMax * 100)) }}%"></span>
                    <small>{{ $day['label'] }}</small>
                </li>
            @endforeach
        </ol>
    </div>
</section>

<section class="courier-stats" aria-label="Тоон үзүүлэлт">
    <div class="courier-stat is-mine"><span class="courier-stat-icon"><x-admin.icon name="truck" /></span><div><span>Миний хүргэлт</span><strong>{{ $mine->count() }}</strong><small>{{ $onRoad ? $onRoad.' нь замдаа' : 'хүргэх захиалга' }}</small></div></div>
    <div class="courier-stat is-pool"><span class="courier-stat-icon"><x-admin.icon name="box" /></span><div><span>Авах боломжтой</span><strong>{{ $available->count() }}</strong><small>хүлээгдэж буй</small></div></div>
    <div class="courier-stat is-done"><span class="courier-stat-icon"><x-admin.icon name="check" /></span><div><span>Өнөөдөр хүргэсэн</span><strong>{{ $doneToday }}</strong><small>захиалга</small></div></div>
    <div class="courier-stat is-month"><span class="courier-stat-icon"><x-admin.icon name="clock" /></span><div><span>Энэ сард</span><strong>{{ $deliveredThisMonth }}</strong><small>хүргэсэн</small></div></div>
</section>

<div class="courier-tabs" role="tablist" aria-label="Захиалгууд" data-courier-tabs data-default="{{ $openTab }}">
    <button type="button" role="tab" id="tab-mine" aria-controls="panel-mine" data-tab="mine">Миний хүргэлт <span>{{ $mine->count() }}</span></button>
    <button type="button" role="tab" id="tab-pool" aria-controls="panel-pool" data-tab="pool">Авах боломжтой <span>{{ $available->count() }}</span></button>
    <button type="button" role="tab" id="tab-done" aria-controls="panel-done" data-tab="done">Хүргэсэн <span>{{ $doneToday }}</span></button>
</div>

<section class="courier-panel" id="panel-mine" role="tabpanel" aria-labelledby="tab-mine">
    <h2 class="courier-panel-title">Миний хүргэлтүүд</h2>
    <div class="courier-grid">
    @forelse($mine as $order)
        @php($out = $order->order_status === \App\OrderStatus::Shipped)
        <article @class(['courier-card', 'is-out' => $out])>
            <header class="courier-card-head">
                <div><strong>{{ $order->order_number }}</strong><small>{{ $out ? 'Замд '.$since($order->shipped_at).' явж байна' : $since($order->claimed_at).' өмнө авсан' }}</small></div>
                <span @class(['badge', 'info' => $out, 'pending' => ! $out])>{{ $out ? 'Замдаа' : 'Авсан' }}</span>
            </header>
            <ol class="courier-steps" aria-label="Явц">
                <li class="is-done">Авсан</li>
                <li @class(['is-done' => $out, 'is-current' => ! $out])>Замдаа</li>
                <li @class(['is-current' => $out])>Хүргэсэн</li>
            </ol>
            <p class="courier-address"><x-admin.icon name="pin" />{{ $order->delivery_address }}</p>
            <ul class="courier-items">@foreach($order->items as $item)<li><span>{{ $item->product_name }}</span><b>× {{ $item->quantity }}</b></li>@endforeach</ul>
            <div class="courier-links">
                <a class="button secondary" href="tel:{{ $order->phone }}"><x-admin.icon name="phone" />{{ $phoneText($order->phone) }}</a>
                <a class="button secondary" href="{{ $mapUrl($order->delivery_address) }}" target="_blank" rel="noopener"><x-admin.icon name="pin" />Газрын зураг</a>
            </div>
            <div class="courier-actions">
                @if($out)
                    <form method="POST" action="{{ route('delivery.deliver', $order->id) }}" data-confirm="{{ $order->order_number }} захиалгыг хүлээлгэн өгсөн үү?" data-confirm-label="Хүргэсэн">@csrf<button type="submit" class="courier-primary is-success">✓ Хүргэсэн</button></form>
                @else
                    <form method="POST" action="{{ route('delivery.ship', $order->id) }}">@csrf<button type="submit" class="courier-primary"><x-admin.icon name="truck" />Хүргэлтэд гарлаа</button></form>
                    <form method="POST" action="{{ route('delivery.release', $order->id) }}" data-confirm="Захиалгыг буцааж бусад хүргэгчид шилжүүлэх үү?" data-confirm-label="Буцаах">@csrf<button type="submit" class="secondary">Буцаах</button></form>
                @endif
            </div>
        </article>
    @empty
        <div class="courier-empty"><x-admin.icon name="truck" /><strong>Танд хүргэх захиалга алга</strong><p>"Авах боломжтой" хэсгээс захиалга аваарай.</p></div>
    @endforelse
    </div>
</section>

<section class="courier-panel" id="panel-pool" role="tabpanel" aria-labelledby="tab-pool">
    <h2 class="courier-panel-title">Авах боломжтой захиалгууд</h2>
    <div class="courier-grid">
    @forelse($available as $order)
        <article class="courier-card is-pool">
            <header class="courier-card-head">
                <div><strong>{{ $order->order_number }}</strong><small>{{ $since($order->paid_at) }} өмнө төлөгдсөн</small></div>
                <span class="badge">{{ $order->items->sum('quantity') }} ширхэг</span>
            </header>
            <p class="courier-address"><x-admin.icon name="pin" />{{ $order->delivery_address }}</p>
            <ul class="courier-items">@foreach($order->items as $item)<li><span>{{ $item->product_name }}</span><b>× {{ $item->quantity }}</b></li>@endforeach</ul>
            <div class="courier-actions"><form method="POST" action="{{ route('delivery.claim', $order->id) }}">@csrf<button type="submit" class="courier-primary">Авах</button></form></div>
        </article>
    @empty
        <div class="courier-empty"><x-admin.icon name="box" /><strong>Шинэ захиалга алга</strong><p>Шинэ захиалга ирэхэд энэ хуудас өөрөө шинэчлэгдэнэ.</p></div>
    @endforelse
    </div>
</section>

<section class="courier-panel" id="panel-done" role="tabpanel" aria-labelledby="tab-done">
    <h2 class="courier-panel-title">Өнөөдөр хүргэсэн</h2>
    @forelse($deliveredToday as $order)
        <div class="courier-done">
            <span class="courier-done-dot" aria-hidden="true"><x-admin.icon name="check" /></span>
            <div><strong>{{ $order->order_number }}</strong><p>{{ $order->delivery_address }}</p></div>
            <time datetime="{{ $order->delivered_at->toIso8601String() }}">{{ $order->delivered_at->format('H:i') }}</time>
        </div>
    @empty
        <div class="courier-empty"><x-admin.icon name="check" /><strong>Өнөөдөр хүргэсэн захиалга алга</strong><p>Хүргэсэн захиалгууд энд цагийн хамт харагдана.</p></div>
    @endforelse
</section>

<p class="courier-refresh" data-courier-refresh>Хуудас минут тутам автоматаар шинэчлэгдэнэ.</p>
@endsection
