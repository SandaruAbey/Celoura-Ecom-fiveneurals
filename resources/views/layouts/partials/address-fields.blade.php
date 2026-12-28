{{-- The delivery address, the same at checkout and in the account. Goes inside .sf-field-grid. Set 'labels' to true for visible labels. --}}
@php
    $labels = $labels ?? false;
    $labelClass = $labels ? 'sf-label' : 'visually-hidden';
    $selectedCountry = old('country', array_key_exists($info->country ?? '', config('shop.countries')) ? $info->country : config('shop.default_country'));
    $selectedState = old('state', $info->state ?? '');
@endphp

@include('layouts.partials.checkout-field', ['name' => 'first_name', 'label' => 'First name', 'required' => true, 'value' => old('first_name', $info->first_name ?? ''), 'auto' => 'given-name', 'labelClass' => $labelClass])
@include('layouts.partials.checkout-field', ['name' => 'last_name', 'label' => 'Last name', 'required' => true, 'value' => old('last_name', $info->last_name ?? ''), 'auto' => 'family-name', 'labelClass' => $labelClass])
@include('layouts.partials.checkout-field', ['name' => 'address', 'label' => 'Street address', 'required' => true, 'value' => old('address', $info->address ?? ''), 'auto' => 'address-line1', 'labelClass' => $labelClass])
@include('layouts.partials.checkout-field', ['name' => 'address_line2', 'label' => 'Apartment, unit, etc. (optional)', 'required' => false, 'value' => old('address_line2', ''), 'auto' => 'address-line2', 'labelClass' => $labelClass])

<div class="sf-field">
    <label class="{{ $labelClass }}" for="country">Country</label>
    <select class="sf-input" id="country" name="country" autocomplete="country" required>
        @foreach (config('shop.countries') as $code => $countryName)
            <option value="{{ $code }}" @selected($selectedCountry === $code)>{{ $countryName }}</option>
        @endforeach
    </select>
    @error('country')<p class="sf-field-error">{{ $message }}</p>@enderror
</div>

{{-- Australia gets a list of its states; other countries type theirs. Only one is ever sent. --}}
<div class="sf-field" id="sfStateField">
    <label class="{{ $labelClass }}" for="stateSelect" @if ($selectedCountry !== 'AU') hidden @endif>State</label>
    <select class="sf-input" id="stateSelect" name="state" autocomplete="address-level1" required @disabled($selectedCountry !== 'AU') @if ($selectedCountry !== 'AU') hidden @endif>
        <option value="">State / Territory *</option>
        @foreach (config('shop.australian_states') as $code => $stateName)
            <option value="{{ $code }}" @selected($selectedState === $code)>{{ $stateName }}</option>
        @endforeach
    </select>
    <label class="{{ $labelClass }}" for="stateText" @if ($selectedCountry === 'AU') hidden @endif>State or region</label>
    <input class="sf-input" type="text" id="stateText" name="state" value="{{ $selectedCountry !== 'AU' ? $selectedState : '' }}" placeholder="State / Region *" autocomplete="address-level1" maxlength="100" required @disabled($selectedCountry === 'AU') @if ($selectedCountry === 'AU') hidden @endif>
    @error('state')<p class="sf-field-error">{{ $message }}</p>@enderror
</div>

@include('layouts.partials.checkout-field', ['name' => 'city', 'label' => 'City / Suburb', 'required' => true, 'value' => old('city', $info->city ?? ''), 'auto' => 'address-level2', 'labelClass' => $labelClass])

<div class="sf-field">
    <label class="{{ $labelClass }}" for="zip">Postcode</label>
    <input class="sf-input" type="text" id="zip" name="zip" value="{{ old('zip', $info->zip ?? '') }}" placeholder="Postcode" autocomplete="postal-code" maxlength="20" inputmode="text">
    @error('zip')<p class="sf-field-error">{{ $message }}</p>@enderror
</div>

@include('layouts.partials.checkout-field', ['name' => 'phone', 'label' => 'Phone', 'required' => true, 'type' => 'tel', 'value' => old('phone', $info->phone ?? ''), 'auto' => 'tel', 'labelClass' => $labelClass])
