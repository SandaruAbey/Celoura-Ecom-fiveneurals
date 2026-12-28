@push('title')
    Search Terms
@endpush

@php
    $link = fn (array $change = []) => route('search-terms', array_filter($change + ['period' => $period, 'tab' => $tab, 'search' => $search], fn ($value) => $value !== '' && $value !== null));
    $storeSearch = fn (string $term) => route('search', ['q' => $term]);
    $when = fn ($date) => \Illuminate\Support\Carbon::parse($date);

    // "Higher is better" for searches and terms; for "no results" a rise is bad, and the change is in percentage points.
    $cards = [
        ['label' => 'Searches', 'metric' => $metrics['searches'], 'display' => number_format($metrics['searches']['value']), 'good' => 'up'],
        ['label' => 'Different terms', 'metric' => $metrics['terms'], 'display' => number_format($metrics['terms']['value']), 'good' => 'up'],
        ['label' => 'Searches with no results', 'metric' => $metrics['none'], 'display' => rtrim(rtrim(number_format($metrics['none']['value'], 1), '0'), '.').'%', 'good' => 'down', 'points' => true],
    ];
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Search Terms</h1>
                <p class="adm-page-sub">What customers search for on the store, and what they could not find.</p>
            </div>
            @if ($everSearched)
                <div class="adm-page-actions">
                    <a class="btn btn-secondary" href="{{ route('search-terms.export', array_filter(['period' => $period, 'tab' => $tab, 'search' => $search])) }}">
                        <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                    </a>
                </div>
            @endif
        </header>

        <nav class="adm-segment" aria-label="Period shown">
            @foreach (\App\Services\DashboardReport::PERIODS as $key => $label)
                <a href="{{ $link(['period' => $key]) }}" @class(['is-active' => (string) $key === $period])
                    @if ((string) $key === $period) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <section class="adm-kpis" aria-label="Search figures for the last {{ $periodLabel }}">
            @foreach ($cards as $card)
                @php
                    $metric = $card['metric'];
                    $points = ! empty($card['points']);
                    $change = $points ? ($metric['previous'] > 0 || $metric['value'] > 0 ? round($metric['value'] - $metric['previous'], 1) : null) : $metric['change'];
                    $direction = $change === null || (float) $change === 0.0 ? 'flat' : ($change > 0 ? 'up' : 'down');
                    $tone = $direction === 'flat' ? 'is-flat' : ($direction === $card['good'] ? 'is-up' : 'is-down');
                @endphp
                <div class="adm-kpi">
                    <p class="adm-kpi-label">{{ $card['label'] }}</p>
                    <p class="adm-kpi-value">{{ $card['display'] }}</p>
                    <p class="adm-kpi-delta">
                        @if ($change === null)
                            <span class="adm-delta is-flat">{{ $metric['value'] > 0 ? 'New' : 'No searches' }}</span>
                        @else
                            <span class="adm-delta {{ $tone }}">
                                @if ($direction === 'up')
                                    <i class="bx bx-up-arrow-alt" aria-hidden="true"></i><span class="visually-hidden">Up </span>
                                @elseif ($direction === 'down')
                                    <i class="bx bx-down-arrow-alt" aria-hidden="true"></i><span class="visually-hidden">Down </span>
                                @endif
                                {{ abs($change) }}{{ $points ? ' pts' : '%' }}
                            </span>
                        @endif
                        <span class="adm-kpi-compare">vs previous {{ $periodLabel }}</span>
                    </p>
                </div>
            @endforeach
        </section>

        <nav class="adm-tabs mt-4" aria-label="Search report">
            @foreach (\App\Http\Controllers\SearchTrackingController::TABS as $key => $label)
                <a href="{{ $link(['tab' => $key]) }}" @class(['is-active' => $tab === $key]) @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }} <span class="adm-tab-count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <section class="card adm-panel" aria-label="{{ \App\Http\Controllers\SearchTrackingController::TABS[$tab] }}">
            <form class="adm-toolbar" method="GET" action="{{ route('search-terms') }}" role="search">
                <input type="hidden" name="period" value="{{ $period }}">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="adm-search">
                    <label class="visually-hidden" for="termSearch">Find a search term</label>
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <input class="form-control" type="search" id="termSearch" name="search" value="{{ $search }}" maxlength="100" placeholder="Find a search term">
                </div>
                <button class="btn btn-secondary" type="submit">Find</button>
                @if ($search !== '')
                    <a class="btn btn-link adm-clear" href="{{ $link(['search' => null]) }}">Clear</a>
                @endif
            </form>

            @if ($rows->isNotEmpty())
                <div class="table-responsive">
                    @if ($tab === 'recent')
                        <table class="table adm-table adm-table-fit align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Searched for</th>
                                    <th scope="col" class="text-end">Results</th>
                                    <th scope="col" class="adm-hide-sm">Customer</th>
                                    <th scope="col" class="text-end">When</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <td class="text-break">
                                            <a class="adm-product-name" href="{{ $storeSearch($row->search_term) }}" target="_blank" rel="noopener" title="See these results on the store">{{ $row->search_term }}</a>
                                            <span class="adm-product-meta d-block adm-show-sm">{{ $row->user?->name ?? 'Guest' }}</span>
                                        </td>
                                        <td class="text-end adm-num">
                                            @if ($row->results_count === 0)
                                                <span class="badge bg-warning">None</span>
                                            @else
                                                {{ $row->results_count === null ? '—' : number_format($row->results_count) }}
                                            @endif
                                        </td>
                                        <td class="adm-hide-sm">
                                            @if ($row->user && $row->user->hasRole('user'))
                                                <a href="{{ route('customers.show', $row->user->id) }}">{{ $row->user->name }}</a>
                                            @elseif ($row->user)
                                                {{ $row->user->name }}
                                            @else
                                                <span class="adm-product-meta">Guest</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <time datetime="{{ $row->created_at->toIso8601String() }}" title="{{ $row->created_at->format('j M Y, g:i a') }}">{{ $row->created_at->diffForHumans(short: true) }}</time>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <table class="table adm-table adm-table-fit align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Search term</th>
                                    <th scope="col" class="text-end">Searches</th>
                                    <th scope="col" class="adm-hide-md">Share of searches</th>
                                    @if ($tab === 'none')
                                        <th scope="col" class="text-end">Store finds now</th>
                                    @else
                                        <th scope="col" class="text-end adm-hide-sm">Results</th>
                                    @endif
                                    <th scope="col" class="text-end adm-hide-lg">Last searched</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $most = max(1, (int) $rows->max('searches')); @endphp
                                @foreach ($rows as $row)
                                    @php $share = $totalSearches > 0 ? $row->searches / $totalSearches * 100 : 0; @endphp
                                    <tr>
                                        <td class="text-break">
                                            <a class="adm-product-name" href="{{ $storeSearch($row->label) }}" target="_blank" rel="noopener" title="See these results on the store">{{ $row->label }}</a>
                                        </td>
                                        <td class="text-end adm-num">{{ number_format($row->searches) }}</td>
                                        <td class="adm-hide-md adm-share-cell">
                                            <div class="adm-share">
                                                <div class="adm-bar" aria-hidden="true"><span style="width: {{ max(2, round($row->searches / $most * 100, 1)) }}%"></span></div>
                                                <span class="adm-bar-value">{{ $share < 1 && $share > 0 ? '<1' : round($share) }}%</span>
                                            </div>
                                        </td>
                                        @if ($tab === 'none')
                                            <td class="text-end text-nowrap">
                                                @if ($row->finds_now > 0)
                                                    <span class="badge bg-success">{{ number_format($row->finds_now) }} {{ Str::plural('product', $row->finds_now) }}</span>
                                                @else
                                                    <span class="badge bg-warning">Still none</span>
                                                @endif
                                            </td>
                                        @else
                                            <td class="text-end adm-num adm-hide-sm">
                                                @if ($row->last_results === 0)
                                                    <span class="badge bg-warning">None</span>
                                                @else
                                                    {{ $row->last_results === null ? '—' : number_format($row->last_results) }}
                                                @endif
                                            </td>
                                        @endif
                                        <td class="text-end text-nowrap adm-hide-lg">
                                            <time datetime="{{ $when($row->last_at)->toIso8601String() }}" title="{{ $when($row->last_at)->format('j M Y, g:i a') }}">{{ $when($row->last_at)->diffForHumans(short: true) }}</time>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>

                <p class="adm-panel-note mt-3 mb-0">
                    @if ($tab === 'none')
                        Terms that found nothing. Add the product, or use the customer's words in a product name or description, so the next search finds it.
                    @elseif ($tab === 'top')
                        Results is what the term found the last time it was searched.
                    @endif
                    The same customer repeating a search within {{ \App\Models\SearchTracking::REPEAT_MINUTES }} minutes counts once. Staff searches are not counted, and searches are kept for {{ \App\Models\SearchTracking::KEEP_MONTHS }} months.
                </p>

                @if ($rows->hasPages())
                    <div class="adm-pager">{{ $rows->links() }}</div>
                @endif
            @elseif ($search !== '')
                <div class="adm-empty">
                    <i class="bx bx-search-alt" aria-hidden="true"></i>
                    <p>No search terms match "{{ $search }}" in the last {{ $periodLabel }}.</p>
                    <a class="btn btn-secondary" href="{{ $link(['search' => null]) }}">Clear search</a>
                </div>
            @elseif ($tab === 'none')
                <div class="adm-empty">
                    <i class="bx bx-check-circle" aria-hidden="true"></i>
                    <p>Every search in the last {{ $periodLabel }} found something.</p>
                </div>
            @else
                <div class="adm-empty">
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <p>No searches in the last {{ $periodLabel }}. They appear here when customers use the search box on the store.</p>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
