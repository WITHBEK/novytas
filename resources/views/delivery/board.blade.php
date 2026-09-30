@extends('delivery.layout')
@section('title', 'Хүргэлт')
@section('content')
@php
    $mapUrl = fn ($address) => 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $address.', Улаанбаатар']);
    $phoneText = fn ($phone) => preg_replace('/^\+976(\d{4})(\d{4})$/', '$1 $2', $phone);
@endphp

<section class="sheet-block" aria-labelledby="mine-title">
    <h2 id="mine-title">Миний хүргэлтүүд <span class="sheet-count">{{ $mine->count() }}</span></h2>
    <x-sheet :columns="['Захиалга', 'Хаяг', 'Утас', 'Бараа', 'Төлөв', 'Үйлдэл']" empty="Танд одоогоор хүргэх захиалга алга. Доорх хүснэгтээс захиалга аваарай." :rows="$mine->count()">
        @foreach($mine as $order)
            @php($out = $order->order_status === \App\OrderStatus::Shipped)
            <tr @class(['is-out' => $out])>
                <th scope="row" class="sheet-rownum">{{ $loop->iteration }}</th>
                <td class="nowrap"><strong>{{ $order->order_number }}</strong></td>
                <td class="sheet-wide">{{ $order->delivery_address }}<a class="sheet-link" href="{{ $mapUrl($order->delivery_address) }}" target="_blank" rel="noopener">Газрын зураг ↗</a></td>
                <td class="nowrap"><a class="sheet-call" href="tel:{{ $order->phone }}"><x-admin.icon name="phone" />{{ $phoneText($order->phone) }}</a></td>
                <td>@foreach($order->items as $item)<div class="sheet-item"><span>{{ $item->product_name }}</span><b>× {{ $item->quantity }}</b></div>@endforeach</td>
                <td class="nowrap"><span @class(['badge', 'info' => $out, 'pending' => ! $out])>{{ $out ? 'Хүргэлтэд гарсан' : 'Авсан' }}</span></td>
                <td class="sheet-actions">
                    @if($out)
                        <form method="POST" action="{{ route('delivery.deliver', $order->id) }}" data-confirm="{{ $order->order_number }} захиалгыг хүлээлгэн өгсөн үү?" data-confirm-label="Хүргэсэн">@csrf<button type="submit" class="small">✓ Хүргэсэн</button></form>
                    @else
                        <form method="POST" action="{{ route('delivery.ship', $order->id) }}">@csrf<button type="submit" class="small">Хүргэлтэд гарлаа</button></form>
                        <form method="POST" action="{{ route('delivery.release', $order->id) }}" data-confirm="Захиалгыг буцааж бусад хүргэгчид шилжүүлэх үү?" data-confirm-label="Буцаах">@csrf<button type="submit" class="small secondary">Буцаах</button></form>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-sheet>
</section>

<section class="sheet-block" aria-labelledby="pool-title">
    <h2 id="pool-title">Хүлээгдэж буй захиалгууд <span class="sheet-count">{{ $available->count() }}</span></h2>
    <x-sheet :columns="['Захиалга', 'Хаяг', 'Бараа', 'Үйлдэл']" empty="Хүргэх захиалга одоогоор алга." :rows="$available->count()">
        @foreach($available as $order)
            <tr>
                <th scope="row" class="sheet-rownum">{{ $loop->iteration }}</th>
                <td class="nowrap"><strong>{{ $order->order_number }}</strong></td>
                <td class="sheet-wide">{{ $order->delivery_address }}</td>
                <td>@foreach($order->items as $item)<div class="sheet-item"><span>{{ $item->product_name }}</span><b>× {{ $item->quantity }}</b></div>@endforeach</td>
                <td class="sheet-actions"><form method="POST" action="{{ route('delivery.claim', $order->id) }}">@csrf<button type="submit" class="small">Авах</button></form></td>
            </tr>
        @endforeach
    </x-sheet>
</section>

<section class="sheet-block" aria-labelledby="done-title">
    <h2 id="done-title">Өнөөдөр хүргэсэн <span class="sheet-count">{{ $deliveredToday->count() }}</span></h2>
    <x-sheet :columns="['Захиалга', 'Хаяг', 'Бараа', 'Хүргэсэн']" empty="Өнөөдөр хүргэсэн захиалга алга." :rows="$deliveredToday->count()">
        @foreach($deliveredToday as $order)
            <tr>
                <th scope="row" class="sheet-rownum">{{ $loop->iteration }}</th>
                <td class="nowrap"><strong>{{ $order->order_number }}</strong></td>
                <td class="sheet-wide">{{ $order->delivery_address }}</td>
                <td>@foreach($order->items as $item)<div class="sheet-item"><span>{{ $item->product_name }}</span><b>× {{ $item->quantity }}</b></div>@endforeach</td>
                <td class="nowrap num">{{ $order->delivered_at->format('H:i') }}</td>
            </tr>
        @endforeach
    </x-sheet>
</section>
@endsection
