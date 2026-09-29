<!doctype html>
<html lang="mn">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>
@yield('title', 'Хяналтын самбар') — NOVYTAS Admin</title>
    @include('partials.theme-init')
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-app">
<a class="skip-link" href="#admin-main">Үндсэн агуулга руу</a>
@auth('admin')
    <aside class="sidebar" id="admin-sidebar" aria-label="NOVYTAS удирдлага">
        <a class="admin-brand" href="{{ route(auth('admin')->user()->homeRoute()) }}" aria-label="NOVYTAS хяналтын самбар" title="NOVYTAS">N<span class="sidebar-label">NOVYTAS</span></a>
        <nav aria-label="Админ цэс">
            @php($nav = auth('admin')->user()->isCourier()
                ? ['deliveries.index' => ['Хүргэлт', 'truck']]
                : ['dashboard' => ['Хяналтын самбар', 'dashboard'], 'products.index' => ['Бүтээгдэхүүн', 'box'], 'categories.index' => ['Ангилал', 'categories'], 'brands.index' => ['Брэнд', 'brands'], 'orders.index' => ['Захиалга', 'orders'], 'deliveries.index' => ['Хүргэлт', 'truck'], 'customers.index' => ['Хэрэглэгчид', 'users'], 'couriers.index' => ['Хүргэгчид', 'users'], 'payments.index' => ['Төлбөр', 'payments']])
            @foreach ($nav as $route => [$label, $icon])
                <a href="{{ route('admin.'.$route) }}" title="{{ $label }}" aria-label="{{ $label }}" @class(['active' => request()->routeIs('admin.'.explode('.', $route)[0].'*')]) @if(request()->routeIs('admin.'.explode('.', $route)[0].'*')) aria-current="page" @endif><x-admin.icon :name="$icon" /><span class="sidebar-label">{{ $label }}</span><span class="nav-tooltip" aria-hidden="true">{{ $label }}</span></a>
            @endforeach
        </nav>
        <div class="sidebar-bottom">
            <a class="sidebar-utility" href="{{ route('home') }}" title="Вэбсайт үзэх" aria-label="Вэбсайт үзэх"><x-admin.icon name="globe" /><span class="sidebar-label">Вэбсайт үзэх</span></a>
            <form action="{{ route('admin.logout') }}" method="POST">
@csrf<button class="sidebar-utility" type="submit" title="Гарах" aria-label="Гарах"><x-admin.icon name="logout" /><span class="sidebar-label">Гарах</span></button></form>
        </div>
    </aside>
@endauth
<div @class(['admin-shell', 'guest-shell' => !auth('admin')->check()])>
    <header class="topbar">
        @auth('admin')<button class="menu-toggle secondary" type="button" aria-label="Цэс" aria-controls="admin-sidebar" aria-expanded="false" data-sidebar-toggle><x-admin.icon name="menu" /></button>
@endauth
        {{-- The page title lives here (the page's only h1); content starts right below the bar. --}}
        @hasSection('back')<a class="topbar-back" href="@yield('back')" aria-label="Жагсаалт руу буцах" title="Жагсаалт руу буцах">←</a>@endif
        <h1 class="topbar-title"><span class="topbar-title-text">@yield('title', 'Хяналтын самбар')</span>@hasSection('title_count')<span class="topbar-count">@yield('title_count')</span>@endif</h1>
        @hasSection('actions')<div class="topbar-actions">@yield('actions')</div>@endif
        <button class="theme-toggle secondary" type="button" data-theme-toggle aria-pressed="false" aria-label="Харанхуй горим руу шилжих"><x-admin.icon name="moon" class="theme-icon-moon" /><x-admin.icon name="sun" class="theme-icon-sun" /></button>
        @auth('admin')
            @unless(auth('admin')->user()->isCourier())<form class="quick-search" action="{{ route('admin.products.index') }}" method="GET" role="search"><x-admin.icon name="search" /><label class="sr-only" for="quick-search">Бүтээгдэхүүн хурдан хайх</label><input id="quick-search" name="q" placeholder="Бүтээгдэхүүн хайх…" maxlength="100"><button type="submit" class="search-submit" aria-label="Хайх"><x-admin.icon name="arrow" /></button></form>@endunless
            <details class="profile-menu"><summary><span class="avatar">{{ mb_substr(auth('admin')->user()->name, 0, 1) }}</span><span class="admin-name">{{ auth('admin')->user()->name }}<small>{{ auth('admin')->user()->isCourier() ? 'Хүргэгч' : 'Администратор' }}</small></span><span aria-hidden="true">⌄</span></summary><div class="profile-popover"><strong>{{ auth('admin')->user()->name }}</strong><a href="{{ route('home') }}">Вэбсайт үзэх ↗</a><form action="{{ route('admin.logout') }}" method="POST">
@csrf<button class="secondary small" type="submit">Гарах</button></form></div></details>
        @endauth
    </header>
    <main id="admin-main"><x-admin.flash />
@yield('content')</main>
</div>
<dialog id="delete-dialog" aria-labelledby="delete-title">
    <h2 id="delete-title">Устгахыг баталгаажуулах</h2><p data-confirm-text>Энэ үйлдлийг буцаах боломжгүй.</p>
    <div class="actions"><button type="button" class="secondary" data-cancel-delete>Болих</button><button type="button" class="danger" data-confirm-delete>Устгах</button></div>
</dialog>
</body>
</html>
