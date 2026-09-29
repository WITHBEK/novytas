@extends('layouts.app')
@section('title', 'Миний бүртгэл — NOVYTAS')
@section('content')
<div class="page-heading"><div class="container"><x-breadcrumb :items="['Миний бүртгэл' => null]" /><span class="eyebrow">МИНИЙ БҮРТГЭЛ</span><h1>Сайн байна уу{{ $user->name ? ', '.$user->name : '' }}!</h1><p>Захиалгынхаа түүх, төлбөрийн төлөв болон бүртгэлийн мэдээллээ эндээс харна.</p></div></div>
<div class="container section account-layout">
    <section aria-labelledby="orders-title">
        <div class="section-heading"><div><h2 id="orders-title">Миний захиалгууд</h2></div><a class="text-link" href="{{ route('products.index') }}">Бүтээгдэхүүн үзэх <x-icon name="arrow" /></a></div>
        @if($orders->isEmpty())
            <x-empty-state title="Одоогоор захиалга алга" text="Нэвтэрсэн үедээ хийсэн захиалгууд энд харагдана." :href="route('products.index')" label="Бүтээгдэхүүн үзэх" />
        @else
            <div class="account-orders">
                @foreach($orders as $order)
                    @php($status = \App\PaymentStatus::tryFrom($order->payment_status))
                    <a class="account-order" href="{{ $order->isPaid() ? route('orders.success', $order->order_number) : route('payment.show', $order->order_number) }}">
                        <div class="account-order-main"><strong>{{ $order->order_number }}</strong><span>{{ $order->created_at->format('Y.m.d H:i') }} · {{ $order->items_count }} төрлийн бараа</span></div>
                        <div class="account-order-status"><span class="status-badge" data-status="{{ $order->payment_status }}">{{ $status?->label() ?? $order->payment_status }}</span><span>{{ $order->order_status->label() }}</span></div>
                        <x-price :amount="$order->total_amount" />
                        <x-icon name="arrow" />
                        <x-order-progress :order="$order" compact class="account-order-progress" />
                    </a>
                @endforeach
            </div>
            {{ $orders->links() }}
        @endif
    </section>

    <aside class="account-side" aria-label="Бүртгэлийн мэдээлэл">
        <section class="account-card">
            <h2>Миний мэдээлэл</h2>
            <form class="auth-form" method="POST" action="{{ route('account.update') }}" data-lock-submit>
                @csrf @method('PATCH')
                <label for="account-name">Овог нэр</label>
                <input id="account-name" name="name" type="text" autocomplete="name" maxlength="150" value="{{ old('name', $user->name) }}" required @error('name') aria-invalid="true" @enderror>
                <button class="button button-outline" type="submit">Хадгалах</button>
            </form>
        </section>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-outline logout-button" type="submit">Гарах</button></form>
    </aside>
</div>
@endsection
