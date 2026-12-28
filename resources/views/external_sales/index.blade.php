@push('title')
    External Sales
@endpush

@php
    $money = fn ($value) => $currency->format($value);
    $filtered = $platformId || $productId || $search !== '' || $from || $to;
    $exportUrl = route('external-sales.export', array_filter([
        'platform_id' => $platformId,
        'product_id' => $productId,
        'search' => $search !== '' ? $search : null,
        'from' => $from,
        'to' => $to,
    ]));
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">External Platform Sales</h1>
                <p class="adm-page-sub">Log products sold on external platforms (Amazon, Daraz, etc.) to keep inventory synced in real time.</p>
            </div>
            <div class="adm-page-actions d-flex gap-2 flex-wrap">
                @can('report_external_sale_management')
                    <a href="{{ route('external-sales.report') }}" class="btn btn-secondary">
                        <i class="bx bx-bar-chart-alt-2 me-1" aria-hidden="true"></i>Channel Report
                    </a>
                @endcan
                @can('view_sales_platform_management')
                    <a href="{{ route('sales-platforms.index') }}" class="btn btn-secondary">
                        <i class="bx bx-store me-1" aria-hidden="true"></i>Platforms
                    </a>
                @endcan
                @can('export_external_sale_management')
                    @if (systemControl()->featureEnabled('csv_exports'))
                        <a href="{{ $exportUrl }}" class="btn btn-secondary">
                            <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                        </a>
                    @endif
                @endcan
                @can('create_external_sale_management')
                    <a href="{{ route('external-sales.create') }}" class="btn btn-primary">
                        <i class="bx bx-plus me-1" aria-hidden="true"></i>Record External Sale
                    </a>
                @endcan
            </div>
        </header>

        {{-- Summary KPI Cards --}}
        <section class="adm-kpis" aria-label="External sales summary">
            <div class="adm-kpi-card">
                <div class="adm-kpi-top">
                    <div class="adm-kpi-title-wrap">
                        <span class="adm-kpi-icon-box" style="background: #E8F0FE; color: #2563EB;">
                            <i class="bx bx-receipt" aria-hidden="true"></i>
                        </span>
                        <span class="adm-kpi-title">Recorded Sales</span>
                    </div>
                </div>
                <div class="adm-kpi-bottom">
                    <div class="adm-kpi-metric-wrap">
                        <span class="adm-kpi-value">{{ number_format($summary['entries']) }}</span>
                        <span class="text-muted" style="font-size: 12px;">{{ $filtered ? 'Matching current filter' : 'Total logged entries' }}</span>
                    </div>
                </div>
            </div>

            <div class="adm-kpi-card">
                <div class="adm-kpi-top">
                    <div class="adm-kpi-title-wrap">
                        <span class="adm-kpi-icon-box" style="background: #FEF3C7; color: #D97706;">
                            <i class="bx bx-package" aria-hidden="true"></i>
                        </span>
                        <span class="adm-kpi-title">Units Deducted</span>
                    </div>
                </div>
                <div class="adm-kpi-bottom">
                    <div class="adm-kpi-metric-wrap">
                        <span class="adm-kpi-value">{{ number_format($summary['units']) }}</span>
                        <span class="text-muted" style="font-size: 12px;">Items sold on other platforms</span>
                    </div>
                </div>
            </div>

            <div class="adm-kpi-card">
                <div class="adm-kpi-top">
                    <div class="adm-kpi-title-wrap">
                        <span class="adm-kpi-icon-box" style="background: #E8F7EE; color: #15803D;">
                            <i class="bx bx-trending-up" aria-hidden="true"></i>
                        </span>
                        <span class="adm-kpi-title">External Revenue</span>
                    </div>
                </div>
                <div class="adm-kpi-bottom">
                    <div class="adm-kpi-metric-wrap">
                        <span class="adm-kpi-value">{{ $money($summary['revenue']) }}</span>
                        <span class="text-muted" style="font-size: 12px;">In base currency ({{ $currency->code }})</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="card adm-panel" aria-label="External sales list">
            <form method="GET" action="{{ route('external-sales.index') }}" class="row g-2 align-items-end mb-3">
                <div class="col-md-3">
                    <label class="form-label mb-1" for="filter_search">Search</label>
                    <input type="text" id="filter_search" name="search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Product, order ref, notes...">
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1" for="filter_platform">Platform</label>
                    <select id="filter_platform" name="platform_id" class="form-select form-select-sm">
                        <option value="">All platforms</option>
                        @foreach ($platforms as $platform)
                            <option value="{{ $platform->id }}" @selected($platformId === $platform->id)>{{ $platform->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1" for="filter_product">Product</label>
                    <select id="filter_product" name="product_id" class="form-select form-select-sm">
                        <option value="">All products</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected($productId === $product->id)>{{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1" for="filter_from">From</label>
                    <input type="date" id="filter_from" name="from" class="form-control form-control-sm" value="{{ $from }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1" for="filter_to">To</label>
                    <input type="date" id="filter_to" name="to" class="form-control form-control-sm" value="{{ $to }}">
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                </div>
                @if ($filtered)
                    <div class="col-12">
                        <a href="{{ route('external-sales.index') }}" class="small text-muted">Clear filters</a>
                    </div>
                @endif
            </form>

            @if ($sales->isEmpty())
                <div class="text-center py-5">
                    <i class="bx bx-store-alt" style="font-size: 40px; color: #94A3B8;"></i>
                    <p class="mt-2 mb-3 text-muted">{{ $filtered ? 'No external sales match your filters.' : 'No external platform sales recorded yet.' }}</p>
                    @can('create_external_sale_management')
                        <a href="{{ route('external-sales.create') }}" class="btn btn-primary btn-sm">
                            <i class="bx bx-plus me-1"></i>Record first external sale
                        </a>
                    @endcan
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Platform</th>
                                <th>Product</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Total</th>
                                <th>Order Ref</th>
                                <th>Logged By</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sales as $sale)
                                <tr>
                                    <td class="text-nowrap">{{ $sale->sold_at?->format('Y-m-d') }}</td>
                                    <td>
                                        <span class="badge" style="background-color: {{ $sale->platform?->color ?: '#2563EB' }}20; color: {{ $sale->platform?->color ?: '#2563EB' }}; font-weight: 600;">
                                            {{ $sale->platform?->name ?? 'Unknown' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $sale->product?->name ?? 'Deleted product' }}</div>
                                        @if ($sale->variant_label)
                                            <div class="small text-muted">{{ $sale->variant_label }}</div>
                                        @endif
                                        @if ($sale->notes)
                                            <div class="small text-muted text-truncate" style="max-width: 240px;" title="{{ $sale->notes }}">{{ $sale->notes }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold">{{ number_format($sale->quantity) }}</td>
                                    <td class="text-end">{{ $money($sale->unit_price) }}</td>
                                    <td class="text-end fw-semibold">{{ $money($sale->total_amount) }}</td>
                                    <td class="text-muted">{{ $sale->external_order_ref ?: '—' }}</td>
                                    <td class="text-muted small">{{ $sale->createdBy?->name ?? '—' }}</td>
                                    <td class="text-end text-nowrap">
                                        @can('update_external_sale_management')
                                            <a href="{{ route('external-sales.edit', $sale) }}" class="btn btn-sm btn-outline-primary" title="Edit sale">
                                                <i class="bx bx-edit-alt"></i>
                                            </a>
                                        @endcan
                                        @can('delete_external_sale_management')
                                            <form method="POST" action="{{ route('external-sales.destroy', $sale) }}" class="d-inline" onsubmit="return confirm('Delete this external sale and restore {{ $sale->quantity }} unit(s) back to inventory?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete and restore stock">
                                                    <i class="bx bx-trash"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($sales->hasPages())
                    <div class="mt-3">
                        {{ $sales->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
    @push('scripts')
        <script>
            jQuery('#filter_product').select2({
                width: '100%',
                placeholder: 'All products',
                minimumResultsForSearch: 0,
                allowClear: true
            });
        </script>
    @endpush
</x-app-layout>
