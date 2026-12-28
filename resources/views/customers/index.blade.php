@push('title')
    Customers
@endpush

@php
    $filtered = $search !== '' || $status !== '';
    // Totals are in the base currency. Each order shows in its own.
    $money = fn ($amount) => \App\Models\Currency::base()->format($amount);
    $sorts = ['newest' => 'Newest first', 'oldest' => 'Oldest first', 'spent' => 'Most spent', 'orders' => 'Most orders', 'recent' => 'Ordered most recently', 'name' => 'Name A to Z'];
@endphp

<x-app-layout>
    <x-admin-toasts />

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <h1 class="ad-page-title">Customers</h1>
                <p class="ad-page-sub">
                    {{ number_format($total) }} {{ Str::plural('customer', $total) }}@if ($blocked > 0), {{ number_format($blocked) }} blocked @endif
                </p>
            </div>
            <div class="ad-page-actions">
                <a class="btn btn-secondary" href="{{ route('customers.export', request()->query()) }}">
                    <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                </a>
            </div>
        </header>

        <section class="card ad-panel" aria-label="All customers">
            <form class="ad-toolbar" method="GET" action="{{ route('customers') }}" role="search">
                <div class="ad-search">
                    <label class="visually-hidden" for="customerSearch">Search customers</label>
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <input class="form-control" type="search" id="customerSearch" name="search" value="{{ $search }}" placeholder="Search by name, email or phone">
                </div>
                <div class="ad-filter">
                    <label class="visually-hidden" for="customerStatus">Status</label>
                    <select class="form-select" id="customerStatus" name="status">
                        <option value="">All customers</option>
                        <option value="active" @selected($status === 'active')>Active</option>
                        <option value="blocked" @selected($status === 'blocked')>Blocked</option>
                        <option value="unverified" @selected($status === 'unverified')>Email not verified</option>
                    </select>
                </div>
                <div class="ad-filter">
                    <label class="visually-hidden" for="customerSort">Sort</label>
                    <select class="form-select" id="customerSort" name="sort">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-secondary" type="submit">Search</button>
                @if ($filtered || $sort !== 'newest')
                    <a class="btn btn-link ad-clear" href="{{ route('customers') }}">Clear</a>
                @endif
            </form>

            @if ($customers->isNotEmpty())
                <div class="table-responsive">
                    <table class="table ad-table ad-table-fit align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Customer</th>
                                <th scope="col" class="ad-hide-md">Phone</th>
                                <th scope="col" class="text-end ad-hide-sm">Orders</th>
                                <th scope="col" class="text-end">Spent</th>
                                <th scope="col" class="ad-hide-lg">Last order</th>
                                <th scope="col" class="ad-hide-lg">Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($customers as $customer)
                                <tr>
                                    <td>
                                        <div class="ad-product">
                                            <x-admin-avatar :user="$customer" />
                                            <div class="ad-product-info">
                                                <span class="d-flex flex-wrap align-items-center gap-2">
                                                    <a class="ad-product-name stretched-link" href="{{ route('customers.show', $customer->id) }}">{{ $customer->name }}</a>
                                                    @if ($customer->is_blocked)
                                                        <span class="badge bg-danger">Blocked</span>
                                                    @endif
                                                </span>
                                                <span class="ad-product-meta text-break">{{ $customer->email }}</span>
                                                <span class="ad-product-meta ad-show-sm">{{ number_format($customer->placed_orders_count) }} {{ Str::plural('order', $customer->placed_orders_count) }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="ad-hide-md text-nowrap">{{ $customer->customerInfo?->phone ?: '—' }}</td>
                                    <td class="text-end ad-num ad-hide-sm">{{ number_format($customer->placed_orders_count) }}</td>
                                    <td class="text-end ad-num text-nowrap">{{ $money($customer->spent ?? 0) }}</td>
                                    <td class="ad-hide-lg text-nowrap">
                                        @if ($customer->last_order_at)
                                            <time datetime="{{ \Illuminate\Support\Carbon::parse($customer->last_order_at)->toDateString() }}">{{ \Illuminate\Support\Carbon::parse($customer->last_order_at)->format('j M Y') }}</time>
                                        @else
                                            <span class="ad-product-meta">No orders</span>
                                        @endif
                                    </td>
                                    <td class="ad-hide-lg text-nowrap">
                                        <time datetime="{{ $customer->created_at->toDateString() }}">{{ $customer->created_at->format('j M Y') }}</time>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="ad-panel-note mt-3 mb-0">Orders count placed orders. Spent leaves out cancelled orders and unfinished card payments.</p>

                @if ($customers->hasPages())
                    <div class="ad-pager">{{ $customers->links() }}</div>
                @endif
            @elseif ($filtered)
                <div class="ad-empty">
                    <i class="bx bx-search-alt" aria-hidden="true"></i>
                    <p>No customers match your search.</p>
                    <a class="btn btn-secondary" href="{{ route('customers') }}">Clear search</a>
                </div>
            @else
                <div class="ad-empty">
                    <i class="bx bx-user" aria-hidden="true"></i>
                    <p>No customers yet. They appear here when they create an account.</p>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
