@push('title')
    Platform Control
@endpush

@php
    $money = fn ($value) => $currency->format($value);
    $statusBadges = [
        'paid' => 'bg-success',
        'pending' => 'bg-warning',
        'overdue' => 'bg-danger',
        'suspended' => 'bg-danger',
        'partial' => 'bg-info',
        'failed' => 'bg-danger',
        'refunded' => 'bg-secondary',
    ];
    $tabUrl = fn (string $key) => route('superadmin.index', ['tab' => $key]);
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h1 class="adm-page-title">Platform Control</h1>
                    <span class="badge {{ $statusBadges[$plan->payment_status] ?? 'bg-secondary' }}">
                        {{ $paymentStatuses[$plan->payment_status] ?? ucfirst($plan->payment_status) }}
                    </span>
                    @if ($plan->is_suspended)
                        <span class="badge bg-danger">System Suspended</span>
                    @endif
                </div>
                <p class="adm-page-sub">
                    Super Admin console for <strong>{{ brand()->siteName() }}</strong> · Plan: <strong>{{ $plan->plan_name }}</strong>
                    · Active cycle: {{ $usage['cycle_start']->format('j M Y') }} – {{ $usage['cycle_end']->format('j M Y') }}
                </p>
            </div>
            <div class="adm-page-actions">
                @if ($tab === 'payments')
                    <a class="btn btn-secondary" href="{{ route('superadmin.payments.export') }}">
                        <i class="bx bx-download me-1" aria-hidden="true"></i>Export Payments CSV
                    </a>
                @endif
            </div>
        </header>

        {{-- Navigation Tabs --}}
        <nav class="adm-tabs" aria-label="Super Admin sections">
            <a href="{{ $tabUrl('plan') }}" @class(['is-active' => $tab === 'plan']) @if ($tab === 'plan') aria-current="page" @endif>
                <i class="bx bx-sliders me-1" aria-hidden="true"></i>Plan &amp; Quotas
            </a>
            <a href="{{ $tabUrl('features') }}" @class(['is-active' => $tab === 'features']) @if ($tab === 'features') aria-current="page" @endif>
                <i class="bx bx-toggle-right me-1" aria-hidden="true"></i>System Features
                <span class="adm-tab-count">{{ $enabledCount }}/{{ $totalFeatures }}</span>
            </a>
            <a href="{{ $tabUrl('payments') }}" @class(['is-active' => $tab === 'payments']) @if ($tab === 'payments') aria-current="page" @endif>
                <i class="bx bx-credit-card me-1" aria-hidden="true"></i>Client Payments
                <span class="adm-tab-count">{{ number_format($payments->total()) }}</span>
            </a>
        </nav>

        {{-- Live Usage KPI Row --}}
        <section class="adm-kpis" aria-label="Plan usage summary">
            @php
                $usageCards = [
                    [
                        'title' => 'Users (This Cycle)',
                        'icon' => 'bx-user-plus',
                        'bg' => '#E8F0FE',
                        'color' => '#2563EB',
                        'used' => $usage['users_monthly'],
                        'limit' => $usage['users_monthly_limit'],
                        'pct' => $usage['users_monthly_pct'],
                    ],
                    [
                        'title' => 'Users (Total)',
                        'icon' => 'bx-group',
                        'bg' => '#F3EDFF',
                        'color' => '#7C3AED',
                        'used' => $usage['users_total'],
                        'limit' => $usage['users_total_limit'],
                        'pct' => $usage['users_total_pct'],
                    ],
                    [
                        'title' => 'Products (This Cycle)',
                        'icon' => 'bx-plus-circle',
                        'bg' => brand()->rgba(brand()->accentColor(), 0.12),
                        'color' => brand()->accentColor(),
                        'used' => $usage['products_monthly'],
                        'limit' => $usage['products_monthly_limit'],
                        'pct' => $usage['products_monthly_pct'],
                    ],
                    [
                        'title' => 'Products (Total)',
                        'icon' => 'bx-package',
                        'bg' => '#E8F7EE',
                        'color' => '#15803D',
                        'used' => $usage['products_total'],
                        'limit' => $usage['products_total_limit'],
                        'pct' => $usage['products_total_pct'],
                    ],
                ];
            @endphp

            @foreach ($usageCards as $card)
                <article class="adm-kpi-card">
                    <div class="adm-kpi-top">
                        <div class="adm-kpi-title-wrap">
                            <span class="adm-kpi-icon-box" style="background: {{ $card['bg'] }}; color: {{ $card['color'] }};">
                                <i class="bx {{ $card['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <span class="adm-kpi-title">{{ $card['title'] }}</span>
                        </div>
                        @if ($card['pct'] !== null)
                            <span class="badge {{ $card['pct'] >= 90 ? 'bg-danger' : ($card['pct'] >= 75 ? 'bg-warning' : 'bg-light text-dark') }}">
                                {{ $card['pct'] }}%
                            </span>
                        @endif
                    </div>
                    <div class="adm-kpi-stat">
                        <span class="adm-kpi-value">
                            {{ number_format($card['used']) }}
                            <span class="text-muted fw-normal" style="font-size: 16px;">/ {{ $card['limit'] !== null ? number_format($card['limit']) : '∞' }}</span>
                        </span>
                        <div class="adm-quota-track mt-2" aria-hidden="true">
                            <span class="adm-quota-fill {{ ($card['pct'] ?? 0) >= 90 ? 'is-danger' : '' }}"
                                style="width: {{ $card['pct'] !== null ? $card['pct'] : 0 }}%; background-color: {{ ($card['pct'] ?? 0) >= 90 ? '#DC2626' : $card['color'] }};"></span>
                        </div>
                    </div>
                </article>
            @endforeach
        </section>

        {{-- TAB 1: PLAN, CYCLE DATES & QUOTAS --}}
        @if ($tab === 'plan')
            <form method="POST" action="{{ route('superadmin.plan.update') }}" class="adm-form-grid">
                @csrf
                <div class="adm-form-main">
                    <section class="card adm-panel">
                        <h2 class="adm-panel-title mb-1">Price Plan &amp; Billing Cycle Dates</h2>
                        <p class="adm-panel-note mt-0 mb-4">Define the client's active plan and the start/end dates used to calculate monthly user &amp; product quotas.</p>

                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label" for="plan_name">Plan Name *</label>
                                <input type="text" class="form-control @error('plan_name') is-invalid @enderror" id="plan_name" name="plan_name"
                                    value="{{ old('plan_name', $plan->plan_name) }}" required placeholder="e.g., Starter, Growth, Enterprise">
                                @error('plan_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="plan_price">Plan Price ({{ $currency->code }}) *</label>
                                <input type="number" step="0.01" min="0" class="form-control @error('plan_price') is-invalid @enderror" id="plan_price" name="plan_price"
                                    value="{{ old('plan_price', (float) $plan->plan_price) }}" required>
                                @error('plan_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="billing_cycle">Billing Cycle *</label>
                                <select class="form-select @error('billing_cycle') is-invalid @enderror" id="billing_cycle" name="billing_cycle">
                                    @foreach ($billingCycles as $key => $label)
                                        <option value="{{ $key }}" @selected(old('billing_cycle', $plan->billing_cycle) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('billing_cycle') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="cycle_start_date">Month / Cycle Start Date *</label>
                                <input type="date" class="form-control @error('cycle_start_date') is-invalid @enderror" id="cycle_start_date" name="cycle_start_date"
                                    value="{{ old('cycle_start_date', $plan->cycle_start_date?->format('Y-m-d') ?? now()->startOfMonth()->format('Y-m-d')) }}" required>
                                @error('cycle_start_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="cycle_end_date">Month / Cycle End Date *</label>
                                <input type="date" class="form-control @error('cycle_end_date') is-invalid @enderror" id="cycle_end_date" name="cycle_end_date"
                                    value="{{ old('cycle_end_date', $plan->cycle_end_date?->format('Y-m-d') ?? now()->endOfMonth()->format('Y-m-d')) }}" required>
                                @error('cycle_end_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </section>

                    <section class="card adm-panel">
                        <h2 class="adm-panel-title mb-1">User &amp; Product Quota Limits</h2>
                        <p class="adm-panel-note mt-0 mb-4">Leave any field blank for unlimited. Monthly limits count records created between the Cycle Start and End Dates above.</p>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="max_users_monthly">Max Users Registered (Per Cycle / Month)</label>
                                <input type="number" min="0" class="form-control @error('max_users_monthly') is-invalid @enderror" id="max_users_monthly" name="max_users_monthly"
                                    value="{{ old('max_users_monthly', $plan->max_users_monthly) }}" placeholder="Unlimited">
                                <div class="form-text">Currently {{ number_format($usage['users_monthly']) }} registered this cycle.</div>
                                @error('max_users_monthly') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="max_users_total">Max Total Users Allowed</label>
                                <input type="number" min="0" class="form-control @error('max_users_total') is-invalid @enderror" id="max_users_total" name="max_users_total"
                                    value="{{ old('max_users_total', $plan->max_users_total) }}" placeholder="Unlimited">
                                <div class="form-text">Currently {{ number_format($usage['users_total']) }} non-superadmin users in system.</div>
                                @error('max_users_total') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="max_products_monthly">Max Products Added (Per Cycle / Month)</label>
                                <input type="number" min="0" class="form-control @error('max_products_monthly') is-invalid @enderror" id="max_products_monthly" name="max_products_monthly"
                                    value="{{ old('max_products_monthly', $plan->max_products_monthly) }}" placeholder="Unlimited">
                                <div class="form-text">Currently {{ number_format($usage['products_monthly']) }} added this cycle.</div>
                                @error('max_products_monthly') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="max_products_total">Max Total Products Allowed</label>
                                <input type="number" min="0" class="form-control @error('max_products_total') is-invalid @enderror" id="max_products_total" name="max_products_total"
                                    value="{{ old('max_products_total', $plan->max_products_total) }}" placeholder="Unlimited">
                                <div class="form-text">Currently {{ number_format($usage['products_total']) }} products in catalog.</div>
                                @error('max_products_total') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </section>
                </div>

                <div class="adm-form-side">
                    <section class="card adm-panel">
                        <h2 class="adm-panel-title mb-2">System Access Control</h2>
                        <p class="adm-panel-note mt-0 mb-3">Suspend client access if their subscription expires or payment is overdue. Super Admin accounts always retain access.</p>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="is_suspended" name="is_suspended" value="1"
                                @checked(old('is_suspended', $plan->is_suspended))>
                            <label class="form-check-label fw-medium" for="is_suspended">Suspend Client System</label>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="suspension_message">Suspension Notice (Optional)</label>
                            <textarea class="form-control" id="suspension_message" name="suspension_message" rows="3"
                                placeholder="Shown to client admins and visitors while suspended...">{{ old('suspension_message', $plan->suspension_message) }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bx bx-save me-1" aria-hidden="true"></i>Save Plan &amp; Quotas
                        </button>
                    </section>

                    <section class="card adm-panel">
                        <h2 class="adm-panel-title mb-2">Subscription Summary</h2>
                        <dl class="adm-order-facts mb-0">
                            <div><dt>Plan</dt><dd>{{ $plan->plan_name }}</dd></div>
                            <div><dt>Price</dt><dd>{{ $money($plan->plan_price) }} / {{ $plan->billing_cycle }}</dd></div>
                            <div><dt>Payment status</dt><dd><span class="badge {{ $statusBadges[$plan->payment_status] ?? 'bg-secondary' }}">{{ $paymentStatuses[$plan->payment_status] ?? ucfirst($plan->payment_status) }}</span></dd></div>
                            <div><dt>Next due date</dt><dd>{{ $plan->next_due_date?->format('j M Y') ?? '—' }}</dd></div>
                            <div><dt>Features active</dt><dd>{{ $enabledCount }} of {{ $totalFeatures }}</dd></div>
                        </dl>
                    </section>
                </div>
            </form>
        @endif

        {{-- TAB 2: SYSTEM FEATURE TOGGLES --}}
        @if ($tab === 'features')
            <form method="POST" action="{{ route('superadmin.features.update') }}">
                @csrf
                <section class="card adm-panel">
                    <div class="adm-panel-head mb-3">
                        <div>
                            <h2 class="adm-panel-title">System Feature Toggles</h2>
                            <p class="adm-panel-note mt-1 mb-0">Enable or disable modules for client admins &amp; staff. Disabled modules are hidden from client navigation and blocked at the route level. Super Admin retains full access.</p>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <button type="submit" name="enable_all" value="1" class="btn btn-secondary">
                                <i class="bx bx-check-double me-1" aria-hidden="true"></i>Enable All
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="bx bx-save me-1" aria-hidden="true"></i>Save Features
                            </button>
                        </div>
                    </div>

                    @foreach ($groupedFeatures as $groupName => $items)
                        <div class="mb-4">
                            <h3 class="text-uppercase text-muted fw-semibold mb-3" style="font-size: 11.5px; letter-spacing: 0.06em;">{{ $groupName }}</h3>
                            <div class="adm-feature-grid">
                                @foreach ($items as $key => $meta)
                                    @php $enabled = $featureFlags[$key] ?? true; @endphp
                                    <label class="adm-feature-card {{ $enabled ? 'is-enabled' : 'is-disabled' }}" for="feat_{{ $key }}">
                                        <div class="adm-feature-head">
                                            <span class="adm-feature-icon"><i class="bx {{ $meta['icon'] }}" aria-hidden="true"></i></span>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" role="switch" id="feat_{{ $key }}" name="features[{{ $key }}]" value="1" @checked($enabled)>
                                            </div>
                                        </div>
                                        <div class="adm-feature-title">{{ $meta['label'] }}</div>
                                        <div class="adm-feature-desc">{{ $meta['description'] }}</div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    {{-- Super Admin MCP Scope Policy --}}
                    <div class="mb-4 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                            <div>
                                <h3 class="text-uppercase text-muted fw-semibold mb-1" style="font-size: 11.5px; letter-spacing: 0.06em;">MCP Read-Only Data Scopes (Plan Ceiling)</h3>
                                <p class="text-muted mb-0" style="font-size: 12.5px;">Choose which data domains this client is allowed to expose to external LLMs via MCP. Client admins can further restrict these in AI / MCP Access.</p>
                            </div>
                            <a href="{{ route('mcp.index') }}" class="btn btn-secondary btn-sm">
                                <i class="bx bx-bot me-1" aria-hidden="true"></i>Open MCP Console
                            </a>
                        </div>
                        <div class="adm-feature-grid">
                            @foreach ($mcpScopeDefinitions as $scopeKey => $scopeMeta)
                                @php
                                    $allowed = $superMcpScopes[$scopeKey] ?? true;
                                    $clientOn = $clientMcpScopes[$scopeKey] ?? true;
                                @endphp
                                <label class="adm-feature-card {{ $allowed ? 'is-enabled' : 'is-disabled' }}" for="mcp_scope_{{ $scopeKey }}">
                                    <div class="adm-feature-head">
                                        <span class="adm-feature-icon"><i class="bx {{ $scopeMeta['icon'] }}" aria-hidden="true"></i></span>
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="mcp_scope_{{ $scopeKey }}" name="mcp_allowed_scopes[{{ $scopeKey }}]" value="1" @checked($allowed)>
                                        </div>
                                    </div>
                                    <div class="adm-feature-title">{{ $scopeMeta['label'] }}</div>
                                    <div class="adm-feature-desc">{{ $scopeMeta['description'] }}</div>
                                    <div class="mt-1" style="font-size: 11.5px; color: #71717A;">
                                        Client toggle: <strong>{{ $clientOn ? 'Enabled' : 'Disabled' }}</strong> · Tools: <code>{{ implode(', ', $scopeMeta['tools']) }}</code>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="d-flex justify-content-end pt-2 border-top">
                        <button type="submit" class="btn btn-primary">
                            <i class="bx bx-save me-1" aria-hidden="true"></i>Save Feature Configuration
                        </button>
                    </div>
                </section>
            </form>
        @endif

        {{-- TAB 3: CLIENT SYSTEM PAYMENTS --}}
        @if ($tab === 'payments')
            <div class="adm-form-grid">
                <div class="adm-form-main">
                    {{-- Record a new client payment --}}
                    <section class="card adm-panel">
                        <h2 class="adm-panel-title mb-1">Record Client Payment</h2>
                        <p class="adm-panel-note mt-0 mb-3">Log a subscription payment from the client and optionally advance the active billing cycle dates.</p>

                        <form method="POST" action="{{ route('superadmin.payments.store') }}">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="pay_amount">Amount ({{ $currency->code }}) *</label>
                                    <input type="number" step="0.01" min="0" class="form-control @error('amount') is-invalid @enderror" id="pay_amount" name="amount"
                                        value="{{ old('amount', (float) $plan->plan_price) }}" required>
                                    @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="pay_date">Payment Date *</label>
                                    <input type="date" class="form-control @error('paid_at') is-invalid @enderror" id="pay_date" name="paid_at"
                                        value="{{ old('paid_at', now()->format('Y-m-d')) }}" required>
                                    @error('paid_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="pay_status">Status *</label>
                                    <select class="form-select" id="pay_status" name="status">
                                        @foreach ($recordStatuses as $k => $lbl)
                                            <option value="{{ $k }}" @selected(old('status', 'paid') === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label" for="pay_period_start">Cycle Start Date</label>
                                    <input type="date" class="form-control" id="pay_period_start" name="period_start"
                                        value="{{ old('period_start', $plan->cycle_start_date?->format('Y-m-d') ?? now()->startOfMonth()->format('Y-m-d')) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="pay_period_end">Cycle End Date</label>
                                    <input type="date" class="form-control" id="pay_period_end" name="period_end"
                                        value="{{ old('period_end', $plan->cycle_end_date?->format('Y-m-d') ?? now()->endOfMonth()->format('Y-m-d')) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="pay_method">Method</label>
                                    <select class="form-select" id="pay_method" name="payment_method">
                                        @foreach ($paymentMethods as $m)
                                            <option value="{{ $m }}" @selected(old('payment_method') === $m)>{{ $m }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="pay_ref">Transaction / Receipt Reference</label>
                                    <input type="text" class="form-control" id="pay_ref" name="reference" value="{{ old('reference') }}" placeholder="e.g., INV-2026-11 / Bank Ref">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="pay_notes">Notes</label>
                                    <input type="text" class="form-control" id="pay_notes" name="notes" value="{{ old('notes') }}" placeholder="Optional billing note">
                                </div>

                                <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                                    <div class="form-check m-0">
                                        <input class="form-check-input" type="checkbox" id="sync_plan_cycle" name="sync_plan_cycle" value="1" checked>
                                        <label class="form-check-label" for="sync_plan_cycle">Also update active cycle start/end &amp; due date from this payment</label>
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bx bx-plus me-1" aria-hidden="true"></i>Record Payment
                                    </button>
                                </div>
                            </div>
                        </form>
                    </section>

                    {{-- Payment History Table --}}
                    <section class="card adm-panel">
                        <div class="adm-panel-head mb-3">
                            <div>
                                <h2 class="adm-panel-title">Payment History</h2>
                                <p class="adm-panel-note mt-1 mb-0">Total paid collected: <strong>{{ $money($totalCollected) }}</strong></p>
                            </div>
                        </div>

                        @if ($payments->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table adm-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Paid Date</th>
                                            <th>Billing Cycle</th>
                                            <th>Method / Ref</th>
                                            <th>Status</th>
                                            <th class="text-end">Amount</th>
                                            <th class="text-end"><span class="visually-hidden">Actions</span></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($payments as $p)
                                            <tr>
                                                <td class="text-nowrap">{{ $p->paid_at?->format('j M Y') }}</td>
                                                <td class="text-nowrap">
                                                    @if ($p->period_start && $p->period_end)
                                                        {{ $p->period_start->format('j M Y') }} – {{ $p->period_end->format('j M Y') }}
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="fw-medium">{{ $p->payment_method ?: '—' }}</div>
                                                    @if ($p->reference)
                                                        <div class="adm-product-meta">{{ $p->reference }}</div>
                                                    @endif
                                                    @if ($p->notes)
                                                        <div class="adm-product-meta">{{ $p->notes }}</div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="badge {{ $statusBadges[$p->status] ?? 'bg-secondary' }}">{{ ucfirst($p->status) }}</span>
                                                </td>
                                                <td class="text-end text-nowrap adm-num fw-semibold">{{ $p->currency_code }} {{ number_format((float) $p->amount, 2) }}</td>
                                                <td class="text-end">
                                                    <form method="POST" action="{{ route('superadmin.payments.delete', $p->id) }}" onsubmit="return confirm('Remove this payment record?');" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-icon btn-danger" title="Delete payment" aria-label="Delete payment">
                                                            <i class="bx bx-trash" aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @if ($payments->hasPages())
                                <div class="adm-pager">
                                    {{ $payments->links('pagination::bootstrap-5') }}
                                </div>
                            @endif
                        @else
                            <div class="adm-empty">
                                <i class="bx bx-receipt" aria-hidden="true"></i>
                                <p>No client payments recorded yet.</p>
                            </div>
                        @endif
                    </section>
                </div>

                <div class="adm-form-side">
                    <section class="card adm-panel">
                        <h2 class="adm-panel-title mb-1">Client Payment Status</h2>
                        <p class="adm-panel-note mt-0 mb-3">Update the client's current billing state and next due date.</p>

                        <form method="POST" action="{{ route('superadmin.payment-status.update') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="ps_status">Payment Status *</label>
                                <select class="form-select" id="ps_status" name="payment_status">
                                    @foreach ($paymentStatuses as $k => $lbl)
                                        <option value="{{ $k }}" @selected(old('payment_status', $plan->payment_status) === $k)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="ps_due">Next Due Date</label>
                                <input type="date" class="form-control" id="ps_due" name="next_due_date"
                                    value="{{ old('next_due_date', $plan->next_due_date?->format('Y-m-d')) }}">
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="ps_ref">Latest Reference</label>
                                <input type="text" class="form-control" id="ps_ref" name="payment_reference"
                                    value="{{ old('payment_reference', $plan->payment_reference) }}" placeholder="Invoice / receipt #">
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="ps_notes">Internal Billing Notes</label>
                                <textarea class="form-control" id="ps_notes" name="payment_notes" rows="3"
                                    placeholder="Payment terms, contact person, etc.">{{ old('payment_notes', $plan->payment_notes) }}</textarea>
                            </div>

                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="ps_suspended" name="is_suspended" value="1"
                                    @checked(old('is_suspended', $plan->is_suspended))>
                                <label class="form-check-label fw-medium" for="ps_suspended">Suspend client system access</label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bx bx-check me-1" aria-hidden="true"></i>Update Payment Status
                            </button>
                        </form>
                    </section>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
