@props(['title', 'subtitle' => null])
<div class="page-heading"><div><h1>{{ $title }}</h1>@if($subtitle)<p class="muted">{{ $subtitle }}</p>@endif</div>{{ $slot }}</div>
