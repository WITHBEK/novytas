@props(['subject' => null])
@php
    // Gmail's own mailto handler: opens the visitor's inbox with a "New message" window
    // (recipient and subject filled in) instead of the default desktop mail app.
    $mailto = 'mailto:'.config('storefront.email').($subject ? '?subject='.rawurlencode($subject) : '');
    $href = 'https://mail.google.com/mail/?'.http_build_query(['extsrc' => 'mailto', 'url' => $mailto], '', '&', PHP_QUERY_RFC3986);
@endphp
<a href="{{ $href }}" target="_blank" rel="noopener" {{ $attributes }}>{{ $slot->isEmpty() ? config('storefront.email') : $slot }}</a>
