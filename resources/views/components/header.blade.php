@php($cartCount = app(\App\Services\CartService::class)->summary()['count'])
<div class="topbar"><div class="container"><span>Эрүүл мэндийн салбарт найдвартай шийдэл</span><a href="{{ route('contact') }}">Байгууллагын хамтын ажиллагаа <x-icon name="arrow" /></a></div></div>
<header class="site-header">
    <div class="container header-main">
                <x-brand-logo />
        <nav class="desktop-nav" aria-label="Үндсэн цэс" data-nav-slider>
            <span class="nav-indicator" aria-hidden="true"></span>
            @foreach(['home' => 'Нүүр', 'products.index' => 'Бүтээгдэхүүн', 'about' => 'Бидний тухай', 'news' => 'Мэдээ', 'contact' => 'Холбоо барих'] as $route => $label)
                <a href="{{ route($route) }}" @class(['active' => request()->routeIs($route === 'products.index' ? 'products.*' : $route)]) @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="header-actions">
            <button class="icon-button theme-toggle" type="button" data-theme-toggle aria-pressed="false" aria-label="Харанхуй горим руу шилжих"><x-icon name="moon" class="theme-icon-moon" /><x-icon name="sun" class="theme-icon-sun" /></button>
            <a class="icon-button" href="{{ route('products.index') }}#catalog-search" aria-label="Бүтээгдэхүүн хайх"><x-icon name="search" /></a>
            <span class="header-divider"></span>
            <a class="cart-link" href="{{ route('cart.index') }}" aria-label="Сагс, {{ $cartCount }} бүтээгдэхүүн"><x-icon name="cart" /><span class="cart-label">Сагс</span><span class="cart-count">{{ $cartCount }}</span></a>
            <button class="icon-button mobile-toggle" type="button" data-menu-toggle aria-expanded="false" aria-controls="mobile-menu" aria-label="Цэс нээх"><x-icon name="menu" /></button>
        </div>
    </div>
    <nav id="mobile-menu" class="mobile-nav" aria-label="Гар утасны цэс" hidden>
        <div class="container">
            @foreach(['home' => 'Нүүр', 'products.index' => 'Бүтээгдэхүүн', 'about' => 'Бидний тухай', 'news' => 'Мэдээ', 'contact' => 'Холбоо барих'] as $route => $label)
                <a href="{{ route($route) }}">{{ $label }} <x-icon name="arrow" /></a>
            @endforeach
            <form action="{{ route('products.index') }}" class="search-form"><label class="sr-only" for="mobile-search">Бүтээгдэхүүн хайх</label><input id="mobile-search" name="q" type="search" placeholder="Бүтээгдэхүүн хайх..." maxlength="100"><button type="submit" aria-label="Хайх"><x-icon name="search" /></button></form>
        </div>
    </nav>
</header>
