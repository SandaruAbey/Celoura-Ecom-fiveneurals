@php
    $firstTab = $hasDescription ? 'description' : 'details';
    $canDeleteAnyReview = auth()->check() && auth()->user()->can('delete_review_management');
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
                <button class="nav-link" type="button" role="tab" id="tab-reviews" data-tab="reviews" aria-controls="panel-reviews" aria-selected="false" tabindex="-1">Reviews &amp; Comments ({{ $totalReviews }})</button>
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
                            <h4 class="mb-25">Customer Reviews &amp; Comments</h4>
                            <div class="comment-list">
                                @forelse ($reviews as $review)
                                    <div class="single-comment mb-25 p-20 border rounded-4 bg-white">
                                        <div class="user d-flex gap-3 w-100">
                                            <div class="thumb text-center flex-shrink-0" style="width: 64px;">
                                                <img src="{{ $review->user?->profile_picture ? asset('assets/img/avatars/' . $review->user->profile_picture) : asset('assets/img/avatars/avt2.png') }}"
                                                    alt="" class="rounded-circle mb-5" style="width: 48px; height: 48px; object-fit: cover;" loading="lazy" />
                                                <span class="font-xs fw-700 text-brand d-block text-truncate">{{ $review->user?->name ?? 'Customer' }}</span>
                                            </div>
                                            <div class="desc flex-grow-1 min-w-0">
                                                <div class="d-flex justify-content-between align-items-center mb-10 flex-wrap gap-2">
                                                    <time class="font-xs text-muted" datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('F j, Y') }}</time>
                                                    @if ($review->rating)
                                                        <x-rating :value="$review->rating" />
                                                    @endif
                                                </div>
                                                <p class="mb-10" style="white-space: pre-line;">{{ $review->comment }}</p>

                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    @auth
                                                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 font-xs js-toggle-reply" data-reply-target="replyBox-{{ $review->id }}">
                                                            <i class="fa-solid fa-reply me-1"></i>Reply
                                                        </button>
                                                        @if ($review->user_id === auth()->id())
                                                            <button class="btn btn-sm btn-outline-secondary py-1 px-2 font-xs" type="button" data-edit-review="{{ route('reviews.update', $review) }}"
                                                                data-rating="{{ $review->rating }}" data-comment="{{ $review->comment }}">Edit your review</button>
                                                        @endif
                                                        @if ($review->user_id === auth()->id() || $canDeleteAnyReview)
                                                            <form method="POST" action="{{ route('reviews.destroy', $review) }}" class="d-inline" onsubmit="return confirm('Delete this comment?');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2 font-xs">Delete</button>
                                                            </form>
                                                        @endif
                                                    @endauth
                                                </div>

                                                {{-- Threaded Replies --}}
                                                @if ($review->replies && $review->replies->isNotEmpty())
                                                    <div class="mt-15 ps-3 d-flex flex-column gap-2" style="border-left: 3px solid #F82BA9;">
                                                        @foreach ($review->replies as $reply)
                                                            @php $isTeam = $reply->user && ! $reply->user->hasRole('user'); @endphp
                                                            <div class="p-15 rounded-3" style="background: #FFF7FC;">
                                                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-5">
                                                                    <div class="d-flex align-items-center gap-2">
                                                                        <strong class="font-xs" style="color: #160E4B;">{{ $reply->user?->name ?? 'User' }}</strong>
                                                                        @if ($isTeam)
                                                                            <span class="badge" style="background: #F82BA9; color: #FFFFFF; font-size: 10px;">Official Reply</span>
                                                                        @endif
                                                                        <span class="font-xs text-muted">{{ $reply->created_at->format('M j, Y') }}</span>
                                                                    </div>
                                                                    @auth
                                                                        @if ($reply->user_id === auth()->id() || $canDeleteAnyReview)
                                                                            <form method="POST" action="{{ route('reviews.destroy', $reply) }}" class="d-inline" onsubmit="return confirm('Delete this reply?');">
                                                                                @csrf
                                                                                @method('DELETE')
                                                                                <button type="submit" class="btn btn-sm btn-link text-danger p-0 font-xs">Delete</button>
                                                                            </form>
                                                                        @endif
                                                                    @endauth
                                                                </div>
                                                                <p class="mb-0 font-sm" style="white-space: pre-line;">{{ $reply->comment }}</p>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif

                                                {{-- Inline Reply Form --}}
                                                @auth
                                                    <form method="POST" action="{{ route('reviews.reply', $review) }}" id="replyBox-{{ $review->id }}" class="mt-15" data-review-form hidden>
                                                        @csrf
                                                        <div class="d-flex gap-2">
                                                            <input type="text" name="comment" class="form-control form-control-sm" maxlength="1000" required placeholder="Write a reply...">
                                                            <button type="submit" class="btn btn-sm text-nowrap">Post Reply</button>
                                                        </div>
                                                    </form>
                                                @endauth
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-muted">No reviews or comments yet. Be the first to share your thoughts!</p>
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
                                    <div class="progress mb-10" style="height: 18px; background: #FEEDF7;">
                                        <span class="px-2 font-xs fw-700 text-heading d-inline-flex align-items-center" style="min-width: 56px;">{{ $star }} star</span>
                                        <div class="progress-bar" role="progressbar" style="width: {{ $starPercent }}%; background-color: #F82BA9;" aria-valuenow="{{ $starPercent }}" aria-valuemin="0" aria-valuemax="100">
                                            @if ($starPercent >= 15){{ $starPercent }}%@endif
                                        </div>
                                    </div>
                                @endfor
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Add Rating & Comment Form -->
                <div class="comment-form mt-30 pt-25 border-top">
                    @if ($errors->has('rating') || $errors->has('comment'))
                        <p class="sf-review-error text-danger fw-700 mb-15" role="alert">{{ $errors->first('comment') ?: $errors->first('rating') }}</p>
                    @endif

                    @guest
                        <h4 class="mb-15">Add a rating &amp; comment</h4>
                        <a class="btn btn-sm" href="{{ route('login') }}">Log in to review</a>
                    @else
                        @if (auth()->user()->hasReviewedProduct($product->id))
                            <p class="text-muted fw-600">You have already rated this product. You can edit your review or reply to comments above.</p>
                        @else
                            <h4 class="mb-15">Rate &amp; Comment on this Product</h4>
                            <form action="{{ route('reviews.store') }}" method="POST" data-review-form class="form-contact comment_form">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <x-star-input id="ratingInput" :value="old('rating')" />
                                <div class="form-group mb-15 mt-10">
                                    <label class="visually-hidden" for="comment">Your comment</label>
                                    <textarea class="form-control w-100" id="comment" name="comment" rows="5" maxlength="1000" placeholder="Share your rating, feedback, or question about this product..." required>{{ old('comment') }}</textarea>
                                </div>
                                <button class="btn" type="submit">Submit Rating &amp; Comment</button>
                            </form>
                        @endif
                    @endguest
                </div>
            </div>
        @endif
    </div>
</div>

<script>
    (function () {
        document.querySelectorAll('.js-toggle-reply').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const box = document.getElementById(btn.dataset.replyTarget);
                if (!box) return;
                box.hidden = !box.hidden;
                if (!box.hidden) {
                    box.querySelector('input[name="comment"]')?.focus();
                }
            });
        });
    })();
</script>
