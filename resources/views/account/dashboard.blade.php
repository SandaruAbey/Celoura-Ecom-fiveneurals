<div class="sf-account-card">
    <h3 class="sf-account-title">Hello {{ $user->name }}!</h3>
    <p class="sf-account-text">
        From your account dashboard you can easily check and view your
        <a class="sf-link" href="{{ route('my.orders') }}" data-sf-tab="orders">recent orders</a>,
        manage your <a class="sf-link" href="{{ route('my.profile', ['tab' => 'address']) }}" data-sf-tab="address">delivery address</a>
        and <a class="sf-link" href="{{ route('my.profile', ['tab' => 'details']) }}" data-sf-tab="details">edit your password and account details.</a>
    </p>

    <dl class="sf-account-stats">
        <div>
            <dt>Orders</dt>
            <dd>{{ $orderCount }}</dd>
        </div>
        <div>
            <dt>Total spent</dt>
            <dd>{{ money()->format($totalSpent) }}</dd>
        </div>
        <div>
            <dt>Member since</dt>
            <dd>{{ $user->created_at->format('M Y') }}</dd>
        </div>
    </dl>
</div>
