{{-- One headline number with dot-matrix mini chart matching Design.html: $label, $display, $metric (from DashboardReport), $periodLabel --}}
@php
    $series = array_values($metric['series'] ?? []);
    $colCount = 12;
    $maxRows = 7;

    // Resample series into $colCount buckets for a consistent dot-matrix sparkbar
    $buckets = array_fill(0, $colCount, 0.0);
    $srcCount = count($series);
    if ($srcCount > 0) {
        for ($c = 0; $c < $colCount; $c++) {
            $start = (int) floor(($c * $srcCount) / $colCount);
            $end = (int) max($start + 1, floor((($c + 1) * $srcCount) / $colCount));
            $slice = array_slice($series, $start, $end - $start);
            $buckets[$c] = count($slice) > 0 ? max(0.0, (float) array_sum($slice) / count($slice)) : 0.0;
        }
    }

    $top = max($buckets ?: [0]);
    $hasData = $top > 0;

    $dotCols = [];
    foreach ($buckets as $val) {
        if (! $hasData) {
            $dotCols[] = 1;
        } else {
            $rows = (int) round(($val / $top) * $maxRows);
            if ($val > 0 && $rows < 1) {
                $rows = 1;
            }
            $dotCols[] = max(1, min($maxRows, $rows));
        }
    }

    $change = $metric['change'] ?? null;
    $direction = $change === null || $change === 0 ? 'flat' : ($change > 0 ? 'up' : 'down');
    $accent = brand()->accentColor();

    $configs = [
        'Sales' => [
            'icon' => 'bx-dollar-circle',
            'bg' => '#F3EDFF',
            'color' => '#7C3AED',
            'dot' => '#8B5CF6',
            'url' => route('orders'),
        ],
        'Net profit' => [
            'icon' => 'bx-wallet',
            'bg' => '#E8F7EE',
            'color' => '#15803D',
            'dot' => '#16A34A',
            'url' => (auth()->user()?->can('view_finance_management') && systemControl()->featureEnabled('finance')) ? route('finance.index') : route('orders'),
        ],
        'Orders' => [
            'icon' => 'bx-shopping-bag',
            'bg' => brand()->rgba($accent, 0.12),
            'color' => $accent,
            'dot' => $accent,
            'url' => route('orders'),
        ],
        'Average order value' => [
            'icon' => 'bx-trending-up',
            'bg' => '#E8F7EE',
            'color' => '#15803D',
            'dot' => '#16A34A',
            'url' => route('orders'),
        ],
        'New customers' => [
            'icon' => 'bx-user',
            'bg' => '#E8F0FE',
            'color' => '#2563EB',
            'dot' => '#3B82F6',
            'url' => route('customers'),
        ],
    ];

    $cfg = $configs[$label] ?? [
        'icon' => 'bx-bar-chart-alt-2',
        'bg' => brand()->rgba($accent, 0.12),
        'color' => $accent,
        'dot' => $accent,
        'url' => '#',
    ];
    $linkUrl = $url ?? $cfg['url'];
@endphp

<article class="ad-kpi ad-kpi-card">
    <div class="ad-kpi-top">
        <div class="ad-kpi-title-wrap">
            <span class="ad-kpi-icon-box" style="background-color: {{ $cfg['bg'] }}; color: {{ $cfg['color'] }};">
                <i class="bx {{ $cfg['icon'] }}"></i>
            </span>
            <h2 class="ad-kpi-label ad-kpi-title">{{ $label }}</h2>
        </div>
        <a href="{{ $linkUrl }}" class="ad-kpi-arrow-link" aria-label="Open {{ $label }}">
            <i class="bx bx-up-arrow-alt" style="transform: rotate(45deg);"></i>
        </a>
    </div>

    <div class="ad-kpi-bottom">
        <div class="ad-kpi-stat">
            <span class="ad-kpi-value ad-kpi-num">{{ $display }}</span>
            <div class="ad-kpi-delta ad-kpi-delta-wrap">
                @if ($change === null)
                    <span class="ad-delta is-flat">{{ ($metric['value'] ?? 0) > 0 ? 'New' : 'No activity' }}</span>
                @else
                    <span class="ad-delta is-{{ $direction }}">
                        @if ($direction === 'up')
                            <span class="ad-delta-symbol">▲</span> +{{ abs($change) }}%
                        @elseif ($direction === 'down')
                            <span class="ad-delta-symbol">▼</span> −{{ abs($change) }}%
                        @else
                            0%
                        @endif
                    </span>
                @endif
                <span class="ad-kpi-compare">vs previous {{ $periodLabel }}</span>
            </div>
        </div>

        <div class="ad-kpi-dotbar {{ $hasData ? '' : 'is-empty' }}" style="--kpi-dot-color: {{ $cfg['dot'] }};" aria-hidden="true">
            @foreach ($dotCols as $filled)
                <span class="ad-kpi-dotcol">
                    @for ($r = 0; $r < $filled; $r++)
                        <span class="ad-kpi-dot"></span>
                    @endfor
                </span>
            @endforeach
        </div>
    </div>
</article>
