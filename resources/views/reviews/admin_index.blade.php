@push('title')
    Product Reviews & Comments
@endpush

<x-app-layout>

    <div class="adm-page adm-reviews">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Product Reviews &amp; Comments</h1>
                <p class="adm-page-sub">{{ number_format($totalReviews) }} reviews · {{ number_format($totalReplies) }} replies</p>
            </div>
            @if ($selectedProductId || $selectedRating || $search !== '')
                <div class="adm-page-actions">
                    <a href="{{ route('admin.reviews.index') }}" class="btn btn-secondary">Clear Filters</a>
                </div>
            @endif
        </header>

        <div class="row g-3">
            {{-- Left Column: Product-wise Filter List --}}
            <div class="col-lg-4">
                <section class="card adm-panel">
                    <h2 class="adm-panel-title mb-3">Filter by Product</h2>
                    <div class="adm-review-products">
                        <a href="{{ route('admin.reviews.index', array_filter(['rating' => $selectedRating, 'search' => $search !== '' ? $search : null])) }}"
                            aria-current="{{ ! $selectedProductId ? 'true' : 'false' }}" class="adm-review-filter d-flex justify-content-between align-items-center px-2 {{ ! $selectedProductId ? 'active' : '' }}">
                            <span class="fw-semibold small">All Products</span>
                            <span class="adm-review-count">{{ number_format($totalReviews) }}</span>
                        </a>
                        @foreach ($products as $p)
                            <a href="{{ route('admin.reviews.index', array_filter(['product_id' => $p->id, 'rating' => $selectedRating, 'search' => $search !== '' ? $search : null])) }}"
                                aria-current="{{ $selectedProductId === $p->id ? 'true' : 'false' }}" class="adm-review-filter d-flex justify-content-between align-items-center px-2 {{ $selectedProductId === $p->id ? 'active' : '' }}">
                                <div class="text-truncate pe-2">
                                    <div class="small fw-semibold text-truncate">{{ $p->name }}</div>
                                    @if ($p->reviews_count > 0)
                                        <div style="font-size: 11px;" class="text-muted">
                                            ★ {{ number_format((float) $p->reviews_avg_rating, 1) }} avg
                                        </div>
                                    @endif
                                </div>
                                <span class="adm-review-count">{{ (int) $p->reviews_count }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Right Column: Comments & Threaded Replies --}}
            <div class="col-lg-8">
                <section class="card adm-panel">
                    <form method="GET" action="{{ route('admin.reviews.index') }}" class="row g-2 mb-3">
                        @if ($selectedProductId)
                            <input type="hidden" name="product_id" value="{{ $selectedProductId }}">
                        @endif
                        <div class="col-md-6">
                            <input type="text" name="search" aria-label="Search reviews" class="form-control" value="{{ $search }}" placeholder="Search comment, customer, or product...">
                        </div>
                        <div class="col-md-4">
                            <select name="rating" aria-label="Filter by star rating" class="form-select">
                                <option value="">All Star Ratings</option>
                                @for ($s = 5; $s >= 1; $s--)
                                    <option value="{{ $s }}" @selected($selectedRating === $s)>{{ $s }} {{ Str::plural('Star', $s) }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                        </div>
                    </form>

                    @forelse ($reviews as $review)
                        <div class="adm-review-thread">
                            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <strong>{{ $review->user?->name ?? 'Deleted User' }}</strong>
                                        @if ($review->rating)
                                            <span class="adm-review-rating">★ {{ $review->rating }} / 5</span>
                                        @endif
                                        <span class="small text-muted">{{ $review->created_at?->format('j M Y, g:i A') }}</span>
                                    </div>
                                    @if ($review->product)
                                        <div class="small mt-1">
                                            Product: <a href="{{ route('product.show', $review->product_id) }}#reviews" target="_blank" rel="noopener" class="fw-semibold">{{ $review->product->name }}</a>
                                        </div>
                                    @endif
                                </div>
                                @can('delete_review_management')
                                    <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" onsubmit="return confirm('Delete this review and all its replies?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete review">
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>

                            <p class="mt-2 mb-2" style="white-space: pre-line;">{{ $review->comment }}</p>

                            {{-- Replies --}}
                            @if ($review->replies->isNotEmpty())
                                <div class="ms-3 ps-3 border-start mt-2 d-flex flex-column gap-2">
                                    @foreach ($review->replies as $reply)
                                        @php $isStaffReply = $reply->user && ! $reply->user->hasRole('user'); @endphp
                                        <div class="adm-review-reply d-flex justify-content-between align-items-start gap-2">
                                            <div>
                                                <div class="small">
                                                    <strong>{{ $reply->user?->name ?? 'User' }}</strong>
                                                    @if ($isStaffReply)
                                                        <span class="adm-review-team ms-1">Store Team</span>
                                                    @endif
                                                    <span class="text-muted ms-1">{{ $reply->created_at?->format('j M Y, g:i A') }}</span>
                                                </div>
                                                <div class="small mt-1" style="white-space: pre-line;">{{ $reply->comment }}</div>
                                            </div>
                                            @can('delete_review_management')
                                                <form method="POST" action="{{ route('admin.reviews.destroy', $reply) }}" onsubmit="return confirm('Delete this reply?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Delete reply">
                                                        <i class="bx bx-x fs-5"></i>
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @can('reply_review_management')
                                <form method="POST" action="{{ route('admin.reviews.reply', $review) }}" class="d-flex gap-2 mt-3">
                                    @csrf
                                    <input type="text" name="comment" aria-label="Official reply" class="form-control" required maxlength="1000" placeholder="Write an official reply...">
                                    <button type="submit" class="btn btn-sm btn-primary text-nowrap">Reply</button>
                                </form>
                            @endcan
                        </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="bx bx-comment-dots fs-1 d-block mb-2"></i>
                            No reviews or comments found for this filter.
                        </div>
                    @endforelse

                    @if ($reviews->hasPages())
                        <div class="mt-3">
                            {{ $reviews->links() }}
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
