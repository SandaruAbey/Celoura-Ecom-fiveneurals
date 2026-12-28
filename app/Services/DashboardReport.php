<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Every figure on the admin dashboard, for one period.
 *
 * A sale is Order::scopeSale(): an order that really went through and was not cancelled.
 * Grouping uses DATE(), and the buckets are filled in PHP, so this runs on MySQL and on the tests' SQLite.
 */
class DashboardReport
{
    public const PERIODS = [
        '7' => '7 days',
        '30' => '30 days',
        '90' => '90 days',
        '6m' => '6 months',
        '12m' => '12 months',
    ];

    public const DISPLAY_PERIODS = [
        '30' => '30 days',
        '6m' => '6 months',
        '12m' => '12 months',
    ];

    public const DEFAULT_PERIOD = '30';

    public readonly string $period;

    private CarbonImmutable $start;

    private CarbonImmutable $end;

    private CarbonImmutable $previousStart;

    private ?array $series = null;

    public function __construct(?string $period = null)
    {
        $this->period = array_key_exists((string) $period, self::PERIODS) ? (string) $period : self::DEFAULT_PERIOD;

        $today = CarbonImmutable::now()->startOfDay();
        $this->end = $today->addDay();

        if ($this->period === '12m') {
            $this->start = $today->startOfMonth()->subMonths(11);
            $this->previousStart = $this->start->subMonths(12);
        } elseif ($this->period === '6m') {
            $this->start = $today->startOfMonth()->subMonths(5);
            $this->previousStart = $this->start->subMonths(6);
        } else {
            $days = (int) $this->period;
            $this->start = $today->subDays($days - 1);
            $this->previousStart = $this->start->subDays($days);
        }
    }

    public function periodLabel(): string
    {
        return self::PERIODS[$this->period];
    }

    /**
     * The four headline numbers, each with the previous period and a small series to draw.
     */
    public function metrics(): array
    {
        $series = $this->series();

        $average = fn (array $sales, array $orders) => array_map(
            fn ($s, $o) => $o > 0 ? $s / $o : 0,
            $sales,
            $orders
        );

        $total = fn (array $values) => array_sum($values);
        $overall = fn (array $sales, array $orders) => array_sum($orders) > 0 ? array_sum($sales) / array_sum($orders) : 0;

        $profitSeries = array_map(
            fn ($s, $c) => $s - $c,
            $series['sales'],
            $series['spend']
        );
        $previousProfitSeries = array_map(
            fn ($s, $c) => $s - $c,
            $series['previousSales'],
            $series['previousSpend']
        );

        return [
            'sales' => $this->metric($total($series['sales']), $total($series['previousSales']), $series['sales']),
            'profit' => $this->metric($total($profitSeries), $total($previousProfitSeries), $profitSeries),
            'spend' => $this->metric($total($series['spend']), $total($series['previousSpend']), $series['spend']),
            'orders' => $this->metric($total($series['orders']), $total($series['previousOrders']), $series['orders']),
            'average' => $this->metric(
                $overall($series['sales'], $series['orders']),
                $overall($series['previousSales'], $series['previousOrders']),
                $average($series['sales'], $series['orders'])
            ),
            'customers' => $this->metric($total($series['customers']), $total($series['previousCustomers']), $series['customers']),
        ];
    }

    /**
     * Sales for the chart, with the previous period lined up beside it and a short projection.
     */
    public function trend(): array
    {
        $series = $this->series();
        $sales = array_map(fn ($v) => round($v, 2), $series['sales']);
        $previous = array_map(fn ($v) => round($v, 2), $series['previousSales']);
        $labels = $this->labels();

        $totalSales = array_sum($sales);
        $totalPrev = array_sum($previous);
        $totalSpend = array_sum($series['spend']);
        $netProfit = $totalSales - $totalSpend;

        // Build projected columns (about 40% of the chart width, 6..12 columns).
        $projCount = $this->period === '7' ? 5 : ($this->period === '12m' ? 4 : 10);
        $recentSlice = array_slice($sales, -min(count($sales), max(4, $projCount)));
        $recentAvg = count($recentSlice) > 0 ? array_sum($recentSlice) / count($recentSlice) : 0.0;
        $earlierSlice = array_slice($sales, 0, max(1, count($sales) - count($recentSlice)));
        $earlierAvg = count($earlierSlice) > 0 ? array_sum($earlierSlice) / count($earlierSlice) : $recentAvg;

        $rawMomentum = $earlierAvg > 0
            ? ($recentAvg - $earlierAvg) / $earlierAvg
            : ($totalPrev > 0 ? ($totalSales - $totalPrev) / $totalPrev : 0.08);
        $growthRate = max(-0.25, min(0.35, $rawMomentum));
        if ($totalSales > 0 && abs($growthRate) < 0.01) {
            $growthRate = 0.06;
        }

        $projected = [];
        $projectedLabels = [];
        $today = CarbonImmutable::now()->startOfDay();
        $basePattern = count($recentSlice) > 0 ? $recentSlice : [0];

        for ($i = 0; $i < $projCount; $i++) {
            $seed = $basePattern[$i % count($basePattern)];
            $blended = ($seed * 0.55) + ($recentAvg * 0.45);
            $factor = 1 + ($growthRate * (($i + 1) / max(1, $projCount)));
            $projected[] = round(max(0, $blended * $factor), 2);

            $projectedLabels[] = match ($this->period) {
                '12m' => $today->startOfMonth()->addMonths($i + 1)->format('M Y'),
                '90' => $today->addDays(($i + 1) * 7)->format('j M'),
                default => $today->addDays($i + 1)->format('j M'),
            };
        }

        $targetRatio = $totalPrev > 0
            ? (int) min(999, round(($totalSales / $totalPrev) * 100))
            : ($totalSales > 0 ? 100 : 0);

        return [
            'labels' => $labels,
            'sales' => $sales,
            'previous' => $previous,
            'projected' => $projected,
            'projectedLabels' => $projectedLabels,
            'projectedGrowth' => round($growthRate * 100, 1),
            'targetRatio' => $targetRatio,
            'totalSales' => round($totalSales, 2),
            'totalSpend' => round($totalSpend, 2),
            'netProfit' => round($netProfit, 2),
            'profitMargin' => $totalSales > 0 ? round(($netProfit / $totalSales) * 100, 1) : 0.0,
        ];
    }

    /**
     * Placed orders in the period by status, using the labels customers see.
     */
    public function statuses(): array
    {
        $counts = $this->inPeriod(Order::placed())
            ->selectRaw('order_status, COUNT(*) as total')
            ->groupBy('order_status')
            ->pluck('total', 'order_status');

        $total = (int) $counts->sum();
        $rows = [];

        foreach (Order::STATUS_VALUES as $key => $values) {
            $count = (int) $counts->only($values)->sum();
            $rows[] = [
                'key' => $key,
                'label' => Order::STATUS_LABELS[$key],
                'count' => $count,
                'share' => $total > 0 ? round($count / $total * 100) : 0,
            ];
        }

        return ['total' => $total, 'rows' => $rows];
    }

    public function topProducts(int $limit = 5): LengthAwarePaginator
    {
        // Amounts are in each order's currency, so each counts in the base at its order's rate.
        return OrderItem::with('product.category')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('order_items.order_id', $this->inPeriod(Order::sale())->select('id'))
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as units, SUM(order_items.total * orders.exchange_rate) as sales')
            ->groupBy('order_items.product_id')
            ->orderByDesc('sales')
            ->orderBy('order_items.product_id')
            ->paginate($limit, ['*'], 'products_page')->withQueryString();
    }

    public function categories(int $limit = 6): array
    {
        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('order_items.order_id', $this->inPeriod(Order::sale())->select('id'))
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->selectRaw('categories.name as name, SUM(order_items.total * orders.exchange_rate) as sales')
            ->groupBy('categories.name')
            ->orderByDesc('sales')
            ->get();

        $total = (float) $rows->sum('sales');
        $largest = (float) $rows->max('sales');

        return $rows->take($limit)->map(fn ($row) => [
            'name' => $row->name ?? 'Other',
            'sales' => (float) $row->sales,
            'share' => $total > 0 ? round($row->sales / $total * 100) : 0,
            'width' => $largest > 0 ? round($row->sales / $largest * 100) : 0,
        ])->all();
    }

    public function recentOrders(int $limit = 6): LengthAwarePaginator
    {
        return Order::placed()->with('customerInfo')->latest()->latest('id')->paginate($limit, ['*'], 'orders_page')->withQueryString();
    }

    /**
     * Work waiting for someone, whatever the chosen period. Only rows with something to do are returned.
     */
    public function attention(): array
    {
        $toShip = Order::placed()->whereIn('order_status', Order::STATUS_VALUES['pending']);
        $oldest = (clone $toShip)->min('created_at');

        $cash = Order::where('payment_option', 'cash_on_delivery')
            ->where('payment_status', '!=', 'paid')
            ->whereIn('order_status', Order::STATUS_VALUES['delivered']);

        $rows = [
            [
                'label' => 'Orders to ship',
                'hint' => $oldest ? 'Oldest placed '.CarbonImmutable::parse($oldest)->diffForHumans() : '',
                'count' => $toShip->count(),
                'url' => route('orders', ['order_status' => 'pending', 'placed' => 1]),
                'icon' => 'bx-package',
                'tone' => 'warn',
                'permission' => 'view_order_management',
            ],
            [
                'label' => 'Cash to collect',
                'hint' => 'Delivered, not yet marked as paid',
                'count' => $cash->count(),
                'url' => route('orders', ['order_status' => 'delivered', 'payment_status' => 'pending', 'placed' => 1]),
                'icon' => 'bx-wallet',
                'tone' => 'info',
                'permission' => 'view_order_management',
            ],
            [
                'label' => 'Out of stock',
                'hint' => 'Customers cannot buy these',
                'count' => Product::outOfStock()->count(),
                'url' => route('products', ['stock_level' => 'out', 'status' => 'active']),
                'icon' => 'bx-error-circle',
                'tone' => 'bad',
                'permission' => 'view_product_management',
            ],
            [
                'label' => 'Low stock',
                'hint' => Product::LOW_STOCK_LIMIT.' or fewer left',
                'count' => Product::lowStock()->count(),
                'url' => route('products', ['stock_level' => 'low', 'status' => 'active']),
                'icon' => 'bx-trending-down',
                'tone' => 'warn',
                'permission' => 'view_product_management',
            ],
        ];

        return array_values(array_filter($rows, fn ($row) => $row['count'] > 0));
    }

    private function metric(float $value, float $previous, array $series): array
    {
        return [
            'value' => $value,
            'previous' => $previous,
            'change' => $previous > 0 ? (int) round(($value - $previous) / $previous * 100) : null,
            'series' => array_map(fn ($v) => round($v, 2), $series),
        ];
    }

    private function inPeriod($query)
    {
        return $query->where('created_at', '>=', $this->start)->where('created_at', '<', $this->end);
    }

    private function series(): array
    {
        if ($this->series !== null) {
            return $this->series;
        }

        [$sales, $orders] = $this->salesSeries($this->start, $this->end);
        [$previousSales, $previousOrders] = $this->salesSeries($this->previousStart, $this->start);

        return $this->series = [
            'sales' => $sales,
            'orders' => $orders,
            'spend' => $this->spendSeries($this->start, $this->end),
            'customers' => $this->customerSeries($this->start, $this->end),
            'previousSales' => $previousSales,
            'previousOrders' => $previousOrders,
            'previousSpend' => $this->spendSeries($this->previousStart, $this->start),
            'previousCustomers' => $this->customerSeries($this->previousStart, $this->start),
        ];
    }

    private function spendSeries(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $spend = array_fill(0, $this->bucketCount(), 0.0);

        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->whereIn('order_items.order_id', Order::sale()
                ->where('created_at', '>=', $from)
                ->where('created_at', '<', $to)
                ->select('id'))
            ->selectRaw('DATE(orders.created_at) as day, SUM(order_items.quantity * COALESCE(order_items.unit_cost, product_variants.purchase_price, products.purchase_price, 0)) as spend')
            ->groupBy('day')
            ->get();

        foreach ($rows as $row) {
            $bucket = $this->bucket(CarbonImmutable::parse($row->day), $from);
            if (array_key_exists($bucket, $spend)) {
                $spend[$bucket] += (float) $row->spend;
            }
        }

        return $spend;
    }

    private function salesSeries(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $sales = $orders = array_fill(0, $this->bucketCount(), 0);

        $rows = Order::sale()
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as orders, SUM(total_amount * exchange_rate) as sales')
            ->groupBy('day')
            ->get();

        foreach ($rows as $row) {
            $bucket = $this->bucket(CarbonImmutable::parse($row->day), $from);
            $sales[$bucket] += (float) $row->sales;
            $orders[$bucket] += (int) $row->orders;
        }

        return [$sales, $orders];
    }

    private function customerSeries(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $customers = array_fill(0, $this->bucketCount(), 0);

        $rows = User::whereHas('roles', fn ($query) => $query->where('name', 'user'))
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->get();

        foreach ($rows as $row) {
            $customers[$this->bucket(CarbonImmutable::parse($row->day), $from)] += (int) $row->total;
        }

        return $customers;
    }

    /**
     * Days up to 30 days, weeks for 90 days, and calendar months for 6 / 12 months.
     */
    private function bucketCount(): int
    {
        return match ($this->period) {
            '12m' => 12,
            '6m' => 6,
            '90' => 13,
            default => (int) $this->period,
        };
    }

    private function bucket(CarbonImmutable $day, CarbonImmutable $from): int
    {
        if (in_array($this->period, ['6m', '12m'], true)) {
            return ($day->year - $from->year) * 12 + $day->month - $from->month;
        }

        $days = (int) $from->diffInDays($day, true);

        return $this->period === '90' ? (int) floor($days / 7) : $days;
    }

    private function labels(): array
    {
        $labels = [];

        for ($i = 0; $i < $this->bucketCount(); $i++) {
            $labels[] = match ($this->period) {
                '6m', '12m' => $this->start->addMonths($i)->format('M Y'),
                '90' => $this->start->addDays($i * 7)->format('j M'),
                default => $this->start->addDays($i)->format('j M'),
            };
        }

        return $labels;
    }
}
