@props(['title' => null, 'subtitle' => null])
{{-- The title is shown in the top bar; this row keeps only the summary line and page actions. --}}
@if($subtitle || $slot->isNotEmpty())
<div class="page-heading page-toolbar">@if($subtitle)<p class="muted">{{ $subtitle }}</p>@else<span></span>@endif{{ $slot }}</div>
@endif
