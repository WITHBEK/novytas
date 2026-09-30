@extends('delivery.layout')
@section('title', 'Нэвтрэх')
@section('content')
<section class="login-card panel">
    <div class="login-mark" aria-hidden="true">N</div><span class="eyebrow">NOVYTAS ХҮРГЭЛТ</span><h1>Хүргэгч нэвтрэх</h1><p class="muted">Админаас авсан нэвтрэх нэр, нууц үгээ оруулна уу.</p>
    <form method="POST" action="{{ route('delivery.login.store') }}" class="stack">@csrf
        <x-admin.field name="username" label="Нэвтрэх нэр" required autocomplete="username" maxlength="100" autofocus />
        <x-admin.field name="password" label="Нууц үг" type="password" required autocomplete="current-password" maxlength="1024" />
        <button type="submit">Нэвтрэх</button>
    </form>
</section>
@endsection
