@php
    $query = config('storefront.map.query') ?: config('storefront.address');
    $key = config('storefront.map.key');
    $directions = 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $query]);
@endphp
@if($query)
<section {{ $attributes->class("map-card") }} aria-labelledby="map-title">
    <div class="map-card-heading">
        <div><span class="eyebrow">БАЙРШИЛ</span><h2 id="map-title">Манай оффис</h2><p>{{ config('storefront.address') }}</p></div>
        <a class="button button-outline" href="{{ $directions }}" target="_blank" rel="noopener">Google Maps-д нээх <x-icon name="arrow" /></a>
    </div>
    @if($key)
        {{-- Referrer is required for referrer-restricted Embed API keys. --}}
        <iframe class="map-frame" title="Новитас ХХК-ийн байршил — Google Maps" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"
            src="https://www.google.com/maps/embed/v1/place?{{ http_build_query(['key' => $key, 'q' => $query, 'language' => 'mn', 'zoom' => 16]) }}"></iframe>
    @else
        <a class="map-placeholder" href="{{ $directions }}" target="_blank" rel="noopener"><x-icon name="pin" /><span>Газрын зургийг Google Maps дээр харах</span></a>
    @endif
</section>
@endif
