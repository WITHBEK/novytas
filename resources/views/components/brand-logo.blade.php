@props(['variant' => 'transparent'])

<a class="wordmark" href="{{ route('home') }}" aria-label="NOVYTAS нүүр хуудас">
    <span class="brand-emblem" aria-hidden="true">
        <img src="{{ asset('images/novytas%20'.($variant === 'white' ? 'white' : 'transparent').'%202400.png') }}"
            alt="" width="2400" height="2400" decoding="async">
    </span>
    <span>NOVYTAS</span>
</a>
