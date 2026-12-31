@push('title')
    {{ $customer->name }}
@endpush

@php
    // Totals are in the base currency. Each order shows in its own.
    $money = fn ($amount) => \App\Models\Currency::base()->format($amount);
    $badge = ['pending' => 'bg-warning', 'shipped' => 'bg-info', 'delivered' => 'bg-success', 'cancelled' => 'bg-secondary'];
    $canBlock = auth()->user()->can('block_customer_management');
    $canSeeOrders = auth()->user()->can('view_order_management');
    $phone = $customer->customerInfo?->phone ?: $address?->phone;
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head adm-person-top">
            <div class="adm-person-head">
                <x-admin-avatar :user="$customer" :size="56" />
                <div>
                    <a class="adm-back" href="{{ route('customers') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Customers</a>
                    <h1 class="adm-page-title d-flex flex-wrap align-items-center gap-2">
                        {{ $customer->name }}
                        @if ($customer->is_blocked)
                            <span class="badge bg-danger adm-title-badge">Blocked</span>
                        @endif
                        @if ($awaitingApproval)
                            <span class="badge bg-warning adm-title-badge">Awaiting approval</span>
                        @endif
                    </h1>
                    <p class="adm-page-sub">Customer since {{ $customer->created_at->format('j M Y') }}</p>
                </div>
            </div>
            @if ($canBlock || auth()->user()->can('reset_password_user_management'))
                <div class="adm-page-actions">
                    @can('reset_password_user_management')
                        <button class="btn btn-secondary" type="button" data-bs-toggle="modal" data-bs-target="#resetUserPasswordModal">
                            <i class="bx bx-key me-1" aria-hidden="true"></i>Reset Password
                        </button>
                    @endcan
                    @if ($canBlock && $awaitingApproval)
                        <form method="POST" action="{{ route('customers.approve', $customer->id) }}">
                            @csrf
                            <button class="btn btn-primary" type="submit"><i class="bx bx-check me-1" aria-hidden="true"></i>Approve sign-up</button>
                        </form>
                    @endif
                    @if ($canBlock)
                        <button class="btn {{ $customer->is_blocked ? 'btn-primary' : 'btn-outline-danger' }}" type="button" data-bs-toggle="modal" data-bs-target="#blockCustomer">
                            <i class="bx {{ $customer->is_blocked ? 'bx-lock-open-alt' : 'bx-block' }} me-1" aria-hidden="true"></i>{{ $customer->is_blocked ? 'Unblock' : 'Block customer' }}
                        </button>
                    @endif
                </div>
            @endif
        </header>

        <section class="adm-stat-row" aria-label="Summary">
            <div class="card adm-panel adm-stat">
                <span class="adm-stat-label">Orders</span>
                <span class="adm-stat-value">{{ number_format($stats['orders']) }}</span>
                @if ($stats['cancelled'] > 0)
                    <span class="adm-stat-note">{{ $stats['cancelled'] }} cancelled</span>
                @endif
            </div>
            <div class="card adm-panel adm-stat">
                <span class="adm-stat-label">Total spent</span>
                <span class="adm-stat-value">{{ $money($stats['spent']) }}</span>
            </div>
            <div class="card adm-panel adm-stat">
                <span class="adm-stat-label">Average order</span>
                <span class="adm-stat-value">{{ $stats['average'] !== null ? $money($stats['average']) : '—' }}</span>
            </div>
            <div class="card adm-panel adm-stat">
                <span class="adm-stat-label">Last order</span>
                <span class="adm-stat-value">{{ $stats['last']?->format('j M Y') ?? '—' }}</span>
                @if ($stats['last'])
                    <span class="adm-stat-note">{{ $stats['last']->diffForHumans() }}</span>
                @endif
            </div>
        </section>

        <div class="adm-form-grid adm-person-grid">
            <section class="card adm-panel" aria-labelledby="ordersTitle">
                <div class="adm-panel-head mb-3">
                    <h2 class="adm-panel-title" id="ordersTitle">Orders</h2>
                    @if ($canSeeOrders && $orders->isNotEmpty())
                        <a class="adm-panel-link" href="{{ route('orders', ['search' => $customer->email]) }}">Open in Orders</a>
                    @endif
                </div>

                @if ($orders->isEmpty())
                    <div class="adm-empty adm-empty-sm">
                        <i class="bx bx-receipt" aria-hidden="true"></i>
                        <p>No orders yet.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table adm-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Order</th>
                                    <th scope="col" class="adm-hide-md">Items</th>
                                    <th scope="col" class="text-end">Total</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    @php $status = $order->statusKey(); @endphp
                                    <tr>
                                        <td class="text-nowrap">
                                            @if ($canSeeOrders)
                                                <a class="adm-order-link stretched-link" href="{{ route('orders.show', $order->order_uuid) }}">{{ $order->orderNumber() }}</a>
                                            @else
                                                <span class="adm-order-link">{{ $order->orderNumber() }}</span>
                                            @endif
                                            <span class="adm-product-meta">{{ $order->created_at->format('j M Y') }}</span>
                                        </td>
                                        <td class="adm-hide-md">{{ $order->order_items_count }} {{ Str::plural('item', $order->order_items_count) }}</td>
                                        <td class="text-end adm-num text-nowrap">{{ $order->money($order->total_amount) }}</td>
                                        <td>
                                            @if (! $order->isPlaced())
                                                <span class="badge bg-light text-dark" title="Card payment never finished">Unfinished payment</span>
                                            @else
                                                <span class="badge {{ $badge[$status] }}">{{ $order->statusLabel() === 'Processing' ? 'To ship' : $order->statusLabel() }}</span>
                                                @unless ($order->isPaid() || $order->isCancelled())
                                                    <span class="badge bg-warning">Not paid</span>
                                                @endunless
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($orders->hasPages())
                        <div class="adm-pager">
                            {{ $orders->links('pagination::bootstrap-5') }}
                        </div>
                    @endif
                @endif
            </section>

            <div class="adm-form-side">
                <section class="card adm-panel" aria-labelledby="contactTitle">
                    <h2 class="adm-panel-title mb-3" id="contactTitle">Contact</h2>
                    <ul class="adm-order-contact">
                        <li>
                            <i class="bx bx-envelope" aria-hidden="true"></i>
                            <a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a>
                        </li>
                        <li class="adm-product-meta">
                            <i class="bx {{ $customer->email_verified_at ? 'bx-check-circle' : 'bx-error-circle' }}" aria-hidden="true"></i>
                            {{ $customer->email_verified_at ? 'Email verified' : 'Email not verified' }}
                        </li>
                        @if ($phone)
                            <li>
                                <i class="bx bx-phone" aria-hidden="true"></i>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a>
                            </li>
                        @endif
                    </ul>
                </section>

                <section class="card adm-panel" aria-labelledby="addressTitle">
                    <h2 class="adm-panel-title mb-1" id="addressTitle">Address</h2>
                    @if ($address?->address)
                        <p class="adm-panel-note mt-0 mb-3">{{ $addressFromOrder ? 'From their latest order. They have not saved one.' : 'Saved on their account.' }}</p>
                        <address class="mb-0 adm-address">
                            {{ trim(($address->first_name ?? '').' '.($address->last_name ?? '')) ?: $customer->name }}<br>
                            {{ $address->address }}<br>
                            {{ collect([$address->city, $address->state, $address->zip])->filter()->join(', ') }}
                            @if ($address->country)
                                <br>{{ $address->countryName() }}
                            @endif
                        </address>
                    @else
                        <p class="adm-panel-note mt-2 mb-0">No address yet.</p>
                    @endif
                </section>

                @if ($customer->is_blocked)
                    <section class="card adm-panel adm-panel-warn">
                        <h2 class="adm-panel-title mb-1">Blocked</h2>
                        <p class="adm-panel-note mb-0">This customer cannot sign in or order. Past orders are not affected.</p>
                    </section>
                @endif
            </div>
        </div>
    </div>

    @if ($canBlock)
        <div class="modal fade" id="blockCustomer" tabindex="-1" aria-labelledby="blockCustomerTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('customers.block.unblock', $customer->id) }}">
                    @csrf
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="blockCustomerTitle">{{ $customer->is_blocked ? "Unblock {$customer->name}?" : "Block {$customer->name}?" }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">
                            @if ($customer->is_blocked)
                                They will be able to sign in and order again.
                            @else
                                They will be signed out straight away and cannot sign in or place orders. Their past orders stay as they are. You can unblock them at any time.
                            @endif
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn {{ $customer->is_blocked ? 'btn-primary' : 'btn-danger' }}">{{ $customer->is_blocked ? 'Unblock' : 'Block customer' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @can('reset_password_user_management')
        @include('user.partials.reset-password-modal', ['targetUser' => $customer])
    @endcan
</x-app-layout>
