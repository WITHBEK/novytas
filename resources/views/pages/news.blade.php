@extends('layouts.app')
@section('title', 'Мэдээ, мэдээлэл — NOVYTAS')
@section('content')
<div class="page-heading"><div class="container"><x-breadcrumb :items="['Мэдээ' => null]" /><span class="eyebrow">NOVYTAS МЭДЭЭ</span><h1>Мэдээ, мэдээлэл</h1><p>Шинэ бүтээгдэхүүн, компанийн мэдээ, эрүүл мэндийн салбарын мэдээлэл.</p></div></div>
<div class="container"><x-empty-state title="Шинэ мэдээ удахгүй" text="Нийтлэлүүд бэлтгэгдэж байна. Энэ хооронд манай бүтээгдэхүүнтэй танилцаарай." icon="box" /></div>
@endsection
