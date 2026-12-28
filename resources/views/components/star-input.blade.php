@props(['id', 'value' => null])

<fieldset class="sf-star-input" id="{{ $id }}">
    <legend>Your rating</legend>
    <div class="sf-star-options">
        @for ($star = 1; $star <= 5; $star++)
            @php $label = $star === 1 ? '1 star' : $star . ' stars'; @endphp
            <label title="{{ $label }}">
                <input class="visually-hidden" type="radio" name="rating" value="{{ $star }}"
                    aria-label="{{ $label }}" required @checked((string) $value === (string) $star)>
                <svg width="30" height="30" viewBox="0 0 24 24" aria-hidden="true" stroke-width="1.6" stroke-linejoin="round">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                </svg>
            </label>
        @endfor
    </div>
</fieldset>
