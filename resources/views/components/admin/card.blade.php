@props(['title' => null])
<section {{ $attributes->class('panel') }}>
    @if($title)<div class="section-heading"><h2>{{ $title }}</h2>{{ $action ?? '' }}</div>@endif
    {{ $slot }}
</section>
