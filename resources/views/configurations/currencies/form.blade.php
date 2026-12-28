{{-- Add and edit use this form. $currency is null when adding. --}}
@php
    $currency = $currency ?? null;
    $active = old('is_active', $currency ? (int) $currency->is_active : 1);
    $code = old('code', $currency?->code);
    $choices = collect($names)->except($taken)->sortKeys();
@endphp

<form class="adm-form-grid" method="POST" novalidate id="adEditForm"
    data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}" data-ad-save-label="{{ $currency ? 'Save changes' : 'Add currency' }}"
    action="{{ $currency ? route('currencies.update', $currency->id) : route('currencies.store') }}">
    @csrf
    @if ($currency)
        @method('PUT')
    @endif

    <div class="card adm-panel">
        <div class="row g-4">
            <div class="col-sm-8">
                <label class="form-label" for="currencyCode">Currency <span class="starRequired" aria-hidden="true">*</span></label>
                @if ($currency)
                    <input class="form-control" type="text" id="currencyCode" value="{{ $currency->code }}, {{ $currency->name }}" disabled>
                    <div class="form-text">Cannot be changed, as orders refer to it.</div>
                @else
                    <select class="form-select @error('code') is-invalid @enderror" id="currencyCode" name="code" required @error('code') aria-describedby="currencyCodeError" aria-invalid="true" @enderror>
                        <option value="">Choose a currency</option>
                        @foreach (['USD', 'AUD', 'EUR', 'GBP'] as $common)
                            @if ($choices->has($common))
                                <option value="{{ $common }}" @selected($code === $common)>{{ $common }}, {{ $choices[$common] }}</option>
                            @endif
                        @endforeach
                        <option disabled>──────────</option>
                        @foreach ($choices as $value => $name)
                            <option value="{{ $value }}" @selected($code === $value)>{{ $value }}, {{ $name }}</option>
                        @endforeach
                    </select>
                    @error('code')
                        <div class="invalid-feedback" id="currencyCodeError">{{ $message }}</div>
                    @enderror
                @endif
            </div>

            <div class="col-sm-4">
                <label class="form-label" for="currencySymbol">Symbol <span class="starRequired" aria-hidden="true">*</span></label>
                <input class="form-control @error('symbol') is-invalid @enderror" type="text" id="currencySymbol" name="symbol" value="{{ old('symbol', $currency?->symbol) }}"
                    required maxlength="8" autocomplete="off" placeholder="$" @error('symbol') aria-describedby="currencySymbolError" aria-invalid="true" @enderror>
                @error('symbol')
                    <div class="invalid-feedback" id="currencySymbolError">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label" for="currencyRate">Exchange rate <span class="starRequired" aria-hidden="true">*</span></label>
                <div class="input-group @error('base_per_unit') has-validation @enderror">
                    <span class="input-group-text" id="currencyRateFrom">1 {{ $currency?->code ?? ($code ?: '…') }} =</span>
                    <input class="form-control @error('base_per_unit') is-invalid @enderror" type="text" inputmode="decimal" id="currencyRate" name="base_per_unit"
                        value="{{ old('base_per_unit', $currency ? rtrim(rtrim(number_format($currency->base_per_unit, 6, '.', ''), '0'), '.') : '') }}"
                        required autocomplete="off" placeholder="300.00" aria-describedby="currencyRateHelp @error('base_per_unit') currencyRateError @enderror" @error('base_per_unit') aria-invalid="true" @enderror>
                    <span class="input-group-text">{{ $base->code }}</span>
                    @error('base_per_unit')
                        <div class="invalid-feedback" id="currencyRateError">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-text" id="currencyRateHelp">
                    Use your bank's rate, or a little more to cover exchange fees. Prices change straight away. Orders already placed keep their rate.
                </div>
            </div>

            <div class="col-12">
                <fieldset>
                    <legend class="form-label mb-2">Rounding</legend>
                    <div class="adm-choice-row">
                        @foreach (\App\Models\Currency::ROUNDING as $value => $label)
                            <label class="adm-variant-chip">
                                <input type="radio" name="rounding" value="{{ $value }}" @checked(old('rounding', $currency?->rounding ?? 'ninety_nine') === $value)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <div class="form-text">Applies to product prices. Totals add up the prices shown.</div>
                </fieldset>
            </div>
        </div>
    </div>

    <div class="adm-form-side">
        <div class="card adm-panel" aria-live="polite">
            <h2 class="adm-panel-title mb-3">How prices will look</h2>
            <dl class="adm-order-facts" id="ratePreview"></dl>
            <p class="adm-panel-note mt-3 mb-0" id="ratePreviewEmpty">Enter a rate to see examples.</p>
        </div>

        <div class="card adm-panel">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check form-switch mb-1">
                <input class="form-check-input" type="checkbox" role="switch" id="currencyActive" name="is_active" value="1" aria-describedby="currencyActiveHelp" @checked($active)>
                <label class="form-check-label" for="currencyActive">Customers can shop in it</label>
            </div>
            <div class="form-text mb-0" id="currencyActiveHelp">When off, it leaves the currency switcher. Past orders in it are not affected.</div>
        </div>
    </div>

    <div class="adm-form-actions">
        <a class="btn btn-secondary" href="{{ route('currencies') }}">Cancel</a>
        <button class="btn btn-primary" type="submit">{{ $currency ? 'Save changes' : 'Add currency' }}</button>
    </div>
</form>

@push('scripts')
    <script src="{{ asset('assets/js/admin-forms.js') }}?v={{ filemtime(public_path('assets/js/admin-forms.js')) }}"></script>
    <script>
        (function () {
            const base = @json(['code' => $base->code, 'symbol' => $base->symbol]);
            const symbols = @json($symbols);
            const code = document.getElementById('currencyCode');
            const symbol = document.getElementById('currencySymbol');
            const rate = document.getElementById('currencyRate');
            const from = document.getElementById('currencyRateFrom');
            const preview = document.getElementById('ratePreview');
            const empty = document.getElementById('ratePreviewEmpty');
            const samples = [500, 1500, 4800];
            let symbolTyped = symbol.value !== '';

            // Same rules as Currency::convert on the server.
            const convert = (amount, perUnit, rounding) => {
                const value = amount / perUnit;
                if (rounding === 'whole') return Math.max(1, Math.round(value));
                if (rounding === 'ninety_nine') return Math.ceil(value + 0.01) - 0.01;
                return Math.round(value * 100) / 100;
            };
            const money = (sign, amount, whole) => {
                const text = amount.toLocaleString('en-US', { minimumFractionDigits: whole ? 0 : 2, maximumFractionDigits: whole ? 0 : 2 });
                return sign + (/^[A-Za-z]/.test(sign) ? ' ' : '') + text;
            };

            const draw = () => {
                const perUnit = Number(rate.value.replace(/[,\s]/g, ''));
                const rounding = document.querySelector('input[name=rounding]:checked')?.value;
                const ok = perUnit > 0;
                empty.hidden = ok;
                preview.replaceChildren(...(ok ? samples.map((amount) => {
                    const row = document.createElement('div');
                    const value = convert(amount, perUnit, rounding);
                    row.append(
                        Object.assign(document.createElement('dt'), { textContent: money(base.symbol, amount, false) }),
                        Object.assign(document.createElement('dd'), { textContent: money(symbol.value || '?', value, rounding === 'whole' && Number.isInteger(value)) })
                    );
                    return row;
                }) : []));
            };

            if (code.tagName === 'SELECT') {
                code.addEventListener('change', () => {
                    from.textContent = `1 ${code.value || '…'} =`;
                    // Suggest a symbol until the admin types their own.
                    if (!symbolTyped) symbol.value = symbols[code.value] || code.value;
                    draw();
                });
            }
            symbol.addEventListener('input', () => { symbolTyped = symbol.value !== ''; draw(); });
            rate.addEventListener('input', draw);
            document.querySelectorAll('input[name=rounding]').forEach((input) => input.addEventListener('change', draw));
            draw();
        })();
    </script>
@endpush
