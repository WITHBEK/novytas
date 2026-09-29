@props(['label' => 'Үйлдэл'])
<details class="action-menu"><summary aria-label="{{ $label }}" title="{{ $label }}"><x-admin.icon name="more" /></summary><div class="action-popover">{{ $slot }}</div></details>
