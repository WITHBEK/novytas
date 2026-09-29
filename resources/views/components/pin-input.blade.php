@props(['name', 'id', 'label', 'autocomplete' => 'current-password', 'hint' => null])
{{-- A 6-digit code. Works as one plain field; app.js turns it into six boxes. --}}
<div class="pin-field" data-pin>
    <label for="{{ $id }}">{{ $label }}</label>
    <div class="pin-control">
        <input id="{{ $id }}" name="{{ $name }}" type="password" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6"
            autocomplete="{{ $autocomplete }}" required @if($hint) aria-describedby="{{ $id }}-hint" @endif @error($name) aria-invalid="true" @enderror>
        <button class="pin-toggle" type="button" data-pin-toggle aria-pressed="false" aria-label="Кодыг харуулах"><x-icon name="eye" /></button>
    </div>
    @if($hint)<small id="{{ $id }}-hint" class="auth-hint">{{ $hint }}</small>@endif
</div>
