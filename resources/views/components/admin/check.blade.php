@props(['name', 'label', 'value' => false, 'id' => null])
<div class="field check-field"><input type="hidden" name="{{ $name }}" value="0">
<label><input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $value))> {{ $label }}</label>
@error($name)<p class="field-error">{{ $message }}</p>@enderror</div>
