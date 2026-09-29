<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-intro"><x-brand-logo variant="white" /><p>{{ config('storefront.company.name') }} — {{ mb_strtolower(config('storefront.company.tagline')) }}.</p><span class="footer-caption">MEDICAL EQUIPMENT · PHARMACEUTICALS · SINCE {{ config('storefront.company.founded') }}</span></div>
        <div><h2>Танилцах</h2><a href="{{ route('products.index') }}">Бүтээгдэхүүн</a><a href="{{ route('about') }}">Бидний тухай</a><a href="{{ route('news') }}">Мэдээ, мэдээлэл</a></div>
        <div><h2>Танд тусалъя</h2><a href="{{ route('contact') }}">Холбоо барих</a><a href="{{ route('cart.index') }}">Миний сагс</a><a href="{{ route('contact') }}#cooperation">Байгууллагын захиалга</a></div>
        <div class="footer-contacts"><h2>Холбоо барих</h2>
            @foreach(config('storefront.phones') as $phone)<a href="tel:{{ preg_replace('/[^+0-9]/', '', $phone) }}"><x-icon name="phone" />{{ $phone }}</a>@endforeach
            @if(config('storefront.email'))<a href="mailto:{{ config('storefront.email') }}"><x-icon name="mail" />{{ config('storefront.email') }}</a>@endif
            @if(config('storefront.address'))<p><x-icon name="pin" />{{ config('storefront.address') }}</p>@endif
            <a class="footer-contact" href="{{ route('contact') }}">Байршил харах <x-icon name="arrow" /></a>
        </div>
    </div>
    <div class="container footer-bottom"><span>© {{ date('Y') }} {{ config('storefront.company.name') }} ({{ config('storefront.company.name_en') }}). Бүх эрх хуулиар хамгаалагдсан.</span><span>Эрүүл мэнд • Итгэл • Хамтын ажиллагаа</span></div>
    @if(app()->environment('local'))
        <div class="demo-note">Local preview · Жишээ каталогийн нэр, үнэ, зураг нь бодит борлуулалтын санал биш.</div>
    @endif
</footer>
