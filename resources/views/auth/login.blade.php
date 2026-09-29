@extends('layouts.app')
@section('title', ($linking ? 'Утас холбох' : 'Нэвтрэх').' — NOVYTAS')
@section('content')
<div class="container"><x-breadcrumb :items="[($linking ? 'Утас холбох' : 'Нэвтрэх') => null]" /></div>
<div class="container auth-layout">
    <section class="auth-card" aria-labelledby="auth-title">
        <span class="eyebrow">{{ $linking ? 'МИНИЙ БҮРТГЭЛ' : 'ХЭРЭГЛЭГЧ' }}</span>
        <h1 id="auth-title">{{ $linking ? 'Утасны дугаараа холбох' : 'Нэвтрэх' }}</h1>
        <p class="auth-lead">{{ $linking ? 'Дугаартаа ирэх кодоор баталгаажуулснаар дараа нь утсаараа ч нэвтрэх боломжтой болно.' : 'Бүртгэл үүсгэх шаардлагагүй. Анх удаа нэвтрэхэд бүртгэл автоматаар үүснэ.' }}</p>

        @if($phoneEnabled)
            <form class="auth-form" method="POST" action="{{ route('login.phone') }}" data-lock-submit>
                @csrf
                <label for="login-phone">Утасны дугаар</label>
                <div class="phone-field"><span aria-hidden="true">+976</span><input id="login-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel-national" placeholder="9911 2233" maxlength="40" value="{{ old('phone') }}" required @error('phone') aria-invalid="true" @enderror></div>
                <button class="button button-primary" type="submit">Код авах <x-icon name="arrow" /></button>
            </form>
        @endif

        @if($phoneEnabled && $googleEnabled && ! $linking)<div class="auth-divider"><span>эсвэл</span></div>@endif

        @if($googleEnabled && ! $linking)
            <a class="google-button" href="{{ route('auth.google', request()->only('next')) }}">
                <svg viewBox="0 0 48 48" aria-hidden="true" width="20" height="20"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
                Google-ээр нэвтрэх
            </a>
        @endif

        @if(! $phoneEnabled && ! ($googleEnabled && ! $linking))
            <p class="notice" role="status">Нэвтрэх үйлчилгээ түр ажиллахгүй байна. Бүртгэлгүйгээр захиалах боломжтой.</p>
        @endif

        @if($linking)
            <a class="text-link" href="{{ route('account') }}">Бүртгэл рүү буцах</a>
        @else
            <p class="auth-note">Нэвтрэхгүйгээр ч <a href="{{ route('cart.index') }}">захиалах</a> боломжтой.</p>
        @endif
    </section>

    @unless($linking)
        <aside class="auth-benefits" aria-label="Нэвтэрсний давуу тал">
            <h2>Нэвтэрвэл</h2>
            <ul>
                <li><x-icon name="document" /><div><strong>Захиалгын түүх</strong><span>Бүх захиалга, төлбөрийн төлөвөө нэг дороос харна.</span></div></li>
                <li><x-icon name="check" /><div><strong>Хурдан захиалга</strong><span>Нэр, утас, хаяг тань автоматаар бөглөгдөнө.</span></div></li>
                <li><x-icon name="shield" /><div><strong>Аюулгүй</strong><span>Нууц үг шаардлагагүй. Нэг удаагийн кодоор эсвэл Google-ээр нэвтэрнэ.</span></div></li>
            </ul>
        </aside>
    @endunless
</div>
@endsection
