@props(['variant' => 'transparent'])
@php($variants = $variant === 'white' ? ['white' => 'logo-for-light', 'transparent' => 'logo-for-dark'] : ['transparent' => null])

<a class="wordmark" href="{{ route('home') }}" aria-label="NOVYTAS нүүр хуудас">
    <span class="brand-emblem" aria-hidden="true">
        @foreach($variants as $file => $class)
            <picture @class([$class])>
                <source srcset="{{ asset('images/novytas-'.$file.'-256.webp') }}" type="image/webp">
                <img src="{{ asset('images/novytas-'.$file.'-256.png') }}" alt="" width="256" height="256" decoding="async" @if($class === 'logo-for-dark') loading="lazy" @endif>
            </picture>
        @endforeach
    </span>
    <span>NOVYTAS</span>
</a>
