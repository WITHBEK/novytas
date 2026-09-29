@extends('layouts.app')
@section('title', 'Нэвтрэх — NOVYTAS')
@section('content')
<div class="container"><x-breadcrumb :items="['Нэвтрэх' => null]" /></div>
<div class="container auth-layout">
    <section class="auth-card" aria-labelledby="auth-title">
        <span class="eyebrow">ХЭРЭГЛЭГЧ</span>
        <h1 id="auth-title">Нэвтрэх</h1>
        @if(str_contains((string) session('url.intended'), '/checkout'))<p class="notice" role="status">Захиалга хийхийн тулд нэвтэрнэ үү. Бүртгэлгүй бол нэг минутад бүртгүүлнэ.</p>@endif
        <form class="auth-form" method="POST" action="{{ route('login.store') }}" data-lock-submit>
            @csrf
            <label for="login-phone">Утасны дугаар</label>
            <div class="phone-field"><span aria-hidden="true">+976</span><input id="login-phone" name="phone" type="tel" inputmode="tel" autocomplete="username" placeholder="9911 2233" maxlength="40" value="{{ old('phone') }}" required @error('phone') aria-invalid="true" @enderror></div>
            <x-pin-input name="password" id="login-password" label="6 оронтой код" />
            <button class="button button-primary" type="submit">Нэвтрэх <x-icon name="arrow" /></button>
        </form>
        @if($googleEnabled)
            <div class="auth-divider"><span>эсвэл</span></div>
            <x-google-button />
        @endif
        <p class="auth-note">Бүртгэлгүй юу? <a href="{{ route('register', request()->only('next')) }}">Бүртгүүлэх</a></p>
        <p class="auth-note">Кодоо мартсан бол <a href="{{ route('contact') }}">бидэнтэй холбогдоно</a> уу.</p>
    </section>
    <aside class="auth-benefits" aria-label="Нэвтэрсний давуу тал">
        <h2>Нэвтэрвэл</h2>
        <ul>
            <li><x-icon name="document" /><div><strong>Захиалгын түүх</strong><span>Бүх захиалга, төлбөрийн төлөвөө нэг дороос харна.</span></div></li>
            <li><x-icon name="check" /><div><strong>Хурдан захиалга</strong><span>Нэр, утас, хаяг тань автоматаар бөглөгдөнө.</span></div></li>
            <li><x-icon name="shield" /><div><strong>Аль ч төхөөрөмжөөс</strong><span>Утас, компьютер аль алинаас захиалгаа хянана.</span></div></li>
        </ul>
    </aside>
</div>
@endsection
