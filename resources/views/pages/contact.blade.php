@extends('layouts.app')
@section('title', 'Холбоо барих — NOVYTAS')
@section('description', 'Новитас ХХК-тай холбогдох: утас, имэйл, хаяг, байршил. Эмнэлгийн тоног төхөөрөмж, эм, эмнэлгийн хэрэгслийн нийлүүлэлт.')
@section('content')
@php($phones = config('storefront.phones'))
<div class="page-heading"><div class="container"><x-breadcrumb :items="['Холбоо барих' => null]" /><span class="eyebrow">ЯРИЛЦАХААС ЭХЭЛЦГЭЭЕ</span><h1>Бид танд туслахад бэлэн.</h1><p>Эмнэлгийн тоног төхөөрөмж, эм, эмнэлгийн хэрэгслийн нийлүүлэлт болон хамтын ажиллагааны талаар бидэнтэй холбогдоорой.</p></div></div>
<section class="container section contact-layout">
    <div class="contact-card">
        <h2>Холбоо барих мэдээлэл</h2>
        <div class="contact-list">
            @if($phones)
                <div><span class="contact-icon"><x-icon name="phone" /></span><div><h3>Утас</h3>@foreach($phones as $phone)<a href="tel:{{ preg_replace('/[^+0-9]/', '', $phone) }}">{{ $phone }}</a>@if(!$loop->last)<br>@endif @endforeach</div></div>
            @endif
            @if(config('storefront.email'))
                <div><span class="contact-icon"><x-icon name="mail" /></span><div><h3>Имэйл</h3><x-email-link /></div></div>
            @endif
            @if(config('storefront.address'))
                <div><span class="contact-icon"><x-icon name="pin" /></span><div><h3>Хаяг</h3><p>{{ config('storefront.address') }}</p></div></div>
            @endif
            @if(config('storefront.hours'))
                <div><span class="contact-icon"><x-icon name="clock" /></span><div><h3>Ажиллах цаг</h3><p>{{ config('storefront.hours') }}</p></div></div>
            @endif
            @if(config('storefront.website') || config('storefront.facebook'))
                <div><span class="contact-icon"><x-icon name="globe" /></span><div><h3>Вэб / Сошиал</h3>
                    @if(config('storefront.website'))<a href="{{ config('storefront.website') }}" rel="noopener">{{ preg_replace('#^https?://#', '', config('storefront.website')) }}</a>@endif
                    @if(config('storefront.facebook'))@if(config('storefront.website'))<br>@endif<a href="{{ config('storefront.facebook') }}" target="_blank" rel="noopener">Facebook хуудас</a>@endif
                </div></div>
            @endif
            @if(config('storefront.company.contact_person'))
                <div><span class="contact-icon"><x-icon name="user" /></span><div><h3>Холбоо барих хүн</h3><p><strong>{{ config('storefront.company.contact_person') }}</strong><br>{{ config('storefront.company.contact_role') }}</p></div></div>
            @endif
        </div>
    </div>
    <aside class="cooperation-card" id="cooperation">
        <span class="eyebrow">ХАМТЫН АЖИЛЛАГАА</span>
        <h2>Урт хугацааны, харилцан ашигтай түншлэл</h2>
        <p>Бид эмнэлэг, клиник, эмийн сангийн сүлжээ, түгээлтийн байгууллагуудтай урт хугацаанд хамтран ажиллахыг эрхэмлэдэг.</p>
        <p>Гадаадын үйлдвэрлэгч, нийлүүлэгчдийн хувьд Монголын зах зээлд албан ёсны төлөөлөгч, дистрибьютерээр ажиллах бүрэн боломжтой.</p>
        <ul class="partner-types" aria-label="Хамтран ажилладаг байгууллагууд">
            @foreach(['Эмнэлэг', 'Клиник', 'Эмийн сан', 'Түгээлтийн байгууллага', 'Гадаадын үйлдвэрлэгч'] as $partner)<li>{{ $partner }}</li>@endforeach
        </ul>
        @if(config('storefront.email'))<x-email-link class="button button-primary" subject="Хамтын ажиллагааны санал">Санал илгээх <x-icon name="arrow" /></x-email-link>@endif
    </aside>
</section>
<div class="container section-tight"><x-location-map /></div>
@endsection
