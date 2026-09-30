@extends('admin.layouts.app')
@section('title', 'Хүргэлт')
@section('title_count', $counts['confirm'])
@section('content')
<nav class="sheet-tabs" aria-label="Хүргэлтийн шүүлтүүр">
    @foreach(\App\Http\Controllers\Admin\DeliveryController::VIEWS as $key => $label)
        <a href="{{ route('admin.deliveries.index', ['view' => $key]) }}" @class(['active' => $view === $key]) @if($view === $key) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$key] }}</span></a>
    @endforeach
</nav>
<x-sheet :columns="['Захиалга', 'Хаяг', 'Хүлээн авагч', 'Бараа', 'Хүргэгч', 'Төлөв', 'Авсан', 'Гарсан', 'Хүргэсэн', 'Баталгаажуулалт']" :rows="$orders->count()"
    :empty="match ($view) { 'confirm' => 'Баталгаажуулах хүргэлт алга.', 'active' => 'Одоо хүргэж буй захиалга алга.', 'waiting' => 'Хүргэгч хүлээж буй захиалга алга.', default => 'Баталгаажсан хүргэлт алга.' }">
    @foreach($orders as $order)
        <tr>
            <th scope="row" class="sheet-rownum">{{ $orders->firstItem() + $loop->index }}</th>
            <td class="nowrap"><a href="{{ route('admin.orders.show', $order->id) }}"><strong>{{ $order->order_number }}</strong></a></td>
            <td class="sheet-wide">{{ $order->delivery_address }}</td>
            <td class="nowrap">{{ $order->customer_name }}<small>{{ $order->phone }}</small></td>
            <td>@foreach($order->items as $item)<div class="sheet-item"><span>{{ $item->product_name }}</span><b>× {{ $item->quantity }}</b></div>@endforeach</td>
            <td class="nowrap">{{ $order->courier?->name ?? '—' }}</td>
            <td class="nowrap"><x-admin.status :value="$order->order_status" /></td>
            <td class="nowrap num">{{ $order->claimed_at?->format('m.d H:i') ?? '—' }}</td>
            <td class="nowrap num">{{ $order->shipped_at?->format('m.d H:i') ?? '—' }}</td>
            <td class="nowrap num">{{ $order->delivered_at?->format('m.d H:i') ?? '—' }}</td>
            <td class="sheet-actions">
                @if($order->delivery_confirmed_at)
                    <span class="badge good">✓ {{ $order->deliveryConfirmer?->name ?? 'Баталгаажсан' }}</span><small>{{ $order->delivery_confirmed_at->format('m.d H:i') }}</small>
                @elseif($order->order_status === \App\OrderStatus::Delivered)
                    <form method="POST" action="{{ route('admin.deliveries.confirm', $order->id) }}" data-confirm="{{ $order->order_number }} хүргэлтийг баталгаажуулах уу?" data-confirm-label="Баталгаажуулах">@csrf<button type="submit" class="small">Баталгаажуулах</button></form>
                @else
                    <span class="muted">—</span>
                @endif
            </td>
        </tr>
    @endforeach
</x-sheet>
<x-admin.pagination :items="$orders" />
@endsection
