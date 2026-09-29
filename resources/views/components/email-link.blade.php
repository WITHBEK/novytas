@props(['subject' => null])
{{-- Opens Gmail's compose window in a new tab instead of the visitor's default mail app. --}}
<a href="https://mail.google.com/mail/?{{ http_build_query(array_filter(['view' => 'cm', 'fs' => 1, 'to' => config('storefront.email'), 'su' => $subject]), '', '&', PHP_QUERY_RFC3986) }}"
    target="_blank" rel="noopener" {{ $attributes }}>{{ $slot->isEmpty() ? config('storefront.email') : $slot }}</a>
