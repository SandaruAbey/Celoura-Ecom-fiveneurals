<div class="sf-account-card">
    <h3 class="sf-account-title">Your Orders</h3>

    @if ($orderCount > 0)
        <ul class="sf-order-filter" aria-label="Filter orders by status">
            <li><a class="{{ $status ? '' : 'is-active' }}" href="{{ route('my.orders') }}" @unless ($status) aria-current="true" @endunless>All Orders</a></li>
            @foreach (\App\Models\Order::STATUS_LABELS as $key => $label)
                <li><a class="{{ $status === $key ? 'is-active' : '' }}" href="{{ route('my.orders', ['status' => $key]) }}" @if ($status === $key) aria-current="true" @endif>{{ $label }}</a></li>
            @endforeach
        </ul>
    @endif

    @if ($orders->isEmpty())
        <div class="sf-shop-empty">
            <span class="sf-shop-empty-icon">@include('layouts.partials.sf-icon', ['name' => 'bag'])</span>
            @if ($orderCount > 0)
                <h4>No orders here</h4>
                <p>You have no orders with this status.</p>
                <a class="sf-order-btn" href="{{ route('my.orders') }}">All Orders</a>
            @else
                <h4>No orders yet</h4>
                <p>When you place an order, you can follow it here.</p>
                <a class="sf-order-btn" href="{{ route('search') }}">Start Shopping</a>
            @endif
        </div>
    @else
        <table class="sf-orders-table">
            <thead>
                <tr>
                    <th scope="col">Order</th>
                    <th scope="col">Date</th>
                    <th scope="col">Status</th>
                    <th scope="col">Total</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    @php $itemCount = $order->orderItems->sum('quantity'); @endphp
                    <tr class="sf-orders-row">
                        <td data-label="Order">#{{ $order->id }}</td>
                        <td data-label="Date">{{ $order->created_at->format('j F Y') }}</td>
                        <td data-label="Status">{{ $order->statusLabel() }}</td>
                        <td data-label="Total">{{ $order->money($order->total_amount) }} for {{ $itemCount }} {{ \Illuminate\Support\Str::plural('item', $itemCount) }}</td>
                        <td class="is-action">
                            <button class="sf-text-btn" type="button" data-sf-order-toggle aria-expanded="false" aria-controls="sfOrder{{ $order->id }}">View</button>
                        </td>
                    </tr>
                    <tr class="sf-orders-detail" id="sfOrder{{ $order->id }}" hidden>
                        <td colspan="5">
                            @include('layouts.partials.order-lines', ['order' => $order])

                            <div class="sf-orders-detail-grid">
                                <div>
                                    <h6>Delivery Address</h6>
                                    @include('layouts.partials.order-address', ['order' => $order])
                                </div>
                                <div>
                                    <h6>Progress</h6>
                                    @include('layouts.partials.order-steps', ['order' => $order])
                                </div>
                                <div>
                                    <h6>Order Summary</h6>
                                    @include('layouts.partials.order-totals', ['order' => $order])
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $orders->links('components.pagination') }}
    @endif
</div>
