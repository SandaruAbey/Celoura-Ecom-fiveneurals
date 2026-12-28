@push('title')
    Orders
@endpush

@php
    $filtered = $search !== '' || $payment !== '';
    $tabUrl = fn ($key) => route('orders', array_filter([
        'order_status' => $key !== 'unfinished' ? $key : null,
        'view' => $key === 'unfinished' ? 'unfinished' : null,
    ]));
    $badge = ['pending' => 'bg-warning', 'shipped' => 'bg-info', 'delivered' => 'bg-success', 'cancelled' => 'bg-secondary'];
@endphp

<x-app-layout>
    <x-admin-toasts />

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <h1 class="ad-page-title">Orders</h1>
                <p class="ad-page-sub">
                    {{ number_format($tabCounts['']) }} {{ Str::plural('order', $tabCounts['']) }}@if ($tabCounts['pending'] > 0), {{ number_format($tabCounts['pending']) }} to ship @endif
                </p>
            </div>
            <div class="ad-page-actions">
                <a class="btn btn-secondary" href="{{ route('orders.export', request()->query()) }}">
                    <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                </a>
            </div>
        </header>

        <nav class="ad-tabs" aria-label="Order status">
            @foreach ($tabs as $key => $label)
                @continue($key === 'unfinished' && $tabCounts['unfinished'] === 0 && $tab !== 'unfinished')
                <a href="{{ $tabUrl($key) }}" @class(['is-active' => $tab === $key]) @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ad-tab-count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <section class="card ad-panel" aria-label="{{ $tabs[$tab] }} orders">
            @if ($tab === 'unfinished')
                <p class="ad-panel-note mt-0 mb-3">Card payments the customer started but did not finish. They took no stock and are not counted in sales. Delete them once you no longer need them.</p>
            @endif

            <form class="ad-toolbar" method="GET" action="{{ route('orders') }}" role="search">
                @if ($tab === 'unfinished')
                    <input type="hidden" name="view" value="unfinished">
                @elseif ($tab !== '')
                    <input type="hidden" name="order_status" value="{{ $tab }}">
                @endif
                <div class="ad-search">
                    <label class="visually-hidden" for="orderSearch">Search orders</label>
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <input class="form-control" type="search" id="orderSearch" name="search" value="{{ $search }}" placeholder="Order number, name, email or phone">
                </div>
                @unless ($tab === 'unfinished')
                    <div class="ad-filter">
                        <label class="visually-hidden" for="orderPayment">Payment</label>
                        <select class="form-select" id="orderPayment" name="payment_status">
                            <option value="">Paid and not paid</option>
                            <option value="paid" @selected($payment === 'paid')>Paid</option>
                            <option value="pending" @selected($payment === 'pending')>Not paid</option>
                        </select>
                    </div>
                @endunless
                <div class="ad-filter">
                    <label class="visually-hidden" for="orderSort">Sort by</label>
                    <select class="form-select" id="orderSort" name="sort">
                        @foreach ($sorts as $key => $label)
                            <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-secondary" type="submit">Search</button>
                @if ($filtered)
                    <a class="btn btn-link ad-clear" href="{{ $tabUrl($tab) }}">Clear</a>
                @endif
            </form>

            @if ($orders->isNotEmpty())
                <div class="table-responsive">
                    <table class="table ad-table ad-table-fit align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Order</th>
                                <th scope="col" class="ad-hide-md">Date</th>
                                <th scope="col">Customer</th>
                                <th scope="col" class="ad-hide-lg text-end">Items</th>
                                <th scope="col" class="text-end">Total</th>
                                <th scope="col" class="ad-hide-sm">Payment</th>
                                <th scope="col" class="ad-hide-sm">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                @php($status = $order->statusKey())
                                <tr>
                                    <td class="text-nowrap">
                                        <a class="ad-order-link stretched-link" href="{{ route('orders.show', $order->id) }}">#{{ $order->id }}</a>
                                        <span class="ad-product-meta ad-show-md">{{ $order->created_at->format('j M Y') }}</span>
                                        <span class="badge {{ $badge[$status] }} ad-show-sm mt-1">{{ $order->statusLabel() === 'Processing' ? 'To ship' : $order->statusLabel() }}</span>
                                    </td>
                                    <td class="ad-hide-md text-nowrap">
                                        <span class="d-block">{{ $order->created_at->format('j M Y') }}</span>
                                        <span class="ad-product-meta">{{ $order->created_at->format('g:i A') }}</span>
                                    </td>
                                    <td>
                                        <span class="d-block ad-order-customer">{{ $order->customerName() }}</span>
                                        @if ($order->customerInfo?->country)
                                            <span class="ad-product-meta ad-hide-sm">{{ $order->customerInfo->city ? $order->customerInfo->city.', ' : '' }}{{ $order->customerInfo->countryName() }}</span>
                                        @endif
                                    </td>
                                    <td class="ad-hide-lg text-end ad-num">{{ (int) $order->item_count }}</td>
                                    <td class="text-end text-nowrap ad-num">{{ $order->money($order->total_amount) }}</td>
                                    <td class="ad-hide-sm text-nowrap">
                                        <span class="badge {{ $order->isPaid() ? 'bg-success' : 'bg-warning' }}">{{ $order->isPaid() ? 'Paid' : 'Not paid' }}</span>
                                        <span class="ad-product-meta d-block">{{ $order->paymentLabel() }}</span>
                                    </td>
                                    <td class="text-nowrap ad-hide-sm">
                                        <span class="badge {{ $badge[$status] }}">{{ $order->statusLabel() === 'Processing' ? 'To ship' : $order->statusLabel() }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($orders->hasPages())
                    <div class="ad-pager">{{ $orders->links() }}</div>
                @endif
            @elseif ($filtered)
                <div class="ad-empty">
                    <i class="bx bx-search-alt" aria-hidden="true"></i>
                    <p>No orders match your search.</p>
                    <a class="btn btn-secondary" href="{{ $tabUrl($tab) }}">Clear search</a>
                </div>
            @else
                <div class="ad-empty">
                    <i class="bx bx-receipt" aria-hidden="true"></i>
                    <p>{{ $tab === '' ? 'No orders yet. They will appear here as customers buy.' : 'No orders here right now.' }}</p>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
