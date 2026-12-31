<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Currency;
use App\Models\Order;
use App\Models\Product;
use App\Support\CsvExporter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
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

    public function invoices(Request $request): View
    {
        $request->validate(['number' => ['nullable', 'string', 'max:80']]);
        $number = trim((string) $request->query('number', ''));
        $orders = Order::with(['customerInfo', 'user'])->latest('id');
        if ($number !== '') {
            $orders->matchingReference($number);
        }

        return view('finance.invoices', ['orders' => $orders->paginate(25)->withQueryString(), 'number' => $number]);
    }

    public function document(string $reference, string $document): View
    {
        $order = Order::where($document.'_uuid', $reference)->firstOrFail();
        abort_if($document === 'receipt' && ! $order->isPaid(), 404);
        $order->load(['customerInfo', 'user', 'orderItems.product', 'orderItems.variant']);

        return view('orders.receipt', [
            'order' => $order,
            'isReceipt' => $document === 'receipt',
            'backUrl' => route('finance.invoices'),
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

    private function salesLines(?CarbonImmutable $start, ?CarbonImmutable $end): Builder
    {
        $orders = Order::sale()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<', $end))
            ->select('id', 'exchange_rate');

        $store = DB::table('order_items as i')
            ->joinSub($orders, 'o', 'i.order_id', '=', 'o.id')
            ->leftJoin('products as p', 'p.id', '=', 'i.product_id')
            ->leftJoin('product_variants as v', 'v.id', '=', 'i.product_variant_id')
            ->selectRaw('i.product_id, i.quantity, i.total * o.exchange_rate as income,
                COALESCE(i.unit_cost, v.purchase_price, p.purchase_price, 0) * i.quantity as spend,
                0 as is_external');

        // External prices are already in the base currency. Use the sale date, not the entry date.
        $external = DB::table('external_sales as e')
            ->leftJoin('products as p', 'p.id', '=', 'e.product_id')
            ->leftJoin('product_variants as v', 'v.id', '=', 'e.product_variant_id')
            ->when($start, fn ($q) => $q->where('e.sold_at', '>=', $start->toDateString()))
            ->when($end, fn ($q) => $q->where('e.sold_at', '<', $end->toDateString()))
            ->selectRaw('e.product_id, e.quantity, e.total_amount as income,
                COALESCE(e.unit_cost, v.purchase_price, p.purchase_price, 0) * e.quantity as spend,
                1 as is_external');

        return DB::query()->fromSub($store->unionAll($external), 'sales');
    }

    /**
     * @return array<string, mixed>
     */
    private function summaryStats(?CarbonImmutable $start, ?CarbonImmutable $end): array
    {
        $totals = $this->salesLines($start, $end)
            ->selectRaw('SUM(CASE WHEN is_external = 0 THEN income ELSE 0 END) as store_income,
                SUM(CASE WHEN is_external = 1 THEN income ELSE 0 END) as external_income,
                SUM(is_external) as external_count, SUM(spend) as total_spend, SUM(quantity) as units_sold')
            ->first();

        $orders = Order::sale()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<', $end))
            ->selectRaw('COUNT(*) as orders_count, SUM(total_amount * exchange_rate) as gross_income')
            ->first();

        // Keep delivery charges in store income without counting the same items twice.
        $totalSpend = (float) $totals->total_spend;
        $storeIncome = $orders->gross_income > 0 ? $orders->gross_income : $totals->store_income;
        $totalIncome = (float) $storeIncome + (float) $totals->external_income;
        $netProfit = $totalIncome - $totalSpend;
        $margin = $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 1) : 0.0;

        $simpleInventoryValue = (float) Product::query()
            ->where('has_variants', false)
            ->selectRaw('COALESCE(SUM(CAST(available_qty AS DECIMAL(12,2)) * COALESCE(purchase_price, 0)), 0) as val')
            ->value('val');

        $variantInventoryValue = (float) DB::table('product_variants as pv')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->where('p.has_variants', true)
            ->where('pv.is_active', true)
            ->selectRaw('COALESCE(SUM(pv.stock * COALESCE(pv.purchase_price, p.purchase_price, 0)), 0) as val')
            ->value('val');

        $inventoryValue = $simpleInventoryValue + $variantInventoryValue;

        return [
            'total_income' => $totalIncome,
            'total_spend' => $totalSpend,
            'net_profit' => $netProfit,
            'margin' => $margin,
            'units_sold' => (int) ($totals->units_sold ?? 0),
            'orders_count' => (int) $orders->orders_count,
            'external_count' => (int) $totals->external_count,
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
        $salesAgg = $this->salesLines($start, $end)
            ->groupBy('product_id')
            ->selectRaw('product_id, SUM(quantity) as units_sold,
                SUM(CASE WHEN is_external = 1 THEN quantity ELSE 0 END) as external_units,
                SUM(income) as total_income, SUM(spend) as total_spend');

        $variantStockAgg = DB::table('product_variants as pv')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->where('pv.is_active', true)
            ->groupBy('pv.product_id')
            ->selectRaw('
                pv.product_id,
                SUM(pv.stock) as variant_stock_qty,
                SUM(pv.stock * COALESCE(pv.purchase_price, p.purchase_price, 0)) as variant_stock_value
            ');

        $query = Product::query()
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->leftJoinSub($salesAgg, 'sa', fn ($join) => $join->on('products.id', '=', 'sa.product_id'))
            ->leftJoinSub($variantStockAgg, 'vs', fn ($join) => $join->on('products.id', '=', 'vs.product_id'))
            ->selectRaw('
                products.id,
                products.name,
                products.image,
                products.price,
                CASE
                    WHEN products.has_variants = 1 AND COALESCE(vs.variant_stock_qty, 0) > 0
                        THEN ROUND(vs.variant_stock_value / vs.variant_stock_qty, 2)
                    ELSE COALESCE(products.purchase_price, 0)
                END as purchase_price,
                CAST(products.available_qty AS DECIMAL(12,0)) as available_qty,
                categories.name as category_name,
                COALESCE(sa.units_sold, 0) as units_sold,
                COALESCE(sa.external_units, 0) as external_units,
                COALESCE(sa.total_income, 0) as total_income,
                COALESCE(sa.total_spend, 0) as total_spend,
                (COALESCE(sa.total_income, 0) - COALESCE(sa.total_spend, 0)) as net_profit,
                CASE
                    WHEN products.has_variants = 1 THEN COALESCE(vs.variant_stock_value, 0)
                    ELSE (CAST(products.available_qty AS DECIMAL(12,2)) * COALESCE(products.purchase_price, 0))
                END as stock_value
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
