@extends('layouts.home')

@section('simple-footer', '1')

@section('content')
    @php
        $symbol = money()->currency()->symbol;
        $currency = $symbol . (preg_match('/^[A-Za-z]/', $symbol) ? ' ' : '');
        $info = auth()->user()->customerInfo;
        $subtotal = money()->cartTotal($cartItems);
        $baseMoney = new \App\Support\Money(\App\Models\Currency::base());
        $baseSubtotal = $baseMoney->cartTotal($cartItems);
        $startCountry = old('country', array_key_exists($info->country ?? '', config('shop.countries')) ? $info->country : config('shop.default_country'));
        $startZone = \App\Models\DeliveryZone::forCountry($startCountry);
        $zoneOptions = $startZone ? ($deliveryZones->firstWhere('id', $startZone->id)?->options ?? collect()) : collect();
        $storeHasDelivery = $deliveryZones->contains(fn ($zone) => $zone->options->isNotEmpty());
        $firstDelivery = old('delivery_fee', $zoneOptions->first()?->id);
        $firstDeliveryBase = $zoneOptions->firstWhere('id', (int) $firstDelivery)?->feeFor($baseSubtotal) ?? 0;
        $firstDeliveryPrice = money()->fee($firstDeliveryBase);
        $zoneMap = [
            'countries' => $deliveryZones->flatMap(fn ($zone) => collect($zone->countries ?? [])->mapWithKeys(fn ($code) => [$code => $zone->id]))->all(),
            'rest' => $deliveryZones->firstWhere('is_rest_of_world', true)?->id,
        ];
        $firstPayment = old('payment_method', $paymentOptions->first()?->slug);
        $homeCountry = config('shop.home_country', 'LK');
    @endphp

    <main class="main">
        @include('layouts.partials.page-crumbs', ['trail' => ['Cart' => route('cart'), 'Checkout' => null]])

        <div class="container mb-80 mt-40">
            <div class="row mb-30">
                <div class="col-lg-8">
                    <h1 class="heading-2 mb-10">Checkout</h1>
                    <h6 class="text-body">There {{ $cartItems->count() === 1 ? 'is' : 'are' }} <span class="text-brand">{{ $cartItems->count() }}</span> {{ $cartItems->count() === 1 ? 'product' : 'products' }} in your cart</h6>
                </div>
            </div>

            <form id="checkoutForm" action="{{ route('cart.checkout.process') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if (! empty($isSelectedCheckout))
                    @foreach ($cartItems as $selectedItem)
                        <input type="hidden" name="items[]" value="{{ $selectedItem->id }}">
                    @endforeach
                @endif
                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="border p-md-4 p-3 border-radius-15 mb-30">
                            <h4 class="mb-25">Billing Details</h4>
                            <div class="sf-field-grid">
                                @include('layouts.partials.address-fields', ['info' => $info, 'labels' => true])

                                <div class="sf-field">
                                    <label class="sf-label" for="email">Email address</label>
                                    <input class="sf-input" type="email" id="email" value="{{ auth()->user()->email }}" readonly aria-describedby="sfEmailHelp">
                                    <span class="visually-hidden" id="sfEmailHelp">Your order confirmation goes to this address.</span>
                                </div>
                            </div>
                        </div>

                        @if ($storeHasDelivery)
                            <div class="border p-md-4 p-3 border-radius-15 mb-30" id="sfDelivery">
                                <h4 class="mb-20">Delivery</h4>
                                @foreach ($deliveryZones as $zone)
                                    @foreach ($zone->options as $option)
                                        @php
                                            $baseFee = $option->feeFor($baseSubtotal);
                                            $inZone = $startZone && $zone->id === $startZone->id;
                                        @endphp
                                        <label class="sf-radio" data-zone="{{ $zone->id }}" @unless ($inZone) hidden @endunless>
                                            <input type="radio" name="delivery_fee" value="{{ $option->id }}" data-price="{{ money()->fee($baseFee) }}" data-base-price="{{ $baseFee }}" required
                                                @checked($inZone && (string) $firstDelivery === (string) $option->id) @disabled(! $inZone)>
                                            <span>{{ $option->name }}<small>{{ $baseFee > 0 ? money()->format(money()->fee($baseFee)) : 'Free' }}</small></span>
                                        </label>
                                        @if ($option->free_over && $baseFee > 0)
                                            <p class="font-xs text-muted mb-10" data-zone="{{ $zone->id }}" @unless ($inZone) hidden @endunless>Free on orders of {{ money()->format(money()->fee($option->free_over)) }} or more.</p>
                                        @endif
                                    @endforeach
                                @endforeach
                                <p class="sf-field-error" id="sfNoDelivery" @if ($zoneOptions->isNotEmpty()) hidden @endif>Sorry, we do not deliver to this country yet. Please contact us.</p>
                                @error('delivery_fee')<p class="sf-field-error">{{ $message }}</p>@enderror
                            </div>
                        @endif

                        <div class="border p-md-4 p-3 border-radius-15">
                            <h4 class="mb-20">Payment</h4>
                            @forelse ($paymentOptions as $paymentOption)
                                @php $homeOnly = $paymentOption->slug === 'cash_on_delivery'; @endphp
                                <div @if ($homeOnly) data-home-only @endif>
                                    <label class="sf-radio">
                                        <input type="radio" name="payment_method" value="{{ $paymentOption->slug }}" required @checked($firstPayment === $paymentOption->slug)>
                                        <span>{{ trim($paymentOption->name) }}</span>
                                    </label>
                                    @if ($homeOnly && ! money()->isBase())
                                        <p class="font-xs text-muted mb-10">Paid to the courier in {{ $baseMoney->currency()->code }}: <strong id="sfCodAmount">{{ $baseMoney->format($baseSubtotal + $firstDeliveryBase) }}</strong></p>
                                    @endif
                                </div>
                            @empty
                                <p class="sf-field-error">No payment methods are currently configured. Please contact support.</p>
                            @endforelse
                            <p class="font-xs text-muted mt-10" id="sfCodNote" hidden>Cash on delivery is for addresses in Sri Lanka. Orders abroad are paid by card or bank transfer.</p>
                            @error('payment_method')<p class="sf-field-error">{{ $message }}</p>@enderror

                            @if ($paymentOptions->contains('slug', 'direct_payment'))
                                @php $showDirect = $firstPayment === 'direct_payment'; @endphp
                                <div id="sfDirectPaymentBox" class="mt-20 p-20 border border-radius-10 bg-light" @unless ($showDirect) hidden @endunless>
                                    <h5 class="mb-10">Direct Bank Transfer Details</h5>
                                    <p class="font-sm text-muted mb-15">
                                        Transfer your order total to our bank account and enter your payment details &amp; receipt slip below. Our team will verify and confirm your payment.
                                    </p>

                                    @if (! empty($config?->direct_payment_instructions))
                                        <div class="p-15 mb-15 bg-white border rounded-3 font-sm" style="white-space: pre-line;">{{ $config->direct_payment_instructions }}</div>
                                    @endif

                                    <div class="sf-field-grid">
                                        <div class="sf-field">
                                            <label class="sf-label" for="direct_payment_bank">Bank Name *</label>
                                            <input class="sf-input" type="text" id="direct_payment_bank" name="direct_payment_bank"
                                                value="{{ old('direct_payment_bank') }}" placeholder="e.g., Commercial Bank, Sampath Bank"
                                                maxlength="150" @if ($showDirect) required @endif>
                                            @error('direct_payment_bank')<p class="sf-field-error">{{ $message }}</p>@enderror
                                        </div>

                                        <div class="sf-field">
                                            <label class="sf-label" for="direct_payment_date">Payment Date *</label>
                                            <input class="sf-input" type="date" id="direct_payment_date" name="direct_payment_date"
                                                value="{{ old('direct_payment_date', now()->format('Y-m-d')) }}"
                                                @if ($showDirect) required @endif>
                                            @error('direct_payment_date')<p class="sf-field-error">{{ $message }}</p>@enderror
                                        </div>

                                        <div class="sf-field">
                                            <label class="sf-label" for="direct_payment_amount">Amount Paid ({{ $currency }}) *</label>
                                            <input class="sf-input" type="number" step="0.01" min="0.01" id="direct_payment_amount" name="direct_payment_amount"
                                                value="{{ old('direct_payment_amount', number_format($subtotal + $firstDeliveryPrice, 2, '.', '')) }}"
                                                @if ($showDirect) required @endif>
                                            @error('direct_payment_amount')<p class="sf-field-error">{{ $message }}</p>@enderror
                                        </div>

                                        <div class="sf-field">
                                            <label class="sf-label" for="direct_payment_reference">Reference Number *</label>
                                            <input class="sf-input" type="text" id="direct_payment_reference" name="direct_payment_reference"
                                                value="{{ old('direct_payment_reference') }}" placeholder="Transaction / Slip Reference #"
                                                maxlength="150" @if ($showDirect) required @endif>
                                            @error('direct_payment_reference')<p class="sf-field-error">{{ $message }}</p>@enderror
                                        </div>

                                        <div class="sf-field is-wide">
                                            <label class="sf-label" for="direct_payment_slip">Upload Payment Slip (JPG, PNG, WebP, or PDF, max 5 MB) *</label>
                                            <input class="sf-input pt-2" type="file" id="direct_payment_slip" name="direct_payment_slip"
                                                accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
                                                @if ($showDirect) required @endif>
                                            @error('direct_payment_slip')<p class="sf-field-error">{{ $message }}</p>@enderror
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="border p-md-4 p-3 cart-totals border-radius-15">
                            <div class="d-flex align-items-end justify-content-between mb-20">
                                <h4 class="mb-0">Your Order</h4>
                                <h6 class="text-muted mb-0">Subtotal</h6>
                            </div>
                            <div class="divider-2 mb-20"></div>
                            <div class="table-responsive order_table checkout">
                                <table class="table no-border align-middle">
                                    <tbody>
                                        @foreach ($cartItems as $item)
                                            @php
                                                $thumbUrl = $item->variant?->imageUrl()
                                                    ?: ($item->product->image ? asset('storage/products/' . $item->product->image) : asset('assets/img/no-product.png'));
                                                $remainingIds = $cartItems->pluck('id')->reject(fn ($id) => (int) $id === (int) $item->id)->values()->all();
                                                $excludeUrl = $remainingIds !== []
                                                    ? route('cart.checkout', ['items' => $remainingIds])
                                                    : route('cart');
                                            @endphp
                                            <tr>
                                                <td class="image product-thumbnail" style="width: 68px;">
                                                    <img src="{{ $thumbUrl }}" alt="{{ $item->product->name }}" class="rounded-3 border" style="width: 56px; height: 56px; object-fit: cover;" loading="lazy" />
                                                </td>
                                                <td>
                                                    <h6 class="mb-5"><a href="{{ route('product.show', $item->product_id) }}" class="text-heading">{{ $item->product->name }}</a></h6>
                                                    @if ($item->chosenOptions())
                                                        <div class="font-xs text-muted">
                                                            @foreach ($item->chosenOptions() as $option)
                                                                <span>{{ $option['variation_name'] }}: {{ $option['name'] }}</span>@unless ($loop->last), @endunless
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </td>
                                                <td><h6 class="text-muted mb-0 text-nowrap">x {{ $item->quantity }}</h6></td>
                                                <td class="text-end"><h6 class="text-brand mb-0 text-nowrap">{{ money()->format(money()->line($item->price, $item->quantity)) }}</h6></td>
                                                <td class="text-end" style="width: 32px;">
                                                    <a href="{{ $excludeUrl }}" class="btn btn-sm p-1 border-0 bg-transparent text-muted"
                                                        title="Remove {{ $item->product->name }} from this checkout (stays in your cart)"
                                                        aria-label="Remove {{ $item->product->name }} from this checkout">
                                                        <i class="fa-solid fa-xmark"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="divider-2 my-15"></div>
                            <table class="table no-border mb-20">
                                <tbody>
                                    <tr>
                                        <td class="text-muted fw-600">Subtotal</td>
                                        <td class="text-end fw-700">{{ $currency }}{{ number_format($subtotal, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted fw-600">Delivery</td>
                                        <td class="text-end fw-700">{{ $currency }}<span id="sfDeliveryAmount">{{ number_format($firstDeliveryPrice, 2) }}</span></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-700 fs-5 text-heading">Total</td>
                                        <td class="text-end fw-800 fs-4 text-brand">{{ $currency }}<span id="totalPrice">{{ number_format($subtotal + $firstDeliveryPrice, 2) }}</span></td>
                                    </tr>
                                </tbody>
                            </table>

                            @if ($paymentOptions->isNotEmpty())
                                <button class="btn btn-fill-out btn-block w-100" id="placeOrderBtn" type="submit">
                                    Place an Order <i class="fi-rs-sign-out ml-10"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>

    @include('layouts.partials.address-script')

    <script>
        (function () {
            const subtotal = {{ (float) $subtotal }};
            const format = (value) => value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const baseSubtotal = {{ (float) $baseSubtotal }};
            const baseSymbol = @json($baseMoney->currency()->symbol);
            document.querySelectorAll('input[name=delivery_fee]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    const fee = Number(radio.dataset.price) || 0;
                    document.getElementById('sfDeliveryAmount').textContent = format(fee);
                    document.getElementById('totalPrice').textContent = format(subtotal + fee);
                    const cod = document.getElementById('sfCodAmount');
                    if (cod) cod.textContent = baseSymbol + ' ' + format(baseSubtotal + (Number(radio.dataset.basePrice) || 0));
                });
            });

            const zoneMap = @json($zoneMap);
            const delivery = document.getElementById('sfDelivery');
            const countrySelect = document.getElementById('country');
            const placeButton = document.getElementById('placeOrderBtn');
            if (delivery && countrySelect) {
                const syncDelivery = function () {
                    const zone = String(zoneMap.countries[countrySelect.value] ?? zoneMap.rest ?? '');
                    let firstVisible = null;
                    delivery.querySelectorAll('[data-zone]').forEach(function (item) {
                        const show = item.dataset.zone === zone;
                        item.hidden = !show;
                        const radio = item.querySelector('input');
                        if (radio) {
                            radio.disabled = !show;
                            if (!show) radio.checked = false;
                            if (show && !firstVisible) firstVisible = radio;
                        }
                    });
                    const pick = delivery.querySelector('input[name=delivery_fee]:checked') || firstVisible;
                    if (pick) {
                        pick.checked = true;
                        pick.dispatchEvent(new Event('change'));
                    } else {
                        document.getElementById('sfDeliveryAmount').textContent = format(0);
                        document.getElementById('totalPrice').textContent = format(subtotal);
                    }
                    document.getElementById('sfNoDelivery').hidden = Boolean(firstVisible);
                    if (placeButton) placeButton.disabled = !firstVisible;
                };
                countrySelect.addEventListener('change', syncDelivery);
                syncDelivery();
            }

            const country = document.getElementById('country');
            const homeOnly = document.querySelector('[data-home-only]');
            if (country && homeOnly) {
                const codRadio = homeOnly.querySelector('input');
                const syncCod = function () {
                    const home = country.value === @json($homeCountry);
                    homeOnly.hidden = !home;
                    codRadio.disabled = !home;
                    document.getElementById('sfCodNote').hidden = home;
                    if (!home && codRadio.checked) {
                        codRadio.checked = false;
                        const other = document.querySelector('input[name=payment_method]:not(:disabled)');
                        if (other) other.checked = true;
                    }
                };
                country.addEventListener('change', syncCod);
                syncCod();
            }

            const directBox = document.getElementById('sfDirectPaymentBox');
            const directInputs = directBox ? directBox.querySelectorAll('input') : [];
            const directAmount = document.getElementById('direct_payment_amount');
            let amountTouched = false;
            if (directAmount) directAmount.addEventListener('input', () => { amountTouched = true; });

            const syncDirectPayment = function () {
                if (!directBox) return;
                const selected = document.querySelector('input[name=payment_method]:checked');
                const active = selected && selected.value === 'direct_payment';
                directBox.hidden = !active;
                directInputs.forEach((el) => { el.required = Boolean(active); el.disabled = !active; });
            };
            document.querySelectorAll('input[name=payment_method]').forEach((radio) => radio.addEventListener('change', syncDirectPayment));
            document.querySelectorAll('input[name=delivery_fee]').forEach((radio) => {
                radio.addEventListener('change', function () {
                    if (directAmount && !amountTouched) {
                        const fee = Number(radio.dataset.price) || 0;
                        directAmount.value = (subtotal + fee).toFixed(2);
                    }
                });
            });
            syncDirectPayment();

            document.getElementById('checkoutForm').addEventListener('submit', function () {
                const button = document.getElementById('placeOrderBtn');
                if (button) {
                    button.disabled = true;
                    button.textContent = 'Processing...';
                }
            });
        })();
    </script>
@endsection
