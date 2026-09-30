<!doctype html>
<html lang="mn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#196646">
    <title>@yield('title', 'NOVYTAS — Эрүүл мэндийн найдвартай шийдэл')</title>
    <meta name="description" content="@yield('description', 'Эмнэлгийн тоног төхөөрөмж, эрүүл мэндийн бүтээгдэхүүн. NOVYTAS-ийн бүтээгдэхүүний каталогтой танилцаарай.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="NOVYTAS">
    <meta property="og:title" content="@yield('title', 'NOVYTAS')">
    <meta property="og:description" content="@yield('description', 'NOVYTAS бүтээгдэхүүний каталог')">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    @hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@endif
    <link rel="icon" href="{{ asset('images/favicon-64.png') }}" type="image/png">
    @include('partials.theme-init')
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main">Үндсэн агуулга руу очих</a>
    <x-header />
    @if(session('success'))
        <div class="container"><div class="notice notice-success" role="status">{{ session('success') }} <a href="{{ route('cart.index') }}">Сагс үзэх →</a></div></div>
    @endif
    @if(session('notice'))
        <div class="container"><div class="notice notice-success" role="status">{{ session('notice') }}</div></div>
    @endif
    @if($errors->any())
        <div class="container"><div class="notice notice-error" role="alert"><strong>Мэдээллээ шалгана уу.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
    @endif
    <main id="main">@yield('content')</main>
    <x-footer />
</body>
</html>
