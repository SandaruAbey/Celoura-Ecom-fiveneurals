@push('title')
    Dashboard
@endpush

@php
    // Reports are in the base currency. Orders in other currencies count at their own rate.
    $money = fn ($value) => \App\Models\Currency::base()->format($value);
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $badges = ['pending' => 'warning', 'shipped' => 'info', 'delivered' => 'success', 'cancelled' => 'danger'];
    $canOrders = auth()->user()->can('view_order_management');
    $canProducts = auth()->user()->can('view_product_management');
    $canCustomers = auth()->user()->can('view_customer_management');
    $attention = array_values(array_filter($attention, fn ($row) => auth()->user()->can($row['permission'])));
    $hasSales = array_sum($trend['sales']) > 0 || array_sum($trend['previous']) > 0;
@endphp

<x-app-layout>
    <div class="adm-dash">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">{{ $greeting }}, {{ Str::before(auth()->user()->name, ' ') }}</h1>
                <p class="adm-page-sub">{{ now()->format('l, j F Y') }}</p>
            </div>
            @can('create_product_management')
                <div class="adm-page-actions">
                    <a class="btn btn-primary" href="{{ route('products.create') }}">
                        <i class="bx bx-plus me-1" aria-hidden="true"></i>Add product
                    </a>
                </div>
            @endcan
        </header>

        @if ($canOrders || $canCustomers)
            <nav class="adm-segment" aria-label="Period shown">
                @foreach (\App\Services\DashboardReport::DISPLAY_PERIODS as $key => $label)
                    <a href="{{ route('dashboard', ['period' => $key]) }}" @class(['is-active' => (string) $key === $period])
                        @if ((string) $key === $period) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <section class="adm-kpis" aria-label="Key numbers for the last {{ $periodLabel }}">
                @if ($canOrders)
                    @include('dashboard.kpi', ['label' => 'Sales', 'display' => $money($metrics['sales']['value']), 'metric' => $metrics['sales']])
                    @include('dashboard.kpi', ['label' => 'Net profit', 'display' => $money($metrics['profit']['value']), 'metric' => $metrics['profit']])
                    @include('dashboard.kpi', ['label' => 'Orders', 'display' => number_format($metrics['orders']['value']), 'metric' => $metrics['orders']])
                    @include('dashboard.kpi', ['label' => 'Average order value', 'display' => $money($metrics['average']['value']), 'metric' => $metrics['average']])
                @endif
                @if ($canCustomers)
                    @include('dashboard.kpi', ['label' => 'New customers', 'display' => number_format($metrics['customers']['value']), 'metric' => $metrics['customers']])
                @endif
            </section>
        @endif

        <div class="adm-dash-grid">
            @if ($canOrders)
                @php
                    $salesChange = $metrics['sales']['change'];
                    $salesDir = $salesChange === null || $salesChange === 0 ? 'flat' : ($salesChange > 0 ? 'up' : 'down');
                @endphp
                <section class="card adm-panel adm-span-main adm-forecast-panel" aria-labelledby="adSalesTitle">
                    <div class="adm-forecast-top">
                        <div>
                            <h2 class="adm-panel-title" id="adSalesTitle">Revenue Forecast</h2>
                            @if ($hasSales)
                                <div class="adm-forecast-headline">
                                    <span class="adm-forecast-amount">{{ $money($metrics['sales']['value']) }}</span>
                                    @if ($salesChange !== null)
                                        <span class="adm-delta is-{{ $salesDir }}">
                                            @if ($salesDir === 'up')
                                                <span class="adm-delta-symbol">▲</span> +{{ abs($salesChange) }}%
                                            @elseif ($salesDir === 'down')
                                                <span class="adm-delta-symbol">▼</span> −{{ abs($salesChange) }}%
                                            @else
                                                0%
                                            @endif
                                        </span>
                                        <span class="adm-forecast-compare">vs previous {{ $periodLabel }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        @can('view_finance_management')
                            @if (systemControl()->featureEnabled('finance'))
                                <a class="adm-panel-link" href="{{ route('finance.index', ['period' => $period]) }}">
                                    Finance report <i class="bx bx-right-arrow-alt" aria-hidden="true"></i>
                                </a>
                            @endif
                        @endcan
                    </div>

                    @if ($hasSales)
                        <div class="adm-forecast-meta">
                            <div class="adm-forecast-badges">
                                <span class="adm-forecast-target-pill">
                                    Sales target achieved <strong>{{ $trend['targetRatio'] }}%</strong>
                                </span>
                                <span class="adm-forecast-profit-pill">
                                    Spend <strong>{{ $money($trend['totalSpend']) }}</strong> · Profit <strong>{{ $money($trend['netProfit']) }}</strong> ({{ $trend['profitMargin'] }}%)
                                </span>
                                <nav class="adm-segment adm-forecast-segment" aria-label="Chart period">
                                    @foreach (\App\Services\DashboardReport::DISPLAY_PERIODS as $key => $label)
                                        <a href="{{ route('dashboard', ['period' => $key]) }}" @class(['is-active' => (string) $key === $period])
                                            @if ((string) $key === $period) aria-current="true" @endif>{{ $label }}</a>
                                    @endforeach
                                </nav>
                            </div>

                            <ul class="adm-dot-legend" aria-hidden="true">
                                <li><span class="adm-dot-swatch is-above"></span>Above target</li>
                                <li><span class="adm-dot-swatch is-track"></span>On track</li>
                                <li><span class="adm-dot-swatch is-below"></span>Below target</li>
                            </ul>
                        </div>

                        <div class="adm-dotchart-wrap">
                            <div id="adSalesChart" class="adm-dotchart" role="img"
                                aria-label="Dot matrix revenue forecast chart for the last {{ $periodLabel }}. The table that follows has the same figures.">
                            </div>
                            <div id="adDotTooltip" class="adm-dot-tooltip" hidden></div>
                        </div>

                        <table class="visually-hidden">
                            <caption>Sales for the last {{ $periodLabel }}</caption>
                            <thead>
                                <tr><th scope="col">Date</th><th scope="col">Sales</th><th scope="col">Previous period</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($trend['labels'] as $i => $label)
                                    <tr><th scope="row">{{ $label }}</th><td>{{ $money($trend['sales'][$i]) }}</td><td>{{ $money($trend['previous'][$i]) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="adm-empty">
                            <i class="bx bx-line-chart" aria-hidden="true"></i>
                            <p>No sales in this period yet.</p>
                        </div>
                    @endif
                </section>
            @endif

            @if ($canOrders || $canProducts)
                <section class="card adm-panel adm-span-side" aria-labelledby="adAttentionTitle">
                    <div class="adm-panel-head">
                        <h2 class="adm-panel-title" id="adAttentionTitle">Needs attention</h2>
                    </div>
                    @if ($attention)
                        <ul class="adm-tasks">
                            @foreach ($attention as $task)
                                <li>
                                    <a class="adm-task" href="{{ $task['url'] }}">
                                        <span class="adm-task-icon is-{{ $task['tone'] }}"><i class="bx {{ $task['icon'] }}" aria-hidden="true"></i></span>
                                        <span class="adm-task-text">
                                            <span class="adm-task-label">{{ $task['label'] }}</span>
                                            <span class="adm-task-hint">{{ $task['hint'] }}</span>
                                        </span>
                                        <span class="adm-task-count">{{ number_format($task['count']) }}</span>
                                        <i class="bx bx-chevron-right adm-task-arrow" aria-hidden="true"></i>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="adm-empty">
                            <i class="bx bx-check-circle" aria-hidden="true"></i>
                            <p>All caught up. Nothing is waiting for you.</p>
                        </div>
                    @endif
                </section>
            @endif

            @if ($canOrders)
                <section class="card adm-panel adm-span-main" aria-labelledby="adRecentTitle">
                    <div class="adm-panel-head">
                        <h2 class="adm-panel-title" id="adRecentTitle">Recent orders</h2>
                        <a class="adm-panel-link" href="{{ route('orders', ['placed' => 1]) }}">View all</a>
                    </div>
                    @if ($recentOrders->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table adm-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Order</th>
                                        <th scope="col" class="adm-col-customer">Customer</th>
                                        <th scope="col" class="adm-col-placed">Placed</th>
                                        <th scope="col" class="adm-col-payment">Payment</th>
                                        <th scope="col">Status</th>
                                        <th scope="col" class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentOrders as $order)
                                        @php
                                            $custName = trim(($order->customerInfo->first_name ?? '').' '.($order->customerInfo->last_name ?? '')) ?: 'Guest';
                                            $initials = collect(explode(' ', $custName))->map(fn($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('');
                                            $avatarColors = ['#FDE2CF', '#E0E7FF', '#DCFCE7', '#FEF3C7', '#F3E8FF', '#E0F2FE'];
                                            $bgColor = $avatarColors[$order->id % count($avatarColors)];
                                        @endphp
                                        <tr>
                                            <td><a class="adm-order-link stretched-link" href="{{ route('orders.show', $order->order_uuid) }}">{{ $order->orderNumber() }}</a></td>
                                            <td class="adm-col-customer">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="adm-avatar-initial" style="background-color: {{ $bgColor }}; color: #27272A;">
                                                        {{ $initials ?: 'G' }}
                                                    </span>
                                                    <span>{{ $custName }}</span>
                                                </div>
                                            </td>
                                            <td class="adm-col-placed text-nowrap">
                                                <time datetime="{{ $order->created_at->toIso8601String() }}" title="{{ $order->created_at->format('j F Y, g:i a') }}">{{ $order->created_at->diffForHumans() }}</time>
                                            </td>
                                            <td class="adm-col-payment">
                                                @if ($order->payment_status === 'paid')
                                                    <span class="badge bg-success">Paid</span>
                                                @else
                                                    <span class="badge bg-secondary">Cash on delivery</span>
                                                @endif
                                            </td>
                                            <td><span class="badge bg-{{ $badges[$order->statusKey()] }}">{{ $order->statusLabel() }}</span></td>
                                            <td class="text-end text-nowrap adm-num">{{ $money($order->total_amount) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        {{ $recentOrders->links('pagination::bootstrap-5') }}
                    @else
                        <div class="adm-empty">
                            <i class="bx bx-receipt" aria-hidden="true"></i>
                            <p>Orders will appear here once customers start buying.</p>
                        </div>
                    @endif
                </section>

                <section class="card adm-panel adm-span-side" aria-labelledby="adStatusTitle">
                    <div class="adm-panel-head">
                        <h2 class="adm-panel-title" id="adStatusTitle">Orders by status</h2>
                        <span class="adm-panel-note">Last {{ $periodLabel }}</span>
                    </div>
                    @if ($statuses['total'] > 0)
                        <div class="adm-stack" aria-hidden="true">
                            @foreach ($statuses['rows'] as $row)
                                @if ($row['count'] > 0)
                                    <span class="adm-stack-part is-{{ $row['key'] }}" style="flex-grow: {{ $row['count'] }}"></span>
                                @endif
                            @endforeach
                        </div>
                        <ul class="adm-status-list">
                            @foreach ($statuses['rows'] as $row)
                                <li>
                                    <a href="{{ route('orders', ['order_status' => $row['key'], 'placed' => 1]) }}">
                                        <span class="adm-dot is-{{ $row['key'] }}" aria-hidden="true"></span>
                                        <span class="adm-status-label">{{ $row['label'] }}</span>
                                        <span class="adm-status-share">{{ $row['share'] }}%</span>
                                        <span class="adm-status-count">{{ number_format($row['count']) }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="adm-empty">
                            <i class="bx bx-pie-chart-alt-2" aria-hidden="true"></i>
                            <p>No orders in this period.</p>
                        </div>
                    @endif
                </section>

                <section class="card adm-panel adm-span-main" aria-labelledby="adTopTitle">
                    <div class="adm-panel-head">
                        <h2 class="adm-panel-title" id="adTopTitle">Top products</h2>
                        <span class="adm-panel-note">Last {{ $periodLabel }}</span>
                    </div>
                    @if ($topProducts->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table adm-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Product</th>
                                        <th scope="col" class="text-end">Units</th>
                                        <th scope="col" class="text-end">Sales</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($topProducts as $item)
                                        <tr>
                                            <td>
                                                <div class="adm-product">
                                                    <img src="{{ $item->product?->image ? asset('storage/products/'.$item->product->image) : asset('assets/img/no-product.png') }}" alt="" width="44" height="44" loading="lazy">
                                                    <div>
                                                        @if ($item->product)
                                                            @can('update_product_management')
                                                                <a class="adm-product-name" href="{{ route('products.edit', $item->product->id) }}">{{ $item->product->name }}</a>
                                                            @else
                                                                <span class="adm-product-name">{{ $item->product->name }}</span>
                                                            @endcan
                                                            <span class="adm-product-meta">{{ $item->product->category->name ?? '' }}</span>
                                                        @else
                                                            <span class="adm-product-name">Deleted product</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end adm-num">{{ number_format($item->units) }}</td>
                                            <td class="text-end text-nowrap adm-num">{{ $money($item->sales) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        {{ $topProducts->links('pagination::bootstrap-5') }}
                    @else
                        <div class="adm-empty">
                            <i class="bx bx-package" aria-hidden="true"></i>
                            <p>No products sold in this period.</p>
                        </div>
                    @endif
                </section>

                <section class="card adm-panel adm-span-side" aria-labelledby="adCategoryTitle">
                    <div class="adm-panel-head">
                        <h2 class="adm-panel-title" id="adCategoryTitle">Sales by category</h2>
                        <span class="adm-panel-note">Last {{ $periodLabel }}</span>
                    </div>
                    @if ($categories)
                        <ul class="adm-bars">
                            @foreach ($categories as $row)
                                <li>
                                    <div class="adm-bar-text">
                                        <span class="adm-bar-name">{{ $row['name'] }}</span>
                                        <span class="adm-bar-value">{{ $money($row['sales']) }}</span>
                                    </div>
                                    <div class="adm-bar" aria-hidden="true"><span style="width: {{ $row['width'] }}%"></span></div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="adm-empty">
                            <i class="bx bx-category" aria-hidden="true"></i>
                            <p>No sales in this period.</p>
                        </div>
                    @endif
                </section>
            @endif
        </div>

        @unless ($canOrders || $canProducts || $canCustomers)
            <div class="card adm-panel">
                <div class="adm-empty">
                    <i class="bx bx-lock-alt" aria-hidden="true"></i>
                    <p>Use the menu to reach the sections your role can open.</p>
                </div>
            </div>
        @endunless
    </div>

    @if ($canOrders && $hasSales)
        @push('scripts')
            <script>
                (function () {
                    const trend = @json($trend);
                    const currency = @json(\App\Models\Currency::base()->symbol);
                    const full = new Intl.NumberFormat('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    const container = document.getElementById('adSalesChart');
                    const tooltip = document.getElementById('adDotTooltip');
                    if (!container) return;

                    const MAX_DOTS = 12;
                    const actualVals = Array.isArray(trend.sales) ? trend.sales : [];
                    const prevVals = Array.isArray(trend.previous) ? trend.previous : [];
                    const actualLabels = Array.isArray(trend.labels) ? trend.labels : [];

                    function compressSeries(vals, labels, prev, maxCols) {
                        if (vals.length <= maxCols) {
                            return vals.map((v, i) => ({
                                val: Number(v) || 0,
                                prev: Number(prev[i] || 0),
                                label: labels[i] || '',
                            }));
                        }
                        const out = [];
                        for (let c = 0; c < maxCols; c++) {
                            const s = Math.floor((c * vals.length) / maxCols);
                            const e = Math.max(s + 1, Math.floor(((c + 1) * vals.length) / maxCols));
                            let sum = 0, psum = 0;
                            for (let k = s; k < e; k++) {
                                sum += Number(vals[k]) || 0;
                                psum += Number(prev[k]) || 0;
                            }
                            const lbl = e - s > 1 ? `${labels[s]} – ${labels[e - 1]}` : (labels[s] || '');
                            out.push({ val: sum / (e - s), prev: psum / (e - s), label: lbl });
                        }
                        return out;
                    }

                    const isMobile = window.innerWidth < 640;
                    const actualCols = compressSeries(actualVals, actualLabels, prevVals, isMobile ? 15 : 30);
                    const maxVal = Math.max(...actualCols.map((c) => c.val), 1);

                    function dotCount(val) {
                        if (val <= 0) return 1;
                        const n = Math.round((val / maxVal) * MAX_DOTS);
                        return Math.max(2, Math.min(MAX_DOTS, n));
                    }

                    function dotTierClass(rowIndex) {
                        // rowIndex 1 is bottom, MAX_DOTS is top
                        if (rowIndex >= 10) return 'is-above';
                        if (rowIndex >= 5) return 'is-track';
                        return 'is-below';
                    }

                    const grid = document.createElement('div');
                    grid.className = 'adm-dotchart-grid';

                    const actualWrap = document.createElement('div');
                    actualWrap.className = 'adm-dotchart-actual';

                    actualCols.forEach((col) => {
                        const colEl = document.createElement('div');
                        colEl.className = 'adm-dotchart-col';
                        colEl.tabIndex = 0;
                        colEl.dataset.label = col.label;
                        colEl.dataset.val = full.format(col.val);
                        colEl.dataset.prev = full.format(col.prev);

                        const count = dotCount(col.val);
                        for (let r = 1; r <= count; r++) {
                            const dot = document.createElement('span');
                            dot.className = 'adm-dotchart-dot ' + (col.val <= 0 ? 'is-zero' : dotTierClass(r));
                            colEl.appendChild(dot);
                        }
                        actualWrap.appendChild(colEl);
                    });

                    grid.appendChild(actualWrap);

                    const axis = document.createElement('div');
                    if (actualCols.length <= 12 && !isMobile) {
                        axis.className = 'adm-dotchart-axis is-spread';
                        actualCols.forEach((col) => {
                            const span = document.createElement('span');
                            span.textContent = col.label;
                            axis.appendChild(span);
                        });
                    } else {
                        axis.className = 'adm-dotchart-axis';
                        const startLbl = actualLabels[0] || '';
                        const midLbl = actualLabels[Math.floor(actualLabels.length / 2)] || '';
                        const endLbl = actualLabels[actualLabels.length - 1] || '';
                        axis.innerHTML = `
                            <span class="adm-dotchart-axis-start">${startLbl}</span>
                            <span class="adm-dotchart-axis-mid">${midLbl}</span>
                            <span class="adm-dotchart-axis-end">${endLbl}</span>
                        `;
                    }

                    container.innerHTML = '';
                    container.appendChild(grid);
                    container.appendChild(axis);

                    // Interactive tooltip on hover / focus
                    if (tooltip) {
                        const wrap = container.closest('.adm-dotchart-wrap');
                        function showTip(colEl) {
                            const title = colEl.dataset.label;
                            const body = `Sales: <strong>${currency} ${colEl.dataset.val}</strong><br>Previous: ${currency} ${colEl.dataset.prev}`;
                            tooltip.innerHTML = `<div class="adm-dot-tip-title">${title}</div><div class="adm-dot-tip-body">${body}</div>`;
                            tooltip.hidden = false;

                            const wrapRect = wrap.getBoundingClientRect();
                            const colRect = colEl.getBoundingClientRect();
                            const left = colRect.left - wrapRect.left + (colRect.width / 2);
                            const clampedLeft = Math.max(76, Math.min(wrapRect.width - 76, left));
                            tooltip.style.left = clampedLeft + 'px';
                        }

                        function hideTip() {
                            tooltip.hidden = true;
                        }

                        container.addEventListener('mouseover', (e) => {
                            const col = e.target.closest('.adm-dotchart-col');
                            if (col) showTip(col);
                        });
                        container.addEventListener('mouseout', (e) => {
                            if (!container.contains(e.relatedTarget)) hideTip();
                        });
                        container.addEventListener('focusin', (e) => {
                            const col = e.target.closest('.adm-dotchart-col');
                            if (col) showTip(col);
                        });
                        container.addEventListener('focusout', hideTip);
                    }
                })();
            </script>
        @endpush
    @endif
</x-app-layout>
