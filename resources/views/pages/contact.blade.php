@extends('layouts.app')
@section('title', 'Холбоо барих — NOVYTAS')
@section('content')
<div class="page-heading"><div class="container"><x-breadcrumb :items="['Холбоо барих' => null]" /><span class="eyebrow">ЯРИЛЦАХААС ЭХЭЛЦГЭЭЕ</span><h1>Бид танд туслахад бэлэн.</h1><p>Бүтээгдэхүүн, тоног төхөөрөмж, нийлүүлэлтийн талаар бидэнтэй холбогдоорой.</p></div></div>
<section class="container section contact-layout"><div><h2>Холбоо барих мэдээлэл</h2><div class="contact-list">
@foreach(['phone' => ['phone','Утас'], 'email' => ['mail','Имэйл'], 'address' => ['pin','Хаяг'], 'hours' => ['clock','Ажиллах цаг']] as $key => [$icon,$label])
@if(config('storefront.'.$key))<div><span class="contact-icon"><x-icon :name="$icon" /></span><div><h3>{{ $label }}</h3>@if($key === 'phone')<a href="tel:{{ preg_replace('/[^+0-9]/', '', config('storefront.phone')) }}">{{ config('storefront.phone') }}</a>@elseif($key === 'email')<a href="mailto:{{ config('storefront.email') }}">{{ config('storefront.email') }}</a>@else<p>{{ config('storefront.'.$key) }}</p>@endif</div></div>@endif
@endforeach
@if(!config('storefront.phone') && !config('storefront.email') && !config('storefront.address'))<p class="muted">Холбоо барих мэдээлэл шинэчлэгдэж байна. Бүтээгдэхүүний мэдээллийг каталогоос үзэх боломжтой.</p>@endif
</div></div><aside class="cooperation-card" id="cooperation"><span class="eyebrow">БАЙГУУЛЛАГЫН ХАМТЫН АЖИЛЛАГАА</span><h2>Таны хэрэгцээнд<br>нийцсэн нийлүүлэлт.</h2><p>Эмнэлэг, байгууллагын тоног төхөөрөмжийн сонголт, бүтээгдэхүүний бэлэн байдал, нийлүүлэлтийн нөхцөлийг хамтдаа ярилцъя.</p><a class="button button-outline" href="{{ route('products.index') }}">Бүтээгдэхүүн үзэх <x-icon name="arrow" /></a></aside></section>
@endsection
