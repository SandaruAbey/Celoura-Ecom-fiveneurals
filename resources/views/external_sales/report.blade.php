@push('title')
    Platform Sales Report
@endpush

@php
    $money = fn ($value) => $currency->format($value);
    $filtered = $search !== '' || $categoryId !== null || $sort !== 'total_units';
    $exportUrl = route('external-sales.report.export', array_filter([
        'period' => $period,
        'from' => $period === 'custom' ? $from : null,
        'to' => $period === 'custom' ? $to : null,
        'search' => $search !== '' ? $search : null,
        'category_id' => $categoryId,
        'sort' => $sort,
    ]));
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Platform Sales Report</h1>
                <p class="adm-page-sub">Compare products sold on {{ brand()->siteName() }} vs. external platforms ({{ strtolower($periodLabel) }}).</p>
            </div>
            <div class="adm-page-actions d-flex gap-2 flex-wrap">
                @can('view_external_sale_management')
                    <a href="{{ route('external-sales.index') }}" class="btn btn-secondary">
                        <i class="bx bx-receipt me-1" aria-hidden="true"></i>External Sales
                    </a>
                @endcan
                @can('export_external_sale_management')
                    @if (systemControl()->featureEnabled('csv_exports'))
                        <a class="btn btn-secondary" href="{{ $exportUrl }}">
                            <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                        </a>
                    @endif
                @endcan
            </div>
        </header>

        {{-- Period Switcher --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <nav class="adm-segment mb-0" aria-label="Report period">
                @foreach ($periods as $key => $label)
                    <a href="{{ route('external-sales.report', array_filter([
                        'period' => $key,
                        'from' => $key === 'custom' ? ($from ?: now()->subDays(30)->format('Y-m-d')) : null,
                        'to' => $key === 'custom' ? ($to ?: now()->format('Y-m-d')) : null,
                        'search' => $search !== '' ? $search : null,
                        'category_id' => $categoryId,
                        'sort' => $sort !== 'total_units' ? $sort : null,
                    ])) }}"
                        @class(['is-active' => $period === (string) $key])
                        @if ($period === (string) $key) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            @if ($period === 'custom')
                <form method="GET" action="{{ route('external-sales.report') }}" class="d-flex align-items-center gap-2 flex-wrap">
                    <input type="hidden" name="period" value="custom">
                    @if ($search !== '')<input type="hidden" name="search" value="{{ $search }}">@endif
                    @if ($categoryId)<input type="hidden" name="category_id" value="{{ $categoryId }}">@endif
                    @if ($sort !== 'total_units')<input type="hidden" name="sort" value="{{ $sort }}">@endif
                    <input type="date" name="from" class="form-control form-control-sm" style="width: auto;" value="{{ $from }}">
                    <span class="text-muted small">to</span>
                    <input type="date" name="to" class="form-control form-control-sm" style="width: auto;" value="{{ $to }}">
                    <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                </form>
            @endif
        </div>

        {{-- 4 KPI Cards --}}
        <section class="adm-kpis" aria-label="Platform sales overview">
            <div class="adm-kpi-card">
                <div class="adm-kpi-top">
                    <div class="adm-kpi-title-wrap">
                        <span class="adm-kpi-icon-box" style="background: {{ brand()->rgba(brand()->accentColor(), 0.12) }}; color: {{ brand()->accentColor() }};">
                            <i class="bx bx-shopping-bag" aria-hidden="true"></i>
                        </span>
                        <span class="adm-kpi-title">This Platform</span>
                    </div>
                </div>
                <div class="adm-kpi-bottom">
                    <div class="adm-kpi-metric-wrap">
                        <span class="adm-kpi-value">{{ number_format($channelSummary['own_units']) }} <small class="fs-6 fw-normal text-muted">units</small></span>
                        <span class="text-muted" style="font-size: 12px;">
                            {{ $money($channelSummary['own_revenue']) }} · {{ number_format($channelSummary['own_orders']) }} {{ Str::plural('order', $channelSummary['own_orders']) }} ({{ $channelSummary['own_share'] }}%)
                        </span>
                    </div>
                </div>
            </div>

            <div class="adm-kpi-card">
                <div class="adm-kpi-top">
                    <div class="adm-kpi-title-wrap">
                        <span class="adm-kpi-icon-box" style="background: #FEF3C7; color: #D97706;">
                            <i class="bx bx-store" aria-hidden="true"></i>
                        </span>
                        <span class="adm-kpi-title">Other Platforms</span>
                    </div>
                </div>
                <div class="adm-kpi-bottom">
                    <div class="adm-kpi-metric-wrap">
                        <span class="adm-kpi-value">{{ number_format($channelSummary['external_units']) }} <small class="fs-6 fw-normal text-muted">units</small></span>
                        <span class="text-muted" style="font-size: 12px;">
                            {{ $money($channelSummary['external_revenue']) }} · {{ number_format($channelSummary['external_entries']) }} {{ Str::plural('entry', $channelSummary['external_entries']) }} ({{ $channelSummary['external_share'] }}%)
                        </span>
                    </div>
                </div>
            </div>

            <div class="adm-kpi-card">
                <div class="adm-kpi-top">
                    <div class="adm-kpi-title-wrap">
                        <span class="adm-kpi-icon-box" style="background: #E8F7EE; color: #15803D;">
                            <i class="bx bx-layer" aria-hidden="true"></i>
                        </span>
                        <span class="adm-kpi-title">Combined Sales</span>
                    </div>
                </div>
                <div class="adm-kpi-bottom">
                    <div class="adm-kpi-metric-wrap">
                        <span class="adm-kpi-value">{{ number_format($channelSummary['total_units']) }} <small class="fs-6 fw-normal text-muted">units</small></span>
                        <span class="text-muted" style="font-size: 12px;">{{ $money($channelSummary['total_revenue']) }} across all channels</span>
                    </div>
                </div>
            </div>

            <div class="adm-kpi-card">
                <div class="adm-kpi-top">
                    <div class="adm-kpi-title-wrap">
                        <span class="adm-kpi-icon-box" style="background: #F3EDFF; color: #7C3AED;">
                            <i class="bx bx-trophy" aria-hidden="true"></i>
                        </span>
                        <span class="adm-kpi-title">Top External Platform</span>
                    </div>
                </div>
                <div class="adm-kpi-bottom">
                    <div class="adm-kpi-metric-wrap">
                        <span class="adm-kpi-value" style="font-size: 1.25rem;">
                            {{ $channelSummary['top_external'] ? $channelSummary['top_external']['name'] : 'None yet' }}
                        </span>
                        <span class="text-muted" style="font-size: 12px;">
                            @if ($channelSummary['top_external'])
                                {{ number_format($channelSummary['top_external']['units']) }} units · {{ $channelSummary['active_platforms'] }} active {{ Str::plural('platform', $channelSummary['active_platforms']) }}
                            @else
                                {{ $channelSummary['active_platforms'] }} active {{ Str::plural('platform', $channelSummary['active_platforms']) }} configured
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Channel Breakdown Table --}}
        <section class="card adm-panel mb-4" aria-label="Sales breakdown by platform">
            <div class="adm-panel-head mb-3">
                <h2 class="h6 mb-0 fw-semibold">Breakdown by Platform</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Platform</th>
                            <th class="text-end">Orders / Entries</th>
                            <th class="text-end">Units Sold</th>
                            <th style="width: 220px;">Unit Share</th>
                            <th class="text-end">Revenue ({{ $currency->code }})</th>
                            <th class="text-end">Revenue Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($channelSummary['channels'] as $channel)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span style="width: 10px; height: 10px; border-radius: 50%; background: {{ $channel['color'] }}; display: inline-block;"></span>
                                        <span class="fw-semibold">{{ $channel['name'] }}</span>
                                        @if ($channel['is_own'])
                                            <span class="badge bg-label-primary">Own Store</span>
                                        @elseif (! $channel['is_active'])
                                            <span class="badge bg-label-secondary">Disabled</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-end">{{ number_format($channel['orders']) }}</td>
                                <td class="text-end fw-semibold">{{ number_format($channel['units']) }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 8px;">
                                            <div class="progress-bar" role="progressbar" style="width: {{ $channel['unit_share'] }}%; background-color: {{ $channel['color'] }};" aria-valuenow="{{ $channel['unit_share'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                        <span class="small text-muted" style="min-width: 42px; text-align: right;">{{ $channel['unit_share'] }}%</span>
                                    </div>
                                </td>
                                <td class="text-end fw-semibold">{{ $money($channel['revenue']) }}</td>
                                <td class="text-end text-muted">{{ $channel['revenue_share'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Product-by-Product Comparison --}}
        <section class="card adm-panel" aria-label="Product sales by platform">
            <div class="adm-panel-head mb-3">
                <h2 class="h6 mb-0 fw-semibold">Product-wise Sales: This Platform vs. Other Platforms</h2>
            </div>

            <form method="GET" action="{{ route('external-sales.report') }}" class="row g-2 align-items-end mb-3">
                <input type="hidden" name="period" value="{{ $period }}">
                @if ($period === 'custom')
                    <input type="hidden" name="from" value="{{ $from }}">
                    <input type="hidden" name="to" value="{{ $to }}">
                @endif
                <div class="col-md-4">
                    <label class="form-label mb-1" for="rep_search">Search product</label>
                    <input type="text" id="rep_search" name="search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Product name...">
                </div>
                <div class="col-md-3">
                    <label class="form-label mb-1" for="rep_category">Category</label>
                    <select id="rep_category" name="category_id" class="form-select form-select-sm">
                        <option value="">All categories</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label mb-1" for="rep_sort">Sort by</label>
                    <select id="rep_sort" name="sort" class="form-select form-select-sm">
                        @foreach ($sorts as $key => $label)
                            <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Apply</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th class="text-end">Current Stock</th>
                            <th class="text-end">This Platform</th>
                            <th class="text-end">Other Platforms</th>
                            <th>External Breakdown</th>
                            <th class="text-end">Total Units</th>
                            <th class="text-end">Total Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $row)
                            @php
                                $pBreak = $perProductPlatforms[$row->id] ?? [];
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $row->name }}</div>
                                    <div class="small text-muted">{{ $row->category_name ?: 'Uncategorized' }}</div>
                                </td>
                                <td class="text-end">
                                    <span class="badge {{ (int) $row->available_qty <= 0 ? 'bg-label-danger' : ((int) $row->available_qty <= 10 ? 'bg-label-warning' : 'bg-label-secondary') }}">
                                        {{ number_format((int) $row->available_qty) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="fw-semibold">{{ number_format((int) $row->own_units) }}</div>
                                    <div class="small text-muted">{{ $money((float) $row->own_revenue) }}</div>
                                </td>
                                <td class="text-end">
                                    <div class="fw-semibold">{{ number_format((int) $row->external_units) }}</div>
                                    <div class="small text-muted">{{ $money((float) $row->external_revenue) }}</div>
                                </td>
                                <td>
                                    @if (empty($pBreak))
                                        <span class="text-muted small">—</span>
                                    @else
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($pBreak as $pInfo)
                                                <span class="badge" style="background-color: {{ $pInfo['color'] }}20; color: {{ $pInfo['color'] }}; font-weight: 600;">
                                                    {{ $pInfo['name'] }}: {{ number_format($pInfo['units']) }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end fw-bold">{{ number_format((int) $row->total_units) }}</td>
                                <td class="text-end fw-semibold">{{ $money((float) $row->total_revenue) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No products found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="mt-3">
                    {{ $products->links() }}
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
