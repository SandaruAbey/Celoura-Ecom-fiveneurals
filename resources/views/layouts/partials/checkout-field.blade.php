<div class="sf-field">
    <label class="{{ $labelClass ?? 'visually-hidden' }}" for="{{ $name }}">{{ $label }}</label>
    <input class="sf-input" type="{{ $type ?? 'text' }}" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}"
        placeholder="{{ $label }}{{ $required ? ' *' : '' }}" autocomplete="{{ $auto }}" @required($required)>
    @error($name)<p class="sf-field-error">{{ $message }}</p>@enderror
</div>
