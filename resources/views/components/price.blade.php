@props(['amount', 'compare' => null])
<span {{ $attributes->class('price') }}>{{ number_format((int) $amount, 0, '.', ',') }} <span class="currency">₮</span></span>
@if($compare && $compare > $amount)<del class="compare-price">{{ number_format((int) $compare, 0, '.', ',') }} ₮</del>@endif
