{{-- Endless brand ticker: one set is repeated until it is wide enough, then doubled so a -50% slide loops seamlessly.
     Only the first copy is announced and focusable; the rest are decorative. --}}
@php($repeat = (int) ceil(8 / max(1, $brands->count())))
<div class="brand-marquee" style="--brand-duration: {{ max(24, $brands->count() * $repeat * 4) }}s">
    <div class="brand-track">
        @for($half = 0; $half < 2; $half++)
            <div class="brand-set" @if($half) aria-hidden="true" @endif>
                @for($copy = 0; $copy < $repeat; $copy++)
                    @foreach($brands as $brand)
                        @php($decorative = $half || $copy)
                        <a href="{{ route('products.index', ['brand' => $brand->slug]) }}" @if($decorative) tabindex="-1" aria-hidden="true" @endif>
                            @if($brand->logo_path)<img src="{{ asset($brand->logo_path) }}" alt="{{ $decorative ? '' : $brand->name }}" loading="lazy" data-brand-fallback><span hidden>{{ $brand->name }}</span>@else<span>{{ $brand->name }}</span>@endif
                        </a>
                    @endforeach
                @endfor
            </div>
        @endfor
    </div>
</div>
