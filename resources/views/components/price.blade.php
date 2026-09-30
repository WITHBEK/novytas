@props(['amount', 'compare' => null, 'ask' => false])
@if($ask && (int) $amount < 1)
<span {{ $attributes->class('price price-ask') }}>Үнэ лавлана уу</span>
@else
<span {{ $attributes->class('price') }}>{{ number_format((int) $amount, 0, '.', ',') }} <span class="currency">₮</span></span>
@if($compare && $compare > $amount)<del class="compare-price">{{ number_format((int) $compare, 0, '.', ',') }} ₮</del>@endif
@endif
