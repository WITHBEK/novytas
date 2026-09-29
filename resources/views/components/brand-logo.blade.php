@props(['variant' => 'transparent'])

<a class="wordmark" href="{{ route('home') }}" aria-label="NOVYTAS нүүр хуудас">
    <span class="brand-emblem" aria-hidden="true">
        <picture>
            <source srcset="{{ asset('images/novytas-'.($variant === 'white' ? 'white' : 'transparent').'-256.webp') }}" type="image/webp">
            <img src="{{ asset('images/novytas-'.($variant === 'white' ? 'white' : 'transparent').'-256.png') }}"
                alt="" width="256" height="256" decoding="async">
        </picture>
    </span>
    <span>NOVYTAS</span>
</a>
