@php $customer = $order->customerInfo; @endphp
@if ($customer)
    <address class="sf-account-address">
        {{ $customer->first_name }} {{ $customer->last_name }}<br>
        {{ $customer->address }}<br>
        {{ $customer->city }}, {{ $customer->state }} {{ $customer->zip }}<br>
        {{ $customer->countryName() }}<br>
        Phone: {{ $customer->phone }}
    </address>
@endif
