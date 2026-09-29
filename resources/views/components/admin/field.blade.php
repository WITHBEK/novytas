@props(['name', 'label', 'value' => null, 'type' => 'text', 'required' => false, 'id' => null])
@php($key = str_replace(['[', ']'], ['.', ''], $name))
@php($fieldId = $id ?: 'field-'.str_replace('.', '-', $key))
<div class="field">
<label for="{{ $fieldId }}">{{ $label }} @if($required)<span aria-hidden="true">*</span>@endif</label>
@if($type === 'textarea')
<textarea id="{{ $fieldId }}" name="{{ $name }}" @required($required) @error($key) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @enderror {{ $attributes }}>{{ old($key, $value) }}</textarea>
@elseif($type === 'select')
<select id="{{ $fieldId }}" name="{{ $name }}" @required($required) @error($key) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @enderror {{ $attributes }}>{{ $slot }}</select>
@else
<input id="{{ $fieldId }}" type="{{ $type }}" name="{{ $name }}" @if(!in_array($type, ['password', 'file'])) value="{{ old($key, $value) }}" @endif @required($required) @error($key) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @enderror {{ $attributes }}>
@endif
@error($key)<p class="field-error" id="{{ $fieldId }}-error">{{ $message }}</p>@enderror
</div>
