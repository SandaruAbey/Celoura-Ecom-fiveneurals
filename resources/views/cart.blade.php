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
                                        <th scope="col" colspan="2" class="start pl-20">Product</th>
                                        <th scope="col">Unit Price</th>
                                        <th scope="col" class="text-center">Quantity</th>
                                        <th scope="col">Subtotal</th>
                                        <th scope="col" class="end text-center">Remove</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($cartItems as $item)
                                        <tr class="pt-20" data-cart-line="{{ $item->id }}" data-update-url="{{ route('cart.update', $item->id) }}">
                                            <td class="image product-thumbnail pl-20" style="width: 96px;">
                                                <a href="{{ route('product.show', $item->product_id) }}">
                                                    <img src="{{ $item->product->image ? asset('storage/products/' . $item->product->image) : asset('assets/img/no-product.png') }}" alt="{{ $item->product->name }}" class="rounded-3 border" style="width: 76px; height: 76px; object-fit: cover;" loading="lazy" />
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
                                                    <button class="btn btn-sm bg-transparent border-0 text-body p-2" type="submit" aria-label="Remove {{ $item->product->name }}">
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
                            <div class="table-responsive">
                                <table class="table no-border mb-15">
                                    <tbody>
                                        <tr>
                                            <td class="cart_total_label"><h6 class="text-muted mb-0">Subtotal</h6></td>
                                            <td class="cart_total_amount"><h4 class="text-brand text-end mb-0" data-cart-subtotal>{{ $cartTotal }}</h4></td>
                                        </tr>
                                        <tr>
                                            <td colspan="2"><div class="divider-2 mt-10 mb-10"></div></td>
                                        </tr>
                                        <tr>
                                            <td class="cart_total_label"><h6 class="text-muted mb-0">Delivery</h6></td>
                                            <td class="cart_total_amount"><span class="font-sm text-muted d-block text-end">Calculated at checkout</span></td>
                                        </tr>
                                        <tr>
                                            <td colspan="2"><div class="divider-2 mt-10 mb-10"></div></td>
                                        </tr>
                                        <tr>
                                            <td class="cart_total_label"><h6 class="text-muted mb-0">Total</h6></td>
                                            <td class="cart_total_amount"><h4 class="text-brand text-end mb-0" data-cart-total>{{ $cartTotal }}</h4></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            @if ($config?->minimum_spent && $config->minimum_spent > 0)
                                <p class="font-xs text-muted mb-15">Minimum order amount is {{ money()->format(money()->fee($config->minimum_spent)) }}</p>
                            @endif

                            <p class="text-danger font-xs fw-700 mb-15" id="sfCheckoutBlocked" @unless ($cartHasProblem) hidden @endunless>Please fix the items marked above before checking out.</p>

                            <a class="btn mb-15 w-100 @if ($cartHasProblem) disabled opacity-50 @endif" id="sfProceed" href="{{ route('cart.checkout') }}" @if ($cartHasProblem) aria-disabled="true" tabindex="-1" @endif>
                                Proceed To Checkout <i class="fi-rs-sign-out ml-10"></i>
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
                        money('[data-cart-subtotal]', data.cartTotal);
                        money('[data-cart-total]', data.cartTotal);
                        issue.textContent = data.issue || '';
                        issue.hidden = !data.issue;
                        const blocked = Boolean(document.querySelector('[data-line-issue]:not([hidden])'));
                        document.getElementById('sfCheckoutBlocked').hidden = !blocked;
                        const proceed = document.getElementById('sfProceed');
                        proceed.classList.toggle('disabled', blocked);
                        proceed.classList.toggle('opacity-50', blocked);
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
