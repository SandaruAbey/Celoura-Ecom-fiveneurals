@push('title')
    Finance
@endpush

@php
    $money = fn ($value) => $currency->format($value);
    $filtered = $search !== '' || $categoryId !== null || $sort !== 'income';
    $exportUrl = route('finance.export', array_filter([
        'period' => $period,
        'search' => $search !== '' ? $search : null,
        'category_id' => $categoryId,
        'sort' => $sort,
    ]));
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Finance</h1>
                <p class="adm-page-sub">Income, costs, and profit across store orders and external sales ({{ strtolower($periodLabel) }}).</p>
            </div>
            @can('export_finance_management')
                <div class="adm-page-actions">
                    <a class="btn btn-secondary" href="{{ $exportUrl }}">
                        <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                    </a>
                </div>
            @endcan
        </header>

        {{-- Period Switcher --}}
        <nav class="adm-segment" aria-label="Finance period">
            @foreach ($periods as $key => $label)
                <a href="{{ route('finance.index', array_filter(['period' => $key, 'search' => $search !== '' ? $search : null, 'category_id' => $categoryId, 'sort' => $sort !== 'income' ? $sort : null])) }}"
                    @class(['is-active' => $period === (string) $key])
                    @if ($period === (string) $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        {{-- 4 Finance KPI Cards --}}
        <section class="adm-kpis" aria-label="Financial summary">
            <div class="adm-kpi-card">
                <div class="adm-kpi-top">
                    <div class="adm-kpi-title-wrap">
                        <span class="adm-kpi-icon-box" style="background: #E8F7EE; color: #15803D;">
                            <i class="bx bx-trending-up" aria-hidden="true"></i>
                        </span>
                        <span class="adm-kpi-title">Total Income</span>
                    </div>
                </div>
                <div class="adm-kpi-bottom">
                    <div class="adm-kpi-metric-wrap">
                        <span class="adm-kpi-value">{{ $money($summary['total_income']) }}</span>
                        <span class="text-muted" style="font-size: 12px;">{{ number_format($summary['orders_count']) }} store {{ Str::plural('order', $summary['orders_count']) }}
                            &middot; {{ number_format($summary['external_count']) }} external {{ Str::plural('sale', $summary['external_count']) }} · {{ number_format($summary['units_sold']) }} units</span>
                    </div>
                </div>
            </div>

            <div class="adm-kpi-card">
                <div class="adm-kpi-top">
                    <div class="adm-kpi-title-wrap">
                        <span class="adm-kpi-icon-box" style="background: {{ brand()->rgba(brand()->accentColor(), 0.12) }}; color: {{ brand()->accentColor() }};">
                            <i class="bx bx-cart-download" aria-hidden="true"></i>
                        </span>
                        <span class="adm-kpi-title">Total Spend (COGS)</span>
                    </div>
                </div>
                <div class="adm-kpi-bottom">
                    <div class="adm-kpi-metric-wrap">
                        <span class="adm-kpi-value">{{ $money($summary['total_spend']) }}</span>
                        <span class="text-muted" style="font-size: 12px;">Purchase cost of sold items</span>
                    </div>
                </div>
            </div>

            <div class="adm-kpi-card">
                <div class="adm-kpi-top">
                    <div class="adm-kpi-title-wrap">
                        <span class="adm-kpi-icon-box" style="background: #F3EDFF; color: #7C3AED;">
                            <i class="bx bx-wallet" aria-hidden="true"></i>
                        </span>
                        <span class="adm-kpi-title">Net Profit</span>
                    </div>
                </div>
                <div class="adm-kpi-bottom">
                    <div class="adm-kpi-metric-wrap">
                        <span class="adm-kpi-value">{{ $money($summary['net_profit']) }}</span>
                        <span class="adm-kpi-delta">
                            <span class="adm-delta {{ $summary['net_profit'] > 0 ? 'is-up' : ($summary['net_profit'] < 0 ? 'is-down' : 'is-flat') }}">
                                {{ $summary['margin'] }}% margin
                            </span>
                        </span>
                    </div>
                </div>
            </div>

            <div class="adm-kpi-card">
                <div class="adm-kpi-top">
                    <div class="adm-kpi-title-wrap">
                        <span class="adm-kpi-icon-box" style="background: #E8F0FE; color: #2563EB;">
                            <i class="bx bx-package" aria-hidden="true"></i>
                        </span>
                        <span class="adm-kpi-title">Inventory Spend Value</span>
                    </div>
                </div>
                <div class="adm-kpi-bottom">
                    <div class="adm-kpi-metric-wrap">
                        <span class="adm-kpi-value">{{ $money($summary['inventory_value']) }}</span>
                        <span class="text-muted" style="font-size: 12px;">Current stock × purchase value</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Product-wise Finance Table --}}
        <section class="card adm-panel" aria-label="Product-wise spend and income">
            <div class="adm-panel-head mb-3">
                <div>
                    <h2 class="adm-panel-title">Product-Wise Spend &amp; Income</h2>
                    <p class="text-muted mb-0" style="font-size: 13px;">Compare unit purchase cost against revenue and profit for every product.</p>
                </div>
            </div>

            <form class="adm-toolbar" method="GET" action="{{ route('finance.index') }}" role="search">
                <input type="hidden" name="period" value="{{ $period }}">
                <div class="adm-search">
                    <label class="visually-hidden" for="financeSearch">Search products</label>
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <input class="form-control" type="search" id="financeSearch" name="search" value="{{ $search }}" placeholder="Search by product name">
                </div>
                <div class="adm-filter">
                    <label class="visually-hidden" for="financeCategory">Category</label>
                    <select class="form-select" id="financeCategory" name="category_id">
                        <option value="">All categories</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="adm-filter">
                    <label class="visually-hidden" for="financeSort">Sort by</label>
                    <select class="form-select" id="financeSort" name="sort">
                        @foreach ($sorts as $key => $label)
                            <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-secondary" type="submit">Search</button>
                @if ($filtered)
                    <a class="btn btn-link adm-clear" href="{{ route('finance.index', ['period' => $period]) }}">Clear</a>
                @endif
            </form>

            @if ($products->isNotEmpty())
                <div class="table-responsive">
                    <table class="table adm-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Product</th>
                                <th scope="col" class="text-end adm-hide-md">Purchase Cost</th>
                                <th scope="col" class="text-end adm-hide-lg">Selling Price</th>
                                <th scope="col" class="text-end">Units Sold</th>
                                <th scope="col" class="text-end">Total Spend</th>
                                <th scope="col" class="text-end">Total Income</th>
                                <th scope="col" class="text-end">Net Profit</th>
                                <th scope="col" class="text-end adm-hide-lg">Stock Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $row)
                                @php
                                    $income = (float) $row->total_income;
                                    $spend = (float) $row->total_spend;
                                    $profit = (float) $row->net_profit;
                                    $margin = $income > 0 ? round(($profit / $income) * 100, 1) : null;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="adm-product">
                                            @if ($row->image)
                                                <img src="{{ asset('storage/products/' . $row->image) }}" alt="" width="40" height="40" loading="lazy">
                                            @else
                                                <span class="adm-thumb-empty" aria-hidden="true"><i class="bx bx-package"></i></span>
                                            @endif
                                            <div class="adm-product-info">
                                                @can('update_product_management')
                                                    <a class="adm-product-name" href="{{ route('products.edit', $row->id) }}">{{ $row->name }}</a>
                                                @else
                                                    <span class="adm-product-name">{{ $row->name }}</span>
                                                @endcan
                                                <span class="adm-product-meta">{{ $row->category_name ?: 'Uncategorized' }} · {{ (int) $row->available_qty }} in stock</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-end adm-hide-md text-nowrap">{{ $money($row->purchase_price) }}</td>
                                    <td class="text-end adm-hide-lg text-nowrap">{{ $money($row->price) }}</td>
                                    <td class="text-end text-nowrap">
                                        {{ number_format((int) $row->units_sold) }}
                                        @if ($row->external_units > 0)
                                            <small class="d-block text-muted">{{ number_format((int) $row->external_units) }} external</small>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap text-muted">{{ $money($spend) }}</td>
                                    <td class="text-end text-nowrap fw-medium text-dark">{{ $money($income) }}</td>
                                    <td class="text-end text-nowrap">
                                        <div class="fw-semibold {{ $profit > 0 ? 'text-success' : ($profit < 0 ? 'text-danger' : 'text-dark') }}">
                                            {{ $money($profit) }}
                                        </div>
                                        @if ($margin !== null)
                                            <span class="text-muted" style="font-size: 11.5px;">{{ $margin }}% margin</span>
                                        @endif
                                    </td>
                                    <td class="text-end adm-hide-lg text-nowrap text-muted">{{ $money($row->stock_value) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($products->hasPages())
                    <div class="adm-pager">
                        {{ $products->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @else
                <div class="adm-empty">
                    <span class="adm-empty-icon"><i class="bx bx-line-chart" aria-hidden="true"></i></span>
                    <p class="mb-0">No products match this filter yet.</p>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
