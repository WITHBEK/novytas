@extends('layouts.app')
@section('title', 'Захиалга баталгаажлаа — NOVYTAS')
@section('content')
<div class="container confirmation-container">
    <x-breadcrumb :items="['Захиалга'=>null]" />
    <section class="confirmation-heading"><span class="eyebrow">ТӨЛБӨР БАТАЛГААЖЛАА</span><h1>Захиалга амжилттай</h1><p>Захиалгын дугаар: <strong>{{ $order->order_number }}</strong></p>@if($order->attention_reason)<p class="notice" role="status">Таны төлбөр амжилттай орсон. Гэвч захиалгыг биелүүлэхэд нөөцийн асуудал гарсан тул манай ажилтан тантай удахгүй холбогдож, бараа нөхөх эсвэл мөнгийг буцаан олгоно.</p>@endif</section>
    <section class="delivery-status" aria-labelledby="delivery-title">
        <div class="delivery-status-head"><h2 id="delivery-title">Хүргэлтийн явц</h2><span class="muted">Сүүлд шинэчлэгдсэн: {{ $order->updated_at->format('Y.m.d H:i') }}</span></div>
        <x-order-progress :order="$order" />
    </section>
    <div class="checkout-layout">
        <section class="checkout-form">
            <h2>Хүргэлтийн мэдээлэл</h2><dl class="confirmation-details">
                <dt>Овог нэр</dt><dd>{{ $order->customer_name }}</dd><dt>Утас</dt><dd>{{ $order->phone }}</dd>
                <dt>Хүргэлтийн хаяг</dt><dd>{{ $order->delivery_address }}</dd>
                @if($order->note)<dt>Тайлбар</dt><dd>{{ $order->note }}</dd>@endif
                <dt>Төлбөр</dt><dd><span class="status-badge" data-status="{{ $order->payment_status }}">{{ \App\PaymentStatus::from($order->payment_status)->label() }}</span></dd>
                <dt>Захиалгын төлөв</dt><dd>{{ $order->order_status->label() }}</dd>
                <dt>Төлсөн огноо</dt><dd>{{ $order->paid_at?->format('Y-m-d H:i') }}</dd>
            </dl>
            <h2>Захиалсан бүтээгдэхүүн</h2>
            <div class="confirmation-items">
            @foreach($order->items as $item)<article><h3>{{ $item->product_name }}</h3><p>{{ $item->quantity }} ширхэг × {{ number_format($item->unit_price) }} ₮</p><x-price :amount="$item->subtotal" /></article>@endforeach
            </div>
        </section>
        <aside class="order-summary"><span class="eyebrow">ТӨЛБӨРИЙН ДҮН</span><h2>Захиалгын дүн</h2>
            <div><span>Бүтээгдэхүүн</span><x-price :amount="$order->subtotal" /></div><div><span>Хүргэлт</span><x-price :amount="$order->delivery_fee" /></div>
            <div class="summary-total"><strong>Нийт</strong><x-price :amount="$order->total_amount" /></div>
            <a class="button button-primary" href="{{ route('products.index') }}">Бүтээгдэхүүн үзэх</a>
        </aside>
    </div>
</div>
@endsection
