@php
    $notes = [
        'cash_on_delivery' => 'Only offered for addresses in Sri Lanka, and collected in '.$base->code.'.',
        'direct_payment' => 'Customer transfers directly to your bank account and submits bank name, date, amount, reference number, and slip at checkout. Confirm payment inside the order.',
        'payhere' => 'Card payments through PayHere. Other currencies only work if PayHere switches them on for your account.',
        'stripe' => 'Card payments through Stripe, in the customer\'s currency.',
    ];
@endphp

<form class="adm-settings-body" method="POST" action="{{ route('configurations.payments') }}" id="adEditForm" novalidate data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}">
    @csrf
    @method('PUT')
    <section class="card adm-panel">
        <h2 class="adm-panel-title mb-1">Payments</h2>
        <p class="adm-panel-note mt-0 mb-4">The ways to pay offered at checkout. The name is what customers see, such as "Card payment" or "Direct Bank Transfer".</p>

        @error('payments')
            <div class="alert alert-danger py-2 mb-3" role="alert">{{ $message }}</div>
        @enderror

        @foreach ($paymentOptions as $option)
            @php $prefix = "payments.{$option->id}"; @endphp
            <div class="adm-setting-row">
                <div class="form-check form-switch m-0">
                    <input type="hidden" name="payments[{{ $option->id }}][is_active]" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="pay{{ $option->id }}" name="payments[{{ $option->id }}][is_active]" value="1"
                        @checked(old("{$prefix}.is_active", $option->is_active)) @disabled(! $canEdit) aria-label="Offer {{ $option->name }}">
                </div>
                <div class="flex-grow-1" style="min-width: 220px">
                    <label class="visually-hidden" for="payName{{ $option->id }}">Name customers see</label>
                    <input class="form-control @error("{$prefix}.name") is-invalid @enderror" type="text" id="payName{{ $option->id }}" name="payments[{{ $option->id }}][name]"
                        value="{{ old("{$prefix}.name", $option->name) }}" maxlength="60" @disabled(! $canEdit)>
                    @error("{$prefix}.name")
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    @if (isset($notes[$option->slug]))
                        <div class="form-text">{{ $notes[$option->slug] }}</div>
                    @endif
                </div>
            </div>
        @endforeach

        <div class="mt-4 pt-4 border-top">
            <label class="form-label" for="directPaymentInstructions">Direct Bank Transfer Instructions (shown at checkout)</label>
            <textarea class="form-control @error('direct_payment_instructions') is-invalid @enderror" id="directPaymentInstructions" name="direct_payment_instructions"
                rows="4" maxlength="2000" @disabled(! $canEdit)
                placeholder="Bank Name: Commercial Bank&#10;Account Name: FiveNeurals Store&#10;Account Number: 1234567890&#10;Branch: Colombo Main">{{ old('direct_payment_instructions', $config->direct_payment_instructions) }}</textarea>
            @error('direct_payment_instructions')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">Customers see these bank account details when they select Direct Payment at checkout.</div>
        </div>
    </section>
    @include('configurations.sections._actions')
</form>
