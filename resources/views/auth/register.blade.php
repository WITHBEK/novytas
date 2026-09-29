@extends('layouts.app')
@section('title', 'Бүртгүүлэх — NOVYTAS')
@section('content')
<div class="container"><x-breadcrumb :items="['Бүртгүүлэх' => null]" /></div>
<div class="container auth-layout auth-layout-single">
    <section class="auth-card" aria-labelledby="register-title">
        <span class="eyebrow">ХЭРЭГЛЭГЧ</span>
        <h1 id="register-title">Бүртгүүлэх</h1>
        @if($googleEnabled)
            <x-google-button label="Google-ээр бүртгүүлэх" />
            <div class="auth-divider"><span>эсвэл утасны дугаараар</span></div>
        @endif
        <form class="auth-form" method="POST" action="{{ route('register.store') }}" data-lock-submit>
            @csrf
            <label for="register-name">Овог нэр</label>
            <input id="register-name" name="name" type="text" autocomplete="name" maxlength="150" value="{{ old('name') }}" required @error('name') aria-invalid="true" @enderror>
            <label for="register-phone">Утасны дугаар</label>
            <div class="phone-field"><span aria-hidden="true">+976</span><input id="register-phone" name="phone" type="tel" inputmode="tel" autocomplete="username" placeholder="9911 2233" maxlength="40" value="{{ old('phone') }}" required @error('phone') aria-invalid="true" @enderror></div>
            <x-pin-input name="password" id="register-password" label="6 оронтой код сонгох" autocomplete="new-password" hint="Нэвтрэхдээ энэ кодыг ашиглана. 123456, 111111 гэх мэт амархан код болохгүй." />
            <x-pin-input name="password_confirmation" id="register-password-confirm" label="Кодоо давтах" autocomplete="new-password" />
            <button class="button button-primary" type="submit">Бүртгүүлэх <x-icon name="arrow" /></button>
        </form>
        <p class="auth-note">Бүртгэлтэй юу? <a href="{{ route('login', request()->only('next')) }}">Нэвтрэх</a></p>
    </section>
</div>
@endsection
