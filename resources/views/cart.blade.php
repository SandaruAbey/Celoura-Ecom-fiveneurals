@extends('layouts.home')

@section('simple-footer', '1')

@section('content')
    @php
        $cartTotal = money()->format(money()->cartTotal($cartItems));
        $cartHasProblem = $cartItems->contains(fn ($item) => $item->problem());
    @endphp

    <main class="main" id="sfCartPage">
        @include('layouts.partials.page-crumbs', ['trail' => ['Shop' => route('search'), 'Cart' => null]])

        <div class="container mb-80 mt-40">
            <div class="row">
                <div class="col-lg-8 mb-30">
                    <h1 class="heading-2 mb-10">Your Cart</h1>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h6 class="text-body mb-0">There {{ $cartItems->count() === 1 ? 'is' : 'are' }} <span class="text-brand" id="sfCartCount">{{ $cartItems->count() }}</span> {{ $cartItems->count() === 1 ? 'product' : 'products' }} in your cart</h6>
                        @if ($cartItems->isNotEmpty())
                            <form method="POST" action="{{ route('cart.clear') }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary border-0 text-muted" type="submit">
                                    <i class="fi-rs-trash mr-5"></i>Clear Cart
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            @if ($cartItems->isEmpty())
                <div class="text-center py-5 px-3 border rounded-4 bg-light">
                    <i class="fi-rs-shopping-cart fs-1 text-brand d-block mb-3"></i>
                    <h4 class="mb-10">Your cart is empty</h4>
                    <p class="text-muted mb-25">Looks like you haven't added anything to your cart yet.</p>
                    <a class="btn" href="{{ route('search') }}"><i class="fi-rs-arrow-left mr-10"></i>Start Shopping</a>
                </div>
            @else
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="table-responsive shopping-summery">
                            <table class="table table-wishlist align-middle">
                                <thead>
                                    <tr class="main-heading">
                                        <th scope="col" class="start pl-20 text-center" style="width: 44px;">
                                            <input type="checkbox" class="form-check-input" id="sfSelectAll" checked aria-label="Select all items" title="Select all">
                                        </th>
                                        <th scope="col" colspan="2">Product</th>
                                        <th scope="col">Unit Price</th>
                                        <th scope="col" class="text-center">Quantity</th>
                                        <th scope="col">Subtotal</th>
                                        <th scope="col" class="end text-center">Remove</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($cartItems as $item)
                                        @php
                                            $lineTotalNum = money()->line($item->price, $item->quantity);
                                            $thumbUrl = $item->variant?->imageUrl()
                                                ?: ($item->product->image ? asset('storage/products/' . $item->product->image) : asset('assets/img/no-product.png'));
                                        @endphp
                                        <tr class="pt-20" data-cart-line="{{ $item->id }}" data-update-url="{{ route('cart.update', $item->id) }}" data-line-num="{{ $lineTotalNum }}">
                                            <td class="pl-20 text-center">
                                                <input type="checkbox" class="form-check-input js-cart-select" value="{{ $item->id }}" checked aria-label="Select {{ $item->product->name }}">
                                            </td>
                                            <td class="image product-thumbnail" style="width: 88px;">
                                                <a href="{{ route('product.show', $item->product_id) }}">
                                                    <img src="{{ $thumbUrl }}" alt="{{ $item->product->name }}" class="rounded-3 border" style="width: 72px; height: 72px; object-fit: cover;" loading="lazy" />
                                                </a>
                                            </td>
                                            <td class="product-des product-name">
                                                <h6 class="mb-5"><a class="product-name text-heading" href="{{ route('product.show', $item->product_id) }}">{{ $item->product->name }}</a></h6>
                                                @if ($item->chosenOptions())
                                                    <div class="d-flex flex-wrap gap-2 font-xs text-muted">
                                                        @foreach ($item->chosenOptions() as $option)
                                                            <span>{{ $option['variation_name'] }}: <strong>{{ $option['name'] }}</strong></span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                <p class="text-danger font-xs fw-700 mt-5 mb-0" data-line-issue @unless ($item->problem()) hidden @endunless>{{ $item->problem() }}</p>
                                            </td>
                                            <td class="price" data-title="Price">
                                                <h6 class="text-body mb-0">{{ money()->show($item->price) }}</h6>
                                            </td>
                                            <td class="text-center detail-info" data-title="Quantity">
                                                @if ($item->product->is_sell_as_a_single_item)
                                                    <span class="badge bg-light text-dark border">Single item</span>
                                                @else
                                                    <div class="sf-qty mx-auto">
                                                        <input type="number" value="{{ $item->quantity }}" min="1" max="{{ max($item->quantity, $item->stockLeft(), 1) }}" aria-label="Quantity of {{ $item->product->name }}" data-line-qty>
                                                        <button class="sf-qty-btn is-up" type="button" data-line-step="1" aria-label="Increase quantity"><i class="fi-rs-angle-small-up"></i></button>
                                                        <button class="sf-qty-btn is-down" type="button" data-line-step="-1" aria-label="Decrease quantity"><i class="fi-rs-angle-small-down"></i></button>
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="price" data-title="Subtotal">
                                                <h5 class="text-brand mb-0"><span data-line-total>{{ money()->format(money()->line($item->price, $item->quantity)) }}</span></h5>
                                            </td>
                                            <td class="action text-center" data-title="Remove">
                                                <form method="POST" action="{{ route('cart.remove', $item->id) }}">
                                                    @csrf
                                                    <button class="btn btn-sm bg-transparent border-0 text-body p-2" type="submit" aria-label="Remove {{ $item->product->name }}" title="Remove">
                                                        <i class="fi-rs-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="divider-2 mb-30"></div>
                        <div class="cart-action d-flex justify-content-between flex-wrap gap-2">
                            <a class="btn" href="{{ route('search') }}"><i class="fi-rs-arrow-left mr-10"></i>Continue Shopping</a>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="border p-md-4 p-3 cart-totals border-radius-15">
                            <dl class="sf-cart-summary">
                                <div><dt>Subtotal</dt><dd class="text-brand" data-cart-subtotal>{{ $cartTotal }}</dd></div>
                                <div><dt>Delivery</dt><dd class="font-sm text-muted">Calculated at checkout</dd></div>
                                <div class="sf-cart-summary-total"><dt>Total</dt><dd class="text-brand" data-cart-total>{{ $cartTotal }}</dd></div>
                            </dl>

                            @if ($config?->minimum_spent && $config->minimum_spent > 0)
                                <p class="font-xs text-muted mb-15">Minimum order amount is {{ money()->format(money()->fee($config->minimum_spent)) }}</p>
                            @endif

                            <p class="text-danger font-xs fw-700 mb-15" id="sfCheckoutBlocked" @unless ($cartHasProblem) hidden @endunless>Please fix the items marked above before checking out.</p>

                            <a class="btn mb-15 w-100 @if ($cartHasProblem) disabled opacity-50 @endif" id="sfProceed" href="{{ route('cart.checkout') }}" data-base-url="{{ route('cart.checkout') }}" @if ($cartHasProblem) aria-disabled="true" tabindex="-1" @endif>
                                <span id="sfProceedLabel">Proceed To Checkout ({{ $cartItems->count() }})</span> <i class="fi-rs-sign-out ml-10"></i>
                            </a>

                            @guest
                                <p class="font-xs text-muted text-center mb-0">Next you can log in or create an account. Your cart is saved.</p>
                            @endguest
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </main>

    <script>
        (function () {
            document.body.dataset.cartPage = '';
            const money = function (selector, value) {
                const element = document.querySelector(selector);
                if (element) element.textContent = value;
            };
            const currencyPrefix = @json(money()->currency()->symbol . (preg_match('/^[A-Za-z]/', money()->currency()->symbol) ? ' ' : ''));
            const numFmt = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const selectAll = document.getElementById('sfSelectAll');
            const checkboxes = Array.from(document.querySelectorAll('.js-cart-select'));
            const proceedBtn = document.getElementById('sfProceed');
            const proceedLabel = document.getElementById('sfProceedLabel');
            const blockedMsg = document.getElementById('sfCheckoutBlocked');

            const syncSelection = function () {
                if (!proceedBtn || checkboxes.length === 0) return;
                const checked = checkboxes.filter((cb) => cb.checked);
                if (selectAll) {
                    selectAll.checked = checked.length === checkboxes.length;
                    selectAll.indeterminate = checked.length > 0 && checked.length < checkboxes.length;
                }

                let selectedSum = 0;
                let hasIssue = false;
                checked.forEach((cb) => {
                    const row = cb.closest('[data-cart-line]');
                    selectedSum += parseFloat(row?.dataset.lineNum || '0') || 0;
                    if (row?.querySelector('[data-line-issue]:not([hidden])')) hasIssue = true;
                });

                const formatted = currencyPrefix + numFmt.format(selectedSum);
                money('[data-cart-subtotal]', formatted);
                money('[data-cart-total]', formatted);

                const noneSelected = checked.length === 0;
                if (blockedMsg) {
                    blockedMsg.hidden = !hasIssue && !noneSelected;
                    if (noneSelected) {
                        blockedMsg.textContent = 'Tick at least one item to check out.';
                    } else if (hasIssue) {
                        blockedMsg.textContent = 'Please fix the selected items marked above before checking out.';
                    }
                }

                const disabled = noneSelected || hasIssue;
                proceedBtn.classList.toggle('disabled', disabled);
                proceedBtn.classList.toggle('opacity-50', disabled);
                if (disabled) {
                    proceedBtn.setAttribute('aria-disabled', 'true');
                    proceedBtn.setAttribute('tabindex', '-1');
                } else {
                    proceedBtn.removeAttribute('aria-disabled');
                    proceedBtn.removeAttribute('tabindex');
                }

                const baseUrl = proceedBtn.dataset.baseUrl || proceedBtn.getAttribute('href');
                if (checked.length === checkboxes.length) {
                    proceedBtn.href = baseUrl;
                } else {
                    const params = new URLSearchParams();
                    checked.forEach((cb) => params.append('items[]', cb.value));
                    proceedBtn.href = baseUrl + '?' + params.toString();
                }

                if (proceedLabel) {
                    proceedLabel.textContent = checked.length === checkboxes.length
                        ? `Proceed To Checkout (${checked.length})`
                        : `Buy Selected (${checked.length})`;
                }
            };

            selectAll?.addEventListener('change', () => {
                checkboxes.forEach((cb) => { cb.checked = selectAll.checked; });
                syncSelection();
            });
            checkboxes.forEach((cb) => cb.addEventListener('change', syncSelection));
            syncSelection();
            document.querySelectorAll('[data-cart-line]').forEach(function (line) {
                const input = line.querySelector('[data-line-qty]');
                if (!input) return;
                const token = line.querySelector('input[name=_token]').value;
                const issue = line.querySelector('[data-line-issue]');
                let timer;
                let saved = input.value;
                const send = function () {
                    if (input.value === saved) return;
                    fetch(line.dataset.updateUrl, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                        body: JSON.stringify({ quantity: input.value }),
                    }).then((r) => r.json()).then(function (data) {
                        input.value = data.qty;
                        saved = String(data.qty);
                        line.querySelector('[data-line-total]').textContent = data.total;
                        const numeric = parseFloat(String(data.total || '').replace(/[^0-9.]/g, ''));
                        if (!isNaN(numeric)) line.dataset.lineNum = String(numeric);
                        issue.textContent = data.issue || '';
                        issue.hidden = !data.issue;
                        syncSelection();
                        window.sfCart.applyState(data);
                        if (!data.success) window.sfCart.showToast(data.message, false);
                    }).catch(() => window.location.reload());
                };
                const queue = function () { clearTimeout(timer); timer = setTimeout(send, 350); };
                line.querySelectorAll('[data-line-step]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        const highest = Number(input.max) || 1;
                        input.value = Math.min(highest, Math.max(1, Number(input.value) + Number(button.dataset.lineStep)));
                        queue();
                    });
                });
                input.addEventListener('change', function () {
                    const highest = Number(input.max) || 1;
                    input.value = Math.min(highest, Math.max(1, Math.floor(Number(input.value)) || 1));
                    queue();
                });
            });
        })();
    </script>
@endsection
