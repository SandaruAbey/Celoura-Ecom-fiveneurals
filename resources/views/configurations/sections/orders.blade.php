@php
    $orderMode = old('order_number_mode', $config->order_number_mode ?: 'random');
    $orderPrefix = old('order_number_prefix', $config->order_number_prefix ?? 'ORD');
    $orderNext = old('order_number_next', $config->order_number_next ?: 1);
    $orderPadding = (int) old('order_number_padding', $config->order_number_padding ?: 5);
    $orderPattern = old('order_number_pattern', $config->order_number_pattern ?: '{PREFIX}-{SEQ}');
    $previewNumber = $orderMode === 'sequential'
        ? \App\Models\Order::formatSequentialNumber(strtoupper(trim((string) $orderPrefix)), (int) $orderNext, $orderPadding, (string) $orderPattern)
        : 'ORD-745C-D35C-3D95';
@endphp

<form class="adm-settings-body" method="POST" action="{{ route('configurations.threshold.update') }}" id="adEditForm" novalidate data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}">
    @csrf
    @method('PUT')

    <section class="card adm-panel">
        <h2 class="adm-panel-title mb-1">Order minimum</h2>
        <p class="adm-panel-note mt-0 mb-4">Customers cannot check out below this amount, before delivery. Useful when shipping abroad costs more than small orders earn.</p>
        <label class="form-label" for="cfg_minimum_spent">Minimum order</label>
        <div class="input-group @error('minimum_spent') has-validation @enderror" style="max-width: 320px">
            <span class="input-group-text">{{ $base->code }}</span>
            <input class="form-control @error('minimum_spent') is-invalid @enderror" type="text" inputmode="decimal" id="cfg_minimum_spent" name="minimum_spent"
                value="{{ old('minimum_spent', $config->minimum_spent ? rtrim(rtrim(number_format((float) $config->minimum_spent, 2, '.', ''), '0'), '.') : '') }}" placeholder="No minimum"
                @if (! $canEdit) disabled @endif aria-describedby="cfg_minimum_spentHelp @error('minimum_spent') cfg_minimum_spentError @enderror">
            @error('minimum_spent')
                <div class="invalid-feedback" id="cfg_minimum_spentError">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-text" id="cfg_minimum_spentHelp">
            Leave empty for no minimum.
            @if ($config->minimum_spent && $currencies->count() > 1)
                Customers see it in their currency:
                {{ $currencies->reject->is_base->map(fn ($currency) => $currency->format($currency->convert($config->minimum_spent, round: false)))->join(', ') }}.
            @endif
        </div>
    </section>

    <section class="card adm-panel">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
            <h2 class="adm-panel-title mb-0">Order number sequence</h2>
            <span class="badge bg-light text-dark border px-3 py-2" style="font-size: 13px; font-weight: 600;">
                Next order: <span id="orderNumPreview" style="color: #F82BA9;">{{ $previewNumber }}</span>
            </span>
        </div>
        <p class="adm-panel-note mt-0 mb-4">Choose how new order numbers are generated. Arrange prefix, year, month, day, and sequence in any order. Existing orders keep their original numbers.</p>

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="cfg_order_number_mode">Numbering format</label>
                <select class="form-select @error('order_number_mode') is-invalid @enderror" id="cfg_order_number_mode" name="order_number_mode" @if (! $canEdit) disabled @endif>
                    <option value="sequential" @selected($orderMode === 'sequential')>Custom sequence (Prefix, Year, Month, Day, Number)</option>
                    <option value="random" @selected($orderMode === 'random')>Random code (e.g. ORD-745C-D35C-3D95)</option>
                </select>
                @error('order_number_mode')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div id="orderSeqFields" @if ($orderMode !== 'sequential') hidden @endif>
            <div class="row g-3 mt-1">
                <div class="col-12 col-sm-4">
                    <label class="form-label" for="cfg_order_number_prefix">Prefix</label>
                    <input class="form-control text-uppercase @error('order_number_prefix') is-invalid @enderror" type="text" id="cfg_order_number_prefix" name="order_number_prefix"
                        value="{{ $orderPrefix }}" maxlength="16" placeholder="ORD" autocomplete="off" @if (! $canEdit) disabled @endif>
                    @error('order_number_prefix')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Used wherever <code>{PREFIX}</code> appears.</div>
                </div>

                <div class="col-12 col-sm-4">
                    <label class="form-label" for="cfg_order_number_next">Next number</label>
                    <input class="form-control @error('order_number_next') is-invalid @enderror" type="number" id="cfg_order_number_next" name="order_number_next"
                        value="{{ $orderNext }}" min="1" max="999999999" step="1" @if (! $canEdit) disabled @endif>
                    @error('order_number_next')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Auto-increments for each new order.</div>
                </div>

                <div class="col-12 col-sm-4">
                    <label class="form-label" for="cfg_order_number_padding">Sequence digits</label>
                    <select class="form-select @error('order_number_padding') is-invalid @enderror" id="cfg_order_number_padding" name="order_number_padding" @if (! $canEdit) disabled @endif>
                        @foreach ([1 => 'No leading zeros (1)', 3 => '3 digits (001)', 4 => '4 digits (0001)', 5 => '5 digits (00001)', 6 => '6 digits (000001)', 8 => '8 digits (00000001)'] as $digits => $label)
                            <option value="{{ $digits }}" @selected($orderPadding === $digits)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('order_number_padding')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label class="form-label" for="cfg_order_number_pattern">Order pattern &amp; order of parts</label>
                    <input class="form-control text-uppercase @error('order_number_pattern') is-invalid @enderror" type="text" id="cfg_order_number_pattern" name="order_number_pattern"
                        value="{{ $orderPattern }}" maxlength="60" placeholder="{PREFIX}-{YYYY}-{MM}-{SEQ}" autocomplete="off" @if (! $canEdit) disabled @endif>
                    @error('order_number_pattern')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    @if ($canEdit)
                        <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                            <span class="small text-muted me-1">Insert token:</span>
                            @foreach ([
                                '{PREFIX}' => 'Prefix',
                                '{YYYY}' => 'Year '.now()->format('Y'),
                                '{YY}' => 'Short Year '.now()->format('y'),
                                '{MM}' => 'Month '.now()->format('m'),
                                '{DD}' => 'Day '.now()->format('d'),
                                '{SEQ}' => 'Sequence',
                            ] as $token => $label)
                                <button type="button" class="btn btn-xs btn-secondary js-order-token" data-token="{{ $token }}" style="font-size: 11.5px; padding: 3px 10px;">
                                    + {{ $token }} <span style="opacity: 0.72; font-weight: 400;">({{ $label }})</span>
                                </button>
                            @endforeach
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                            <span class="small text-muted me-1">Quick presets:</span>
                            @foreach ([
                                '{PREFIX}-{SEQ}' => 'Prefix + Number',
                                '{PREFIX}-{YYYY}-{SEQ}' => 'Prefix + Year + Number',
                                '{PREFIX}-{YYYY}-{MM}-{SEQ}' => 'Prefix + Year + Month + Number',
                                '{YYYY}{MM}-{PREFIX}-{SEQ}' => 'YearMonth + Prefix + Number',
                                '{PREFIX}/{YY}/{MM}/{DD}/{SEQ}' => 'Prefix / YY / MM / DD / Number',
                            ] as $preset => $presetLabel)
                                <button type="button" class="btn btn-xs btn-light border js-order-preset" data-preset="{{ $preset }}" style="font-size: 11.5px; padding: 2px 8px;">
                                    {{ $presetLabel }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <div class="form-text">Put tokens in any order with separators like <code>-</code>, <code>/</code>, or <code>_</code>. Always include <code>{SEQ}</code>.</div>
                </div>
            </div>
        </div>
    </section>

    @include('configurations.sections._actions')
</form>

@push('scripts')
<script>
    (function () {
        const mode = document.getElementById('cfg_order_number_mode');
        const fields = document.getElementById('orderSeqFields');
        const prefix = document.getElementById('cfg_order_number_prefix');
        const nextNum = document.getElementById('cfg_order_number_next');
        const padding = document.getElementById('cfg_order_number_padding');
        const pattern = document.getElementById('cfg_order_number_pattern');
        const preview = document.getElementById('orderNumPreview');

        if (!mode || !fields || !preview) return;

        const now = new Date();
        const yyyy = String(now.getFullYear());
        const yy = yyyy.slice(-2);
        const mm = String(now.getMonth() + 1).padStart(2, '0');
        const dd = String(now.getDate()).padStart(2, '0');

        const updatePreview = () => {
            const isSeq = mode.value === 'sequential';
            fields.hidden = !isSeq;
            if (!isSeq) {
                preview.textContent = 'ORD-745C-D35C-3D95';
                return;
            }
            const p = (prefix?.value || '').trim().toUpperCase().replace(/[^A-Z0-9_-]/g, '');
            const n = Math.max(1, parseInt(nextNum?.value || '1', 10) || 1);
            const pad = Math.max(1, Math.min(10, parseInt(padding?.value || '5', 10) || 5));
            const seq = String(n).padStart(pad, '0');
            let tpl = (pattern?.value || '').trim().toUpperCase() || '{PREFIX}-{SEQ}';
            if (!tpl.includes('{SEQ}')) tpl += '-{SEQ}';

            let out = tpl
                .replaceAll('{PREFIX}', p)
                .replaceAll('{YYYY}', yyyy)
                .replaceAll('{YY}', yy)
                .replaceAll('{MM}', mm)
                .replaceAll('{DD}', dd)
                .replaceAll('{SEQ}', seq)
                .replace(/([-_/]){2,}/g, '$1')
                .replace(/^[-_/\s]+|[-_/\s]+$/g, '');

            preview.textContent = out || seq;
        };

        document.querySelectorAll('.js-order-token').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!pattern) return;
                const token = btn.dataset.token || '';
                const start = pattern.selectionStart ?? pattern.value.length;
                const end = pattern.selectionEnd ?? pattern.value.length;
                const before = pattern.value.slice(0, start);
                const after = pattern.value.slice(end);
                const sep = before.length > 0 && !/[-_/]$/.test(before) ? '-' : '';
                pattern.value = before + sep + token + after;
                pattern.focus();
                pattern.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });

        document.querySelectorAll('.js-order-preset').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!pattern) return;
                pattern.value = btn.dataset.preset || '{PREFIX}-{SEQ}';
                pattern.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });

        [mode, prefix, nextNum, padding, pattern].forEach((el) => {
            el?.addEventListener('input', updatePreview);
            el?.addEventListener('change', updatePreview);
        });
        updatePreview();
    })();
</script>
@endpush
