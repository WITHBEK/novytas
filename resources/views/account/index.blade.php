@extends('layouts.app')
@section('title', 'Миний бүртгэл — NOVYTAS')
@section('content')
@php($phoneDisplay = $user->phone ? preg_replace('/^\+976(\d{4})(\d{4})$/', '+976 $1 $2', $user->phone) : null)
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
        <section class="account-card">
            <h2>Нэвтрэх аргууд</h2>
            <ul class="login-methods">
                <li>
                    <x-icon name="phone" />
                    <div><strong>Утас + код</strong><span>{{ $user->password ? $phoneDisplay : 'Тохируулаагүй' }}</span></div>
                    @if($user->password)<span class="tag-ok">Идэвхтэй</span>@endif
                </li>
                <li>
                    <x-icon name="globe" />
                    <div><strong>Google</strong><span>{{ $user->google_id ? ($user->email ?? 'Холбогдсон') : 'Холбоогүй' }}</span></div>
                    @if($user->google_id)<span class="tag-ok">Холбогдсон</span>@elseif($canLinkGoogle)<a class="text-link" href="{{ route('auth.google') }}">Холбох</a>@endif
                </li>
            </ul>
        </section>
        <section class="account-card" id="password">
            <h2>{{ $user->password ? 'Нэвтрэх код солих' : 'Утас, кодоор нэвтрэх' }}</h2>
            @unless($user->password)<p class="auth-lead">Google-гүйгээр утасны дугаар, 6 оронтой кодоор нэвтрэх боломжтой болно.</p>@endunless
            <form class="auth-form" method="POST" action="{{ route('account.password') }}" data-lock-submit>
                @csrf @method('PUT')
                @if($user->password)
                    <x-pin-input name="current_password" id="account-current-password" label="Одоогийн код" />
                @elseif(! $user->phone)
                    <label for="account-phone">Утасны дугаар</label>
                    <div class="phone-field"><span aria-hidden="true">+976</span><input id="account-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel-national" placeholder="9911 2233" maxlength="40" value="{{ old('phone') }}" required @error('phone') aria-invalid="true" @enderror></div>
                @endif
                <x-pin-input name="password" id="account-new-password" :label="$user->password ? 'Шинэ код' : '6 оронтой код'" autocomplete="new-password" />
                <x-pin-input name="password_confirmation" id="account-new-password-confirm" label="Кодоо давтах" autocomplete="new-password" />
                <button class="button button-outline" type="submit">Хадгалах</button>
            </form>
        </section>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-outline logout-button" type="submit">Гарах</button></form>
    </aside>
</div>
@endsection
