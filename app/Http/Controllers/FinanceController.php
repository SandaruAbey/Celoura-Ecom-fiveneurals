<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Currency;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\CsvExporter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    public const PERIODS = [
        '30' => '30 days',
        '6m' => '6 months',
        '12m' => '12 months',
        'all' => 'All time',
    ];

    public const SORTS = [
        'income' => 'Highest income',
        'profit' => 'Highest net profit',
        'spend' => 'Highest spend',
        'units' => 'Most units sold',
        'stock_value' => 'Highest stock value',
        'name' => 'Name A to Z',
    ];

    public function index(Request $request): View
    {
        $period = array_key_exists((string) $request->query('period'), self::PERIODS)
            ? (string) $request->query('period')
            : '30';
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;
        $sort = array_key_exists((string) $request->query('sort'), self::SORTS)
            ? (string) $request->query('sort')
            : 'income';

        [$start, $end] = $this->periodRange($period);

        $summary = $this->summaryStats($start, $end);
        $products = $this->productBreakdownQuery($start, $end, $search, $categoryId, $sort)
            ->paginate(25)
            ->withQueryString();

        return view('finance.index', [
            'period' => $period,
            'periodLabel' => self::PERIODS[$period],
            'periods' => self::PERIODS,
            'sorts' => self::SORTS,
            'search' => $search,
            'categoryId' => $categoryId,
            'sort' => $sort,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'summary' => $summary,
            'products' => $products,
            'currency' => Currency::base(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $period = array_key_exists((string) $request->query('period'), self::PERIODS)
            ? (string) $request->query('period')
            : '30';
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;
        $sort = array_key_exists((string) $request->query('sort'), self::SORTS)
            ? (string) $request->query('sort')
            : 'income';

        [$start, $end] = $this->periodRange($period);
        $rows = $this->productBreakdownQuery($start, $end, $search, $categoryId, $sort)->get();
        $code = Currency::base()->code;

        $csvRows = $rows->map(function ($row) {
            $income = (float) $row->total_income;
            $spend = (float) $row->total_spend;
            $profit = $income - $spend;
            $margin = $income > 0 ? round(($profit / $income) * 100, 1) : 0;

            return [
                $row->id,
                $row->name,
                $row->category_name ?: 'Uncategorized',
                number_format((float) $row->purchase_price, 2, '.', ''),
                number_format((float) $row->price, 2, '.', ''),
                (int) $row->units_sold,
                number_format($spend, 2, '.', ''),
                number_format($income, 2, '.', ''),
                number_format($profit, 2, '.', ''),
                $margin . '%',
                (int) $row->available_qty,
                number_format((float) $row->stock_value, 2, '.', ''),
            ];
        });

        return CsvExporter::download(
            'finance-product-report-' . $period . '-' . now()->format('Y-m-d') . '.csv',
            [
                'Product ID',
                'Product Name',
                'Category',
                "Purchase Cost ({$code})",
                "Selling Price ({$code})",
                'Units Sold',
                "Total Spend ({$code})",
                "Total Income ({$code})",
                "Net Profit ({$code})",
                'Profit Margin',
                'Current Stock',
                "Inventory Spend Value ({$code})",
            ],
            $csvRows
        );
    }

    /**
     * @return array{0: ?CarbonImmutable, 1: ?CarbonImmutable}
     */
    private function periodRange(string $period): array
    {
        if ($period === 'all') {
            return [null, null];
        }

        $today = CarbonImmutable::now()->startOfDay();
        $end = $today->addDay();

        $start = match ($period) {
            '12m' => $today->startOfMonth()->subMonths(11),
            '6m' => $today->startOfMonth()->subMonths(5),
            default => $today->subDays(((int) $period) - 1),
        };

        return [$start, $end];
    }

    /**
     * @return array<string, mixed>
     */
    private function summaryStats(?CarbonImmutable $start, ?CarbonImmutable $end): array
    {
        $saleOrderIds = Order::sale()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<', $end))
            ->select('id');

        $totals = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->whereIn('order_items.order_id', $saleOrderIds)
            ->selectRaw('
                COALESCE(SUM(order_items.total * orders.exchange_rate), 0) as item_income,
                COALESCE(SUM(COALESCE(order_items.unit_cost, product_variants.purchase_price, products.purchase_price, 0) * order_items.quantity), 0) as total_spend,
                COALESCE(SUM(order_items.quantity), 0) as units_sold
            ')
            ->first();

        $grossOrderIncome = (float) Order::sale()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<', $end))
            ->selectRaw('COALESCE(SUM(total_amount * exchange_rate), 0) as total')
            ->value('total');

        $totalSpend = (float) ($totals->total_spend ?? 0);
        $totalIncome = $grossOrderIncome > 0 ? $grossOrderIncome : (float) ($totals->item_income ?? 0);
        $netProfit = $totalIncome - $totalSpend;
        $margin = $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 1) : 0.0;

        $inventoryValue = (float) Product::query()
            ->selectRaw('COALESCE(SUM(CAST(available_qty AS DECIMAL(12,2)) * COALESCE(purchase_price, 0)), 0) as val')
            ->value('val');

        $ordersCount = (int) Order::sale()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<', $end))
            ->count();

        return [
            'total_income' => $totalIncome,
            'total_spend' => $totalSpend,
            'net_profit' => $netProfit,
            'margin' => $margin,
            'units_sold' => (int) ($totals->units_sold ?? 0),
            'orders_count' => $ordersCount,
            'inventory_value' => $inventoryValue,
        ];
    }

    private function productBreakdownQuery(
        ?CarbonImmutable $start,
        ?CarbonImmutable $end,
        string $search,
        ?int $categoryId,
        string $sort
    ) {
        $saleOrdersSub = Order::sale()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<', $end))
            ->select('id', 'exchange_rate');

        $salesAgg = DB::table('order_items')
            ->joinSub($saleOrdersSub, 'so', fn ($join) => $join->on('order_items.order_id', '=', 'so.id'))
            ->leftJoin('products as p_cost', 'p_cost.id', '=', 'order_items.product_id')
            ->leftJoin('product_variants as pv_cost', 'pv_cost.id', '=', 'order_items.product_variant_id')
            ->groupBy('order_items.product_id')
            ->selectRaw('
                order_items.product_id,
                SUM(order_items.quantity) as units_sold,
                SUM(order_items.total * so.exchange_rate) as total_income,
                SUM(COALESCE(order_items.unit_cost, pv_cost.purchase_price, p_cost.purchase_price, 0) * order_items.quantity) as total_spend
            ');

        $query = Product::query()
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->leftJoinSub($salesAgg, 'sa', fn ($join) => $join->on('products.id', '=', 'sa.product_id'))
            ->selectRaw('
                products.id,
                products.name,
                products.image,
                products.price,
                COALESCE(products.purchase_price, 0) as purchase_price,
                CAST(products.available_qty AS DECIMAL(12,0)) as available_qty,
                categories.name as category_name,
                COALESCE(sa.units_sold, 0) as units_sold,
                COALESCE(sa.total_income, 0) as total_income,
                COALESCE(sa.total_spend, 0) as total_spend,
                (COALESCE(sa.total_income, 0) - COALESCE(sa.total_spend, 0)) as net_profit,
                (CAST(products.available_qty AS DECIMAL(12,2)) * COALESCE(products.purchase_price, 0)) as stock_value
            ');

        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where('products.name', 'like', $like);
        }

        if ($categoryId) {
            $query->where('products.category_id', $categoryId);
        }

        return match ($sort) {
            'profit' => $query->orderByDesc('net_profit')->orderBy('products.name'),
            'spend' => $query->orderByDesc('total_spend')->orderBy('products.name'),
            'units' => $query->orderByDesc('units_sold')->orderBy('products.name'),
            'stock_value' => $query->orderByDesc('stock_value')->orderBy('products.name'),
            'name' => $query->orderBy('products.name'),
            default => $query->orderByDesc('total_income')->orderBy('products.name'),
        };
    }
}
