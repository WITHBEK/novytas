@extends('layouts.app')
@section('title', 'Бидний тухай — NOVYTAS')
@section('content')
<div class="container"><x-breadcrumb :items="['Бидний тухай' => null]" /></div>
<section class="container about-hero section"><div><span class="eyebrow">NOVYTAS-ИЙН ТУХАЙ</span><h1>Эрүүл мэндийн төлөө.<br><em>Хамтдаа урагшилъя.</em></h1><p>NOVYTAS бол эмнэлгийн тоног төхөөрөмж, эрүүл мэндийн бүтээгдэхүүний чиглэлээр үйл ажиллагаа явуулдаг компани.</p><p>Бид эмнэлэг, байгууллага болон хэрэглэгчдийн хэрэгцээнд нийцсэн бүтээгдэхүүний мэдээллийг нэг дор хүргэж, зөв сонголт хийхэд нь дэмжлэг үзүүлнэ.</p><a class="button button-primary" href="{{ route('products.index') }}">Каталогтой танилцах <x-icon name="arrow" /></a></div><div class="about-visual"><img src="{{ asset('images/hero-equipment.svg') }}" alt="Эрүүл мэндийн тоног төхөөрөмжийн дүрслэл" width="640" height="560"></div></section>
<x-contact-cta />
@endsection
