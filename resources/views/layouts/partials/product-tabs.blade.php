@php
    $firstTab = $hasDescription ? 'description' : 'details';
@endphp

<div class="tab-style3" id="sfProductTabs">
    <ul class="nav nav-tabs text-uppercase" role="tablist" aria-label="Product information">
        @if ($hasDescription)
            <li class="nav-item">
                <button class="nav-link active is-active" type="button" role="tab" id="tab-description" data-tab="description" aria-controls="panel-description" aria-selected="true">Description</button>
            </li>
        @endif
        <li class="nav-item">
            <button class="nav-link @if ($firstTab === 'details') active is-active @endif" type="button" role="tab" id="tab-details" data-tab="details" aria-controls="panel-details"
                aria-selected="{{ $firstTab === 'details' ? 'true' : 'false' }}" @if ($firstTab !== 'details') tabindex="-1" @endif>Additional info</button>
        </li>
        @if ($reviewsOn)
            <li class="nav-item">
                <button class="nav-link" type="button" role="tab" id="tab-reviews" data-tab="reviews" aria-controls="panel-reviews" aria-selected="false" tabindex="-1">Reviews ({{ $totalReviews }})</button>
            </li>
        @endif
    </ul>

    <div class="tab-content shop_info_tab entry-main-content pt-25">
        @if ($hasDescription)
            <div class="tab-pane fade show active" role="tabpanel" id="panel-description" aria-labelledby="tab-description" data-tab-panel="description">
                <div style="white-space: pre-line;" class="font-md text-muted">{{ $product->description }}</div>
            </div>
        @endif

        <div class="tab-pane fade show active" role="tabpanel" id="panel-details" aria-labelledby="tab-details" data-tab-panel="details" @if ($firstTab !== 'details') hidden @endif>
            <table class="table table-bordered font-md">
                <tbody>
                    @if ($product->category)
                        <tr><th scope="row" style="width: 220px;">Category</th><td>{{ $product->category->name }}</td></tr>
                    @endif
                    <tr><th scope="row">Availability</th><td>{{ $inStock ? $product->available_qty . ' in stock' : 'Out of stock' }}</td></tr>
                    @foreach ($optionGroups as $group)
                        <tr><th scope="row">{{ $group['name'] }}</th><td>{{ $group['options']->pluck('name')->join(', ') }}</td></tr>
                    @endforeach
                    @if ($product->is_sell_as_a_single_item)
                        <tr><th scope="row">Sold as</th><td>Single item</td></tr>
                    @endif
                </tbody>
            </table>
        </div>

        @if ($reviewsOn)
            <div class="tab-pane fade show active" role="tabpanel" id="panel-reviews" aria-labelledby="tab-reviews" data-tab-panel="reviews" hidden>
                <span id="reviews"></span>
                <div class="comments-area">
                    <div class="row g-4">
                        <div class="col-lg-8">
                            <h4 class="mb-25">Customer reviews</h4>
                            <div class="comment-list">
                                @forelse ($reviews as $review)
                                    <div class="single-comment justify-content-between d-flex mb-25 p-20 border rounded-4">
                                        <div class="user d-flex gap-3 w-100">
                                            <div class="thumb text-center flex-shrink-0" style="width: 64px;">
                                                <img src="{{ $review->user?->profile_picture ? asset('assets/img/avatars/' . $review->user->profile_picture) : asset('assets/img/avatars/avt2.png') }}"
                                                    alt="" class="rounded-circle mb-5" style="width: 52px; height: 52px; object-fit: cover;" loading="lazy" />
                                                <span class="font-xs fw-700 text-brand d-block">{{ $review->user?->name ?? 'Customer' }}</span>
                                            </div>
                                            <div class="desc flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-center mb-10 flex-wrap gap-2">
                                                    <time class="font-xs text-muted" datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('F j, Y') }}</time>
                                                    <x-rating :value="$review->rating" />
                                                </div>
                                                <p class="mb-10">{{ $review->comment }}</p>
                                                @auth
                                                    @if ($review->user_id === auth()->id())
                                                        <button class="btn btn-sm btn-outline-secondary py-1 px-2 font-xs" type="button" data-edit-review="{{ route('reviews.update', $review) }}"
                                                            data-rating="{{ $review->rating }}" data-comment="{{ $review->comment }}">Edit your review</button>
                                                    @endif
                                                @endauth
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-muted">No reviews yet. Be the first to review this product!</p>
                                @endforelse
                            </div>

                            {{ $reviews->links('components.pagination') }}
                        </div>

                        @if ($totalReviews > 0)
                            <div class="col-lg-4">
                                <h4 class="mb-20">Customer ratings</h4>
                                <div class="d-flex align-items-center gap-2 mb-20">
                                    <x-rating :value="$averageRating" />
                                    <h6 class="mb-0">{{ number_format($averageRating, 1) }} out of 5</h6>
                                </div>
                                @for ($star = 5; $star >= 1; $star--)
                                    @php
                                        $starCount = $product->reviews->where('rating', $star)->count();
                                        $starPercent = round(($starCount / $totalReviews) * 100);
                                    @endphp
                                    <div class="progress mb-10" style="height: 18px;">
                                        <span class="px-2 font-xs fw-700 text-heading d-inline-flex align-items-center" style="min-width: 56px;">{{ $star }} star</span>
                                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $starPercent }}%" aria-valuenow="{{ $starPercent }}" aria-valuemin="0" aria-valuemax="100">
                                            @if ($starPercent >= 15){{ $starPercent }}%@endif
                                        </div>
                                    </div>
                                @endfor
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Add Review Form -->
                <div class="comment-form mt-30 pt-25 border-top">
                    @if ($errors->has('rating') || $errors->has('comment'))
                        <p class="sf-review-error text-danger fw-700 mb-15" role="alert">{{ $errors->first('comment') ?: $errors->first('rating') }}</p>
                    @endif

                    @guest
                        <h4 class="mb-15">Add a review</h4>
                        <a class="btn btn-sm" href="{{ route('login') }}">Log in to review</a>
                    @else
                        @if (auth()->user()->hasRole('user'))
                            @if (auth()->user()->hasReviewedProduct($product->id))
                                <p class="text-muted fw-600">You have already reviewed this product.</p>
                            @elseif (! $hasPurchased)
                                <p class="text-muted fw-600">Only customers who bought this product can review it.</p>
                            @else
                                <h4 class="mb-15">Add a review</h4>
                                <form action="{{ route('reviews.store') }}" method="POST" data-review-form class="form-contact comment_form">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <x-star-input id="ratingInput" :value="old('rating', 5)" />
                                    <div class="form-group mb-15">
                                        <label class="visually-hidden" for="comment">Your review</label>
                                        <textarea class="form-control w-100" id="comment" name="comment" rows="8" maxlength="1000" placeholder="Share your experience with this product..." required>{{ old('comment') }}</textarea>
                                    </div>
                                    <button class="btn" type="submit">Submit Review</button>
                                </form>
                            @endif
                        @endif
                    @endguest
                </div>
            </div>
        @endif
    </div>
</div>
