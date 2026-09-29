@props(['label', 'value', 'icon' => 'box', 'hint' => null])
<div {{ $attributes->class('stat') }}>
    <span class="stat-label"><x-admin.icon :name="$icon" />{{ $label }}</span>
    <strong>{{ $value }}</strong>
    @if($hint)<small class="muted">{{ $hint }}</small>@endif
</div>
