@props(['id', 'value' => 5])

<div class="sf-star-input" data-star-input role="group" aria-label="Your rating">
    <input type="hidden" name="rating" id="{{ $id }}" value="{{ $value }}">
    @for ($star = 1; $star <= 5; $star++)
        <button type="button" aria-label="{{ $star }} {{ $star === 1 ? 'star' : 'stars' }}"></button>
    @endfor
</div>
