@extends('layouts.app')
@section('title', 'Код оруулах — NOVYTAS')
@section('content')
@php($display = preg_replace('/^\+976(\d{4})(\d{4})$/', '+976 $1 $2', $phone))
<div class="container"><x-breadcrumb :items="['Нэвтрэх' => route('login', $linking ? ['link' => 1] : []), 'Код оруулах' => null]" /></div>
<div class="container auth-layout auth-layout-single">
    <section class="auth-card" aria-labelledby="verify-title">
        <span class="eyebrow">БАТАЛГААЖУУЛАЛТ</span>
        <h1 id="verify-title">Кодоо оруулна уу</h1>
        <p class="auth-lead"><strong>{{ $display }}</strong> дугаарт 6 оронтой код илгээлээ. Код {{ \App\Services\PhoneOtpService::TTL_MINUTES }} минутын турш хүчинтэй.</p>
        @if(! app(\App\Contracts\SmsSender::class)->delivers())
            <p class="test-payment-note">Туршилтын горим: SMS илгээгдэхгүй. Код <code>storage/logs/laravel.log</code> файлд бичигдсэн.</p>
        @endif
        <form class="auth-form" method="POST" action="{{ route('login.verify.store') }}" data-lock-submit>
            @csrf
            <label for="login-code">Нэг удаагийн код</label>
            <input id="login-code" class="code-input" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="••••••" required autofocus @error('code') aria-invalid="true" @enderror>
            <button class="button button-primary" type="submit">{{ $linking ? 'Дугаар холбох' : 'Нэвтрэх' }} <x-icon name="arrow" /></button>
        </form>
        <div class="auth-actions">
            <form method="POST" action="{{ route('login.resend') }}" data-lock-submit>
                @csrf
                <button class="text-button" type="submit" data-cooldown="{{ $cooldown }}" @disabled($cooldown > 0)>Код дахин авах</button>
            </form>
            <a class="text-link" href="{{ route('login', $linking ? ['link' => 1] : []) }}">Дугаар солих</a>
        </div>
    </section>
</div>
@endsection
