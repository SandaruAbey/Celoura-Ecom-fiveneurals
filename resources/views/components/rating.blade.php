@props(['value' => 0])

@php
    $rating = max(0, min(5, (float) ($value ?? 0)));
    $percent = round($rating * 20);
@endphp

<div class="product-rate-cover" role="img" aria-label="Rated {{ number_format($rating, 1) }} out of 5">
    <div class="product-rate d-inline-block">
        <div class="product-rating" style="width: {{ $percent }}%"></div>
    </div>
    <span class="font-small ml-5 text-muted">({{ number_format($rating, 1) }})</span>
</div>
