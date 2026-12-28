@props(['value' => 0])

@php
    $rating = max(0, min(5, (float) ($value ?? 0)));
@endphp

<div class="product-rate-cover d-inline-flex align-items-center gap-1" role="img" aria-label="Rated {{ number_format($rating, 1) }} out of 5">
    <span class="celoura-stars" style="color: #FBA707; font-size: 13px; display: inline-flex; gap: 2px; line-height: 1;">
        @for ($i = 1; $i <= 5; $i++)
            @if ($rating >= $i)
                <i class="fa-solid fa-star"></i>
            @elseif ($rating >= $i - 0.5)
                <i class="fa-solid fa-star-half-stroke"></i>
            @else
                <i class="fa-regular fa-star"></i>
            @endif
        @endfor
    </span>
    <span class="small text-muted ms-1">({{ number_format($rating, 1) }})</span>
</div>
