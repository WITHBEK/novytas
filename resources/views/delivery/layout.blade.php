<!doctype html>
<html lang="mn">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Хүргэлт') — Novytas Хүргэлт</title>
    @include('partials.theme-init')
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-app delivery-app">
<a class="skip-link" href="#admin-main">Үндсэн агуулга руу</a>
<header class="delivery-bar">
    <a class="delivery-brand" href="{{ route('delivery.index') }}"><span aria-hidden="true">N</span>Novytas <b>Хүргэлт</b></a>
    <div class="delivery-bar-tools">
        @auth('courier')<a class="button secondary small" href="{{ route('delivery.index') }}" aria-label="Шинэчлэх" title="Шинэчлэх">↻</a>@endauth
        <button class="theme-toggle secondary" type="button" data-theme-toggle aria-pressed="false" aria-label="Харанхуй горим руу шилжих"><x-admin.icon name="moon" class="theme-icon-moon" /><x-admin.icon name="sun" class="theme-icon-sun" /></button>
        @auth('courier')
            <span class="delivery-user">{{ auth('courier')->user()->name }}</span>
            <form method="POST" action="{{ route('delivery.logout') }}">@csrf<button class="secondary small" type="submit">Гарах</button></form>
        @endauth
    </div>
</header>
<main id="admin-main" class="delivery-main"><x-admin.flash />
@yield('content')</main>
<dialog id="delete-dialog" aria-labelledby="delete-title">
    <h2 id="delete-title">Баталгаажуулах</h2><p data-confirm-text></p>
    <div class="actions"><button type="button" class="secondary" data-cancel-delete>Болих</button><button type="button" data-confirm-delete>Тийм</button></div>
</dialog>
</body>
</html>
