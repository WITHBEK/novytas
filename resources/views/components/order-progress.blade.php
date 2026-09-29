@props(['order', 'compact' => false])
@php
    use App\OrderStatus;
    $steps = [
        [OrderStatus::Pending, 'Захиалсан'],
        [OrderStatus::Confirmed, 'Баталгаажсан'],
        [OrderStatus::Processing, 'Бэлтгэж буй'],
        [OrderStatus::Shipped, 'Хүргэлтэд гарсан'],
        [OrderStatus::Delivered, 'Хүргэгдсэн'],
    ];
    $current = collect($steps)->search(fn ($step) => $step[0] === $order->order_status);
@endphp
{{-- Delivery progress, driven by the order status staff set in the admin. --}}
@if($order->order_status === OrderStatus::Cancelled)
    <p {{ $attributes->class(['order-progress-cancelled', 'compact' => $compact]) }} role="status"><x-icon name="close" />Захиалга цуцлагдсан</p>
@else
    <ol {{ $attributes->class(['order-progress', 'compact' => $compact]) }} aria-label="Хүргэлтийн явц: {{ $steps[$current][1] ?? '' }}">
        @foreach($steps as $index => [$status, $label])
            <li @class(['done' => $index < $current, 'current' => $index === $current]) @if($index === $current) aria-current="step" @endif>
                <span class="op-dot" aria-hidden="true">@if($index < $current)<x-icon name="check" />@endif</span>
                <span @class(['op-label', 'sr-only' => $compact])>{{ $label }}</span>
            </li>
        @endforeach
    </ol>
@endif
