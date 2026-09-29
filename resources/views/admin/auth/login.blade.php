@extends('admin.layouts.app')
@section('title', 'Админ нэвтрэх')
@section('content')
<section class="login-card panel">
    <div class="login-mark" aria-hidden="true">N</div><span class="eyebrow">NOVYTAS ADMIN</span><h1>Тавтай морилно уу</h1><p class="muted">Удирдлагын эрхээр нэвтэрнэ үү.</p>
    <form method="POST" action="{{ route('admin.login.store') }}" class="stack">@csrf
        <x-admin.field name="username" label="Нэвтрэх нэр" required autocomplete="username" maxlength="100" autofocus />
        <x-admin.field name="password" label="Нууц үг" type="password" required autocomplete="current-password" maxlength="1024" />
        <button type="submit">Нэвтрэх</button>
    </form>
</section>
@endsection
