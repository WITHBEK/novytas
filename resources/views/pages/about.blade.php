@extends('layouts.app')
@section('title', 'Бидний тухай — Новитас ХХК')
@section('description', 'Новитас ХХК нь 2019 оноос эмнэлгийн тоног төхөөрөмж, эм, эмнэлгийн хэрэгслийг олон улсын баталгаат эх сурвалжаас импортлон нийлүүлж байна.')
@section('content')
@php
    $company = config('storefront.company');
    $countries = ['АНУ', 'Англи', 'Япон', 'Хятад', 'Солонгос', 'Франц', 'Швед', 'Герман'];
@endphp
<div class="container"><x-breadcrumb :items="['Бидний тухай' => null]" /></div>

<section class="container about-hero section">
    <div>
        <span class="eyebrow">{{ mb_strtoupper($company['name']) }} · {{ $company['founded'] }} ОНООС</span>
        <h1>Таны эрүүл мэндийн<br><em>найдвартай түнш.</em></h1>
        <p>{{ $company['name'] }} нь {{ $company['founded'] }} онд байгуулагдсан бөгөөд эмнэлгийн тоног төхөөрөмж, эм, эмнэлгийн хэрэгслийн импорт, худалдаа, түгээлтийн чиглэлээр мэргэшсэн компани юм.</p>
        <p>Бид Эрүүл мэндийн яамны тусгай зөвшөөрлийн хүрээнд олон улсын чанарын стандартад нийцсэн баталгаат эх сурвалжуудаас эмнэлгийн хэрэгсэл, тоног төхөөрөмж, эмийн болон эмийн бус хэрэгцээт барааг ханган нийлүүлж байна.</p>
        <div class="hero-buttons"><a class="button button-primary" href="{{ route('products.index') }}">Каталогтой танилцах <x-icon name="arrow" /></a><a class="button button-outline" href="{{ route('contact') }}">Холбоо барих</a></div>
    </div>
    <div class="about-visual"><img src="{{ asset('images/hero-equipment.svg') }}" alt="Эмнэлгийн тоног төхөөрөмжийн дүрслэл" width="640" height="560"></div>
</section>

<section class="container fact-grid" aria-label="Товч мэдээлэл">
    @foreach([
        [$company['founded'], 'онд байгуулагдсан'],
        ['2', 'тусгай зөвшөөрөл: эм болон эмнэлгийн хэрэгсэл'],
        [count($countries), 'улсын үйлдвэрлэгчтэй хамтран ажилладаг'],
        ['ЭМЯ', 'бүртгэл, зөвшөөрлийн журмын дагуу'],
    ] as [$value, $label])
        <div><strong>{{ $value }}</strong><span>{{ $label }}</span></div>
    @endforeach
</section>

<section class="container section">
    <div class="section-heading"><div><span class="eyebrow">ЭРХЭМ ЗОРИЛГО, АЛСЫН ХАРАА</span><h2>Юуны төлөө ажилладаг вэ</h2></div></div>
    <p class="section-lead">Олон улсын стандартад нийцсэн, чанарын өндөр баталгаатай эрүүл мэндийн бүтээгдэхүүнийг Монголын зах зээлд хүргэж, иргэдийн, ялангуяа хүүхдийн эрүүл мэндэд бодит хувь нэмэр оруулах нь бидний зорилго юм.</p>
    <div class="value-grid">
        @foreach([
            ['target', 'Эрхэм зорилго', 'Олон улсын чанарын стандартад нийцсэн эрүүл мэндийн бүтээгдэхүүнийг Монголын хэрэглэгчдэд хүртээмжтэй үнээр хүргэх.'],
            ['eye', 'Алсын хараа', 'Хүүхдийн эрүүл мэнд, амьсгалын зам, дархлаа дэмжих бүтээгдэхүүний салбарт Монголдоо тэргүүлэгч, итгэл хүлээсэн нийлүүлэгч болох.'],
            ['heart', 'Үнэт зүйлс', 'Чанар, найдвартай байдал, ил тод байдал, хэрэглэгчийн эрүүл мэндийг эн тэргүүнд тавих зарчим.'],
        ] as [$icon, $title, $text])
            <article><span class="value-icon"><x-icon :name="$icon" /></span><h3>{{ $title }}</h3><p>{{ $text }}</p></article>
        @endforeach
    </div>
</section>

<section class="section featured-section">
    <div class="container">
        <div class="section-heading"><div><span class="eyebrow">ҮЙЛ АЖИЛЛАГААНЫ ЧИГЛЭЛ</span><h2>Бидний нийлүүлдэг зүйлс</h2></div><a class="text-link" href="{{ route('products.index') }}">Бүтээгдэхүүн үзэх <x-icon name="arrow" /></a></div>
        <div class="direction-grid">
            <article>
                <span class="value-icon"><x-icon name="box" /></span>
                <h3>Эмнэлгийн тоног төхөөрөмж</h3>
                <p>Эмнэлэг, клиникүүдэд зориулсан оношилгоо, эмчилгээний тоног төхөөрөмжийн импорт, нийлүүлэлт, баталгаат засвар үйлчилгээ.</p>
            </article>
            <article>
                <span class="value-icon"><x-icon name="shield" /></span>
                <h3>Эм, эмнэлгийн хэрэгсэл</h3>
                <p>Насанд хүрэгчид болон хүүхдэд зориулсан эм, дархлаа дэмжих, эрүүл мэндийг тэтгэх бэлдмэл, эмнэлгийн хэрэгсэл, асаргаа сувилгааны бүтээгдэхүүнийг албан ёсны сувгаар импортлон эмийн сан, эмнэлгүүдэд түгээнэ.</p>
                <ul class="country-list" aria-label="Үйлдвэрлэгч улсууд">@foreach($countries as $country)<li>{{ $country }}</li>@endforeach</ul>
            </article>
        </div>
    </div>
</section>

<section class="section container why-section">
    <div><span class="eyebrow">БИДНИЙ ДАВУУ ТАЛ</span><h2>Яагаад<br><em>Новитас гэж?</em></h2><p>Эм болон эмнэлгийн хэрэгслийг нэг дороос, албан ёсны гарал үүслийн баталгаатай нийлүүлнэ.</p></div>
    <div class="why-grid">
        @foreach([
            ['Давхар тусгай зөвшөөрөл', 'Эм болон эмнэлгийн хэрэгслийн аль алиныг нэг байгууллагаас нийлүүлэх боломж.'],
            ['Шууд хамтын ажиллагаа', 'Олон улсын нийлүүлэгчидтэй шууд хамтран ажиллаж, албан ёсны гарал үүслийн баталгаа гаргана.'],
            ['Баталгаажсан бүтээгдэхүүн', 'ЭМЯ-ны бүртгэл, зөвшөөрлийн журмын дагуу бүрэн баталгаажсан бүтээгдэхүүн.'],
            ['Монголд тохирсон сонголт', 'Зах зээлийн судалгаанд суурилсан, Монголын нөхцөлд тохирсон бүтээгдэхүүний сонголт.'],
            ['Мэргэжлийн үйлчилгээ', 'Мэргэжлийн зөвлөгөө, борлуулалтын дараах найдвартай үйлчилгээ.'],
        ] as [$title, $text])
            <article><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h3>{{ $title }}</h3><p>{{ $text }}</p></article>
        @endforeach
    </div>
</section>

<section class="section compliance-section">
    <div class="container compliance-layout">
        <div>
            <span class="eyebrow">ХУУЛЬ, ЭРХ ЗҮЙН НИЙЦЭЛ</span>
            <h2>Хүүхдийн язгуур эрх ашгийг<br><em>юуны өмнө.</em></h2>
            <p>Бид Монгол Улсын 1990 онд нэгдэн орсон НҮБ-ын Хүүхдийн эрхийн тухай конвенцийг үйл ажиллагааныхаа суурь зарчим болгодог. Конвенцийн 3 дугаар зүйлийн “хүүхдийн язгуур эрх ашгийг юуны өмнө харгалзах” зарчим, 24 дүгээр зүйлийн хүүхдийн эрүүл мэндээ хамгаалуулах эрхийг бүтээгдэхүүний сонголт, чанарын хяналт, мэдээллийн ил тод байдалдаа тусгадаг.</p>
        </div>
        <ul class="legal-list">
            @foreach([
                ['НҮБ-ын Хүүхдийн эрхийн тухай конвенц', 'Хүүхдийн эсэн мэнд амьдрах, эрүүл өсөж хөгжих эрхийг хангахад чиглэсэн, аюулгүй, чанартай бүтээгдэхүүнийг л нийлүүлнэ.'],
                ['Нялх, балчир хүүхдийн хүнсний тухай хууль', 'Бүтээгдэхүүн бүр стандарт, тусгай шаардлагыг бүрэн хангаж, шошго, сав баглаа боодлын мэдээллийг монгол хэлээр ил тод байлгана. Зар сурталчилгааны хязгаарлалтыг мөрдөнө.'],
                ['Эм, эмнэлгийн хэрэгслийн тухай хууль', 'Эм, эмнэлгийн хэрэгслийг ЭМЯ-ны улсын бүртгэлд бүртгүүлж, тусгай зөвшөөрлийн хүрээнд импортлон нийлүүлнэ.'],
                ['Хүнсний бүтээгдэхүүний аюулгүй байдлыг хангах тухай хууль', 'Импортын бүтээгдэхүүний аюулгүйн үзүүлэлт нь Монгол Улсын болон олон улсад хүлээн зөвшөөрөгдсөн шаардлагад нийцнэ.'],
                ['Хүүхдийн эрхийн тухай хууль', 'Бүтээгдэхүүний сонголт, мэдээлэл, үйлчилгээндээ хүүхдийн эрх ашгийг эн тэргүүнд тавина.'],
            ] as [$law, $text])
                <li><x-icon name="document" /><div><h3>{{ $law }}</h3><p>{{ $text }}</p></div></li>
            @endforeach
        </ul>
    </div>
</section>

<section class="container section">
    <div class="section-heading"><div><span class="eyebrow">КОМПАНИЙН МЭДЭЭЛЭЛ</span><h2>Албан ёсны мэдээлэл</h2></div></div>
    <dl class="company-facts">
        <dt>Компанийн нэр</dt><dd>{{ $company['name'] }} ({{ $company['name_en'] }})</dd>
        <dt>Байгуулагдсан он</dt><dd>{{ $company['founded'] }} он</dd>
        <dt>Үйл ажиллагааны чиглэл</dt><dd>Эмнэлгийн тоног төхөөрөмж, эм, эмнэлгийн хэрэгслийн импорт, худалдаа</dd>
        <dt>Тусгай зөвшөөрөл</dt><dd>Эм ханган нийлүүлэх байгууллагын тусгай зөвшөөрөл; Эмнэлгийн хэрэгсэл, тоног төхөөрөмж ханган нийлүүлэх тусгай зөвшөөрөл</dd>
        @if($company['registration'])<dt>Регистрийн дугаар</dt><dd>{{ $company['registration'] }}</dd>@endif
        @if(config('storefront.address'))<dt>Хаяг</dt><dd>{{ config('storefront.address') }}</dd>@endif
    </dl>
</section>

<x-contact-cta />

<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org', '@type' => 'Organization',
    'name' => $company['name'], 'alternateName' => $company['name_en'], 'foundingDate' => (string) $company['founded'],
    'url' => config('storefront.website') ?: url('/'), 'logo' => asset('images/novytas-transparent-256.png'),
    'email' => config('storefront.email'), 'telephone' => config('storefront.phones')[0] ?? null,
    'address' => config('storefront.address') ? ['@type' => 'PostalAddress', 'streetAddress' => config('storefront.address'), 'addressLocality' => 'Улаанбаатар', 'addressCountry' => 'MN'] : null,
    'sameAs' => array_values(array_filter([config('storefront.facebook')])) ?: null,
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endsection
