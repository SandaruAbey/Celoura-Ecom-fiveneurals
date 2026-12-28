@php $editing = $errors->hasAny(['first_name', 'last_name', 'phone', 'address', 'address_line2', 'city', 'state', 'zip', 'country']); @endphp

<div class="sf-account-card">
    <h3 class="sf-account-title">Delivery Address</h3>

    <div id="sfAddressView" @if ($editing) hidden @endif>
        @if ($info)
            <address class="sf-account-address">
                {{ $info->first_name }} {{ $info->last_name }}<br>
                {{ $info->address }}<br>
                {{ $info->city }}, {{ $info->state }} {{ $info->zip }}<br>
                {{ $info->countryName() }}<br>
                Phone: {{ $info->phone }}
            </address>
        @else
            <p class="sf-account-text">You have not saved an address yet. Saving one fills it in for you at checkout.</p>
        @endif
        <button class="sf-text-btn" type="button" id="sfAddressEdit">{{ $info ? 'Edit' : 'Add address' }}</button>
    </div>

    <form class="sf-account-form" id="sfAddressForm" method="POST" action="{{ route('my.profile.address') }}" @unless ($editing) hidden @endunless>
        @csrf
        <div class="sf-field-grid">
            @include('layouts.partials.address-fields', ['info' => $info, 'labels' => true])
        </div>
        <div class="sf-account-form-actions">
            <button class="sf-btn-fill" type="submit">Save Address</button>
            <button class="sf-text-btn" type="button" id="sfAddressCancel">Cancel</button>
        </div>
    </form>
</div>
