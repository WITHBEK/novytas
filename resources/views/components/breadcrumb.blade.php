@props(['items' => []])
<nav class="breadcrumb" aria-label="Хуудасны зам"><a href="{{ route('home') }}">Нүүр</a>@foreach($items as $label => $url)<x-icon name="chevron" />@if($url)<a href="{{ $url }}">{{ $label }}</a>@else<span aria-current="page">{{ $label }}</span>@endif @endforeach</nav>
