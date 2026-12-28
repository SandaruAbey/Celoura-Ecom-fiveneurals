{{-- Password field with a show or hide button, which matters most on phone keyboards. --}}
@props(['name', 'label', 'auto', 'required' => true, 'labelClass' => 'visually-hidden', 'placeholder' => null])

<div class="sf-field">
    <label class="{{ $labelClass }}" for="{{ $name }}">{{ $label }}</label>
    <div class="sf-password">
        <input class="sf-input" type="password" id="{{ $name }}" name="{{ $name }}" placeholder="{{ $placeholder ?? $label . ($required ? ' *' : '') }}" autocomplete="{{ $auto }}" @required($required)>
        <button class="sf-password-toggle" type="button" aria-label="Show password" aria-pressed="false">
            <span class="sf-password-show">@include('layouts.partials.sf-icon', ['name' => 'eye'])</span>
            <span class="sf-password-hide" hidden>@include('layouts.partials.sf-icon', ['name' => 'eye-off'])</span>
        </button>
    </div>
    @error($name)<p class="sf-field-error">{{ $message }}</p>@enderror
</div>

@once
    <script>
        document.addEventListener('click', function (event) {
            const button = event.target.closest('.sf-password-toggle');
            if (! button) {
                return;
            }
            const input = button.parentElement.querySelector('input');
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(! showing));
            button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
            button.querySelector('.sf-password-show').hidden = ! showing;
            button.querySelector('.sf-password-hide').hidden = showing;
        });
    </script>
@endonce
