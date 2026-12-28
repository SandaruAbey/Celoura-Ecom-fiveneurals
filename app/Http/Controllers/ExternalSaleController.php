<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Currency;
use App\Models\ExternalSale;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SalesPlatform;
use App\Support\CsvExporter;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExternalSaleController extends Controller
{
    public const PERIODS = [
        '30' => '30 days',
        '6m' => '6 months',
        '12m' => '12 months',
        'all' => 'All time',
        'custom' => 'Custom range',
    ];

    public const REPORT_SORTS = [
        'total_units' => 'Most total units sold',
        'own_units' => 'Most sold on this store',
        'external_units' => 'Most sold on other platforms',
        'total_revenue' => 'Highest total revenue',
        'name' => 'Name A to Z',
    ];

    public function index(Request $request): View
    {
        $platformId = $request->filled('platform_id') ? (int) $request->query('platform_id') : null;
        $productId = $request->filled('product_id') ? (int) $request->query('product_id') : null;
        $search = trim((string) $request->query('search', ''));
        $from = $request->query('from');
        $to = $request->query('to');

        $query = $this->filteredSalesQuery($platformId, $productId, $search, $from, $to);

        $summary = (clone $query)
            ->reorder()
            ->selectRaw('COUNT(*) as entries, COALESCE(SUM(quantity), 0) as units, COALESCE(SUM(total_amount), 0) as revenue')
            ->first();

        $sales = $query
            ->with(['platform', 'product', 'variant.options', 'createdBy'])
            ->latest('sold_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('external_sales.index', [
            'sales' => $sales,
            'platforms' => SalesPlatform::orderBy('name')->get(['id', 'name', 'color', 'is_active']),
            'products' => Product::orderBy('name')->get(['id', 'name']),
            'platformId' => $platformId,
            'productId' => $productId,
            'search' => $search,
            'from' => $from,
            'to' => $to,
            'summary' => [
                'entries' => (int) ($summary->entries ?? 0),
                'units' => (int) ($summary->units ?? 0),
                'revenue' => (float) ($summary->revenue ?? 0),
            ],
            'currency' => Currency::base(),
        ]);
    }

    public function create(): View
    {
        return view('external_sales.form', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSale($request);

        $sale = DB::transaction(function () use ($validated) {
            $platform = SalesPlatform::query()->whereKey($validated['sales_platform_id'])->firstOrFail();
            if (! $platform->is_active) {
                throw ValidationException::withMessages([
                    'sales_platform_id' => 'This sales platform is disabled. Choose an active platform.',
                ]);
            }

            [$product, $variant] = $this->resolveProductAndVariant(
                (int) $validated['product_id'],
                isset($validated['product_variant_id']) ? (int) $validated['product_variant_id'] : null
            );

            $qty = (int) $validated['quantity'];
            $this->assertStockAvailable($product, $variant, $qty);

            $unitPrice = array_key_exists('unit_price', $validated) && $validated['unit_price'] !== null && $validated['unit_price'] !== ''
                ? round((float) $validated['unit_price'], 2)
                : ($variant ? $variant->sellingPrice() : $product->sellingPrice());

            Product::reduceStock($product->id, $variant?->id, $qty);

            return ExternalSale::create([
                'sales_platform_id' => $platform->id,
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'variant_label' => $variant?->label(),
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'unit_cost' => $variant?->purchase_price ?? $product->purchase_price ?? 0,
                'total_amount' => round($unitPrice * $qty, 2),
                'sold_at' => $validated['sold_at'],
                'external_order_ref' => $validated['external_order_ref'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'stock_deducted' => true,
                'created_by' => Auth::id(),
            ]);
        });

        $sale->load(['platform', 'product']);
        $this->log(
            $sale,
            'created',
            "Recorded external sale of {$sale->quantity} × {$sale->product->name} on {$sale->platform->name} (stock deducted)."
        );

        return redirect()->route('external-sales.index')
            ->with('success', "Recorded {$sale->quantity} unit(s) sold on {$sale->platform->name} and updated inventory.");
    }

    public function edit(ExternalSale $externalSale): View
    {
        return view('external_sales.form', $this->formData($externalSale));
    }

    public function update(Request $request, ExternalSale $externalSale): RedirectResponse
    {
        $validated = $this->validateSale($request);

        DB::transaction(function () use ($validated, $externalSale) {
            if ($externalSale->stock_deducted) {
                Product::returnStock(
                    $externalSale->product_id,
                    $externalSale->product_variant_id,
                    (int) $externalSale->quantity
                );
            }

            [$product, $variant] = $this->resolveProductAndVariant(
                (int) $validated['product_id'],
                isset($validated['product_variant_id']) ? (int) $validated['product_variant_id'] : null
            );

            $qty = (int) $validated['quantity'];
            $this->assertStockAvailable($product, $variant, $qty);

            $unitPrice = array_key_exists('unit_price', $validated) && $validated['unit_price'] !== null && $validated['unit_price'] !== ''
                ? round((float) $validated['unit_price'], 2)
                : ($variant ? $variant->sellingPrice() : $product->sellingPrice());

            Product::reduceStock($product->id, $variant?->id, $qty);

            $sameItem = $externalSale->product_id == $product->id
                && $externalSale->product_variant_id == $variant?->id;
            $externalSale->update([
                'sales_platform_id' => (int) $validated['sales_platform_id'],
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'variant_label' => $variant?->label(),
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'unit_cost' => ($sameItem ? $externalSale->unit_cost : null)
                    ?? $variant?->purchase_price ?? $product->purchase_price ?? 0,
                'total_amount' => round($unitPrice * $qty, 2),
                'sold_at' => $validated['sold_at'],
                'external_order_ref' => $validated['external_order_ref'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'stock_deducted' => true,
            ]);
        });

        $externalSale->refresh()->load(['platform', 'product']);
        $this->log(
            $externalSale,
            'updated',
            "Updated external sale #{$externalSale->id}: {$externalSale->quantity} × {$externalSale->product->name} on {$externalSale->platform->name} (stock synced)."
        );

        return redirect()->route('external-sales.index')
            ->with('success', 'External sale updated and inventory adjusted.');
    }

    public function destroy(ExternalSale $externalSale): RedirectResponse
    {
        $externalSale->load(['platform', 'product']);
        $summary = "{$externalSale->quantity} × " . ($externalSale->product?->name ?? 'Product') . ' on ' . ($externalSale->platform?->name ?? 'Platform');

        DB::transaction(function () use ($externalSale) {
            if ($externalSale->stock_deducted) {
                Product::returnStock(
                    $externalSale->product_id,
                    $externalSale->product_variant_id,
                    (int) $externalSale->quantity
                );
            }

            $externalSale->delete();
        });

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'deleted',
            'model' => 'ExternalSale',
            'model_id' => $externalSale->id,
            'description' => "Deleted external sale ({$summary}) and restored stock.",
        ]);

        return redirect()->route('external-sales.index')
            ->with('success', 'External sale deleted and stock restored.');
    }

    public function export(Request $request): StreamedResponse
    {
        $platformId = $request->filled('platform_id') ? (int) $request->query('platform_id') : null;
        $productId = $request->filled('product_id') ? (int) $request->query('product_id') : null;
        $search = trim((string) $request->query('search', ''));
        $from = $request->query('from');
        $to = $request->query('to');

        $rows = $this->filteredSalesQuery($platformId, $productId, $search, $from, $to)
            ->with(['platform', 'product', 'createdBy'])
            ->latest('sold_at')
            ->latest('id')
            ->get();

        $code = Currency::base()->code;

        return CsvExporter::download(
            'external-sales-' . now()->format('Y-m-d') . '.csv',
            [
                'ID',
                'Sale Date',
                'Platform',
                'Product',
                'Variant',
                'Quantity',
                "Unit Price ({$code})",
                "Total ({$code})",
                'External Order Ref',
                'Notes',
                'Logged By',
            ],
            $rows->map(fn (ExternalSale $sale) => [
                $sale->id,
                $sale->sold_at?->format('Y-m-d'),
                $sale->platform?->name ?? '-',
                $sale->product?->name ?? '-',
                $sale->variant_label ?: '-',
                $sale->quantity,
                number_format((float) $sale->unit_price, 2, '.', ''),
                number_format((float) $sale->total_amount, 2, '.', ''),
                $sale->external_order_ref ?: '-',
                $sale->notes ?: '-',
                $sale->createdBy?->name ?? '-',
            ])
        );
    }

    public function report(Request $request): View
    {
        $period = array_key_exists((string) $request->query('period'), self::PERIODS)
            ? (string) $request->query('period')
            : '30';
        $from = $request->query('from');
        $to = $request->query('to');
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;
        $sort = array_key_exists((string) $request->query('sort'), self::REPORT_SORTS)
            ? (string) $request->query('sort')
            : 'total_units';

        [$start, $end] = $this->periodRange($period, $from, $to);

        $platforms = SalesPlatform::orderByDesc('is_active')->orderBy('name')->get();
        $channelSummary = $this->channelSummary($start, $end, $platforms);

        $products = $this->productComparisonQuery($start, $end, $search, $categoryId, $sort)
            ->paginate(25)
            ->withQueryString();

        $productIds = $products->getCollection()->pluck('id')->all();
        $perProductPlatforms = $this->perProductPlatformBreakdown($start, $end, $productIds);

        return view('external_sales.report', [
            'period' => $period,
            'periodLabel' => $period === 'custom' && ($from || $to)
                ? trim(($from ?: 'Start') . ' to ' . ($to ?: 'Today'))
                : self::PERIODS[$period],
            'periods' => self::PERIODS,
            'sorts' => self::REPORT_SORTS,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'categoryId' => $categoryId,
            'sort' => $sort,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'platforms' => $platforms,
            'channelSummary' => $channelSummary,
            'products' => $products,
            'perProductPlatforms' => $perProductPlatforms,
            'currency' => Currency::base(),
        ]);
    }

    public function exportReport(Request $request): StreamedResponse
    {
        $period = array_key_exists((string) $request->query('period'), self::PERIODS)
            ? (string) $request->query('period')
            : '30';
        $from = $request->query('from');
        $to = $request->query('to');
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;
        $sort = array_key_exists((string) $request->query('sort'), self::REPORT_SORTS)
            ? (string) $request->query('sort')
            : 'total_units';

        [$start, $end] = $this->periodRange($period, $from, $to);
        $platforms = SalesPlatform::orderBy('name')->get();
        $rows = $this->productComparisonQuery($start, $end, $search, $categoryId, $sort)->get();
        $perProductPlatforms = $this->perProductPlatformBreakdown($start, $end, $rows->pluck('id')->all());
        $code = Currency::base()->code;
        $storeName = brand()->siteName();

        $headers = [
            'Product ID',
            'Product Name',
            'Category',
            'Current Stock',
            "{$storeName} (Units)",
            'Other Platforms (Units)',
        ];
        foreach ($platforms as $platform) {
            $headers[] = "{$platform->name} (Units)";
        }
        $headers[] = 'Total Units Sold';
        $headers[] = "{$storeName} Revenue ({$code})";
        $headers[] = "Other Platforms Revenue ({$code})";
        $headers[] = "Total Revenue ({$code})";

        $csvRows = $rows->map(function ($row) use ($platforms, $perProductPlatforms) {
            $pMap = $perProductPlatforms[$row->id] ?? [];
            $line = [
                $row->id,
                $row->name,
                $row->category_name ?: 'Uncategorized',
                (int) $row->available_qty,
                (int) $row->own_units,
                (int) $row->external_units,
            ];
            foreach ($platforms as $platform) {
                $line[] = (int) ($pMap[$platform->id]['units'] ?? 0);
            }
            $line[] = (int) $row->total_units;
            $line[] = number_format((float) $row->own_revenue, 2, '.', '');
            $line[] = number_format((float) $row->external_revenue, 2, '.', '');
            $line[] = number_format((float) $row->total_revenue, 2, '.', '');

            return $line;
        });

        return CsvExporter::download(
            'platform-sales-report-' . $period . '-' . now()->format('Y-m-d') . '.csv',
            $headers,
            $csvRows
        );
    }

    private function validateSale(Request $request): array
    {
        return $request->validate([
            'sales_platform_id' => ['required', 'integer', 'exists:sales_platforms,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'sold_at' => ['required', 'date'],
            'external_order_ref' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    /**
     * @return array{0: Product, 1: ?ProductVariant}
     */
    private function resolveProductAndVariant(int $productId, ?int $variantId): array
    {
        $product = Product::with('variants.options')->findOrFail($productId);

        if ($product->has_variants) {
            if (! $variantId) {
                throw ValidationException::withMessages([
                    'product_variant_id' => 'Please select a variant for this product.',
                ]);
            }

            $variant = $product->variants->firstWhere('id', $variantId);
            if (! $variant) {
                throw ValidationException::withMessages([
                    'product_variant_id' => 'Selected variant does not belong to this product.',
                ]);
            }

            return [$product, $variant];
        }

        return [$product, null];
    }

    private function assertStockAvailable(Product $product, ?ProductVariant $variant, int $quantity): void
    {
        $available = $variant ? (int) $variant->stock : (int) $product->available_qty;

        if ($quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$available} unit(s) available in stock.",
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?ExternalSale $sale = null): array
    {
        $platforms = SalesPlatform::query()
            ->when(
                $sale,
                fn ($q) => $q->where('is_active', true)->orWhere('id', $sale->sales_platform_id),
                fn ($q) => $q->where('is_active', true)
            )
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->with(['variants.options'])
            ->orderBy('name')
            ->get();

        $productsPayload = $products->map(function (Product $product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'has_variants' => (bool) $product->has_variants,
                'stock' => (int) $product->available_qty,
                'price' => $product->sellingPrice(),
                'variants' => $product->variants->map(fn (ProductVariant $v) => [
                    'id' => $v->id,
                    'label' => $v->label() ?: "Variant #{$v->id}",
                    'stock' => (int) $v->stock,
                    'price' => $v->sellingPrice(),
                    'is_active' => (bool) $v->is_active,
                ])->values()->all(),
            ];
        })->values()->all();

        return [
            'sale' => $sale,
            'platforms' => $platforms,
            'products' => $products,
            'productsPayload' => $productsPayload,
            'currency' => Currency::base(),
        ];
    }

    private function filteredSalesQuery(?int $platformId, ?int $productId, string $search, ?string $from, ?string $to)
    {
        return ExternalSale::query()
            ->when($platformId, fn ($q) => $q->where('sales_platform_id', $platformId))
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($from, fn ($q) => $q->whereDate('sold_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sold_at', '<=', $to))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('external_order_ref', 'like', $like)
                        ->orWhere('variant_label', 'like', $like)
                        ->orWhere('notes', 'like', $like)
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $like))
                        ->orWhereHas('platform', fn ($pl) => $pl->where('name', 'like', $like));
                });
            });
    }

    /**
     * @return array{0: ?CarbonImmutable, 1: ?CarbonImmutable}
     */
    private function periodRange(string $period, ?string $from = null, ?string $to = null): array
    {
        if ($period === 'all') {
            return [null, null];
        }

        if ($period === 'custom') {
            $start = $from ? CarbonImmutable::parse($from)->startOfDay() : null;
            $end = $to ? CarbonImmutable::parse($to)->startOfDay()->addDay() : null;

            return [$start, $end];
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
     * @param  \Illuminate\Support\Collection<int, SalesPlatform>  $platforms
     * @return array<string, mixed>
     */
    private function channelSummary(?CarbonImmutable $start, ?CarbonImmutable $end, $platforms): array
    {
        $saleOrdersSub = Order::sale()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<', $end))
            ->select('id', 'exchange_rate');

        $ownTotals = OrderItem::query()
            ->joinSub($saleOrdersSub, 'so', fn ($join) => $join->on('order_items.order_id', '=', 'so.id'))
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0) as units, COALESCE(SUM(order_items.total * so.exchange_rate), 0) as revenue')
            ->first();

        $ownOrdersCount = (int) Order::sale()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<', $end))
            ->count();

        $ownUnits = (int) ($ownTotals->units ?? 0);
        $ownRevenue = (float) ($ownTotals->revenue ?? 0);

        $extByPlatform = ExternalSale::query()
            ->when($start, fn ($q) => $q->whereDate('sold_at', '>=', $start->toDateString()))
            ->when($end, fn ($q) => $q->whereDate('sold_at', '<', $end->toDateString()))
            ->groupBy('sales_platform_id')
            ->selectRaw('sales_platform_id, COUNT(*) as entries, COALESCE(SUM(quantity), 0) as units, COALESCE(SUM(total_amount), 0) as revenue')
            ->get()
            ->keyBy('sales_platform_id');

        $extUnits = (int) $extByPlatform->sum('units');
        $extRevenue = (float) $extByPlatform->sum('revenue');
        $extEntries = (int) $extByPlatform->sum('entries');

        $totalUnits = $ownUnits + $extUnits;
        $totalRevenue = $ownRevenue + $extRevenue;

        $channels = [];
        $channels[] = [
            'key' => 'own',
            'name' => brand()->siteName() . ' (This Platform)',
            'color' => brand()->accentColor(),
            'is_own' => true,
            'is_active' => true,
            'orders' => $ownOrdersCount,
            'units' => $ownUnits,
            'revenue' => $ownRevenue,
            'unit_share' => $totalUnits > 0 ? round(($ownUnits / $totalUnits) * 100, 1) : 0.0,
            'revenue_share' => $totalRevenue > 0 ? round(($ownRevenue / $totalRevenue) * 100, 1) : 0.0,
        ];

        $topExternal = null;
        foreach ($platforms as $platform) {
            $stat = $extByPlatform->get($platform->id);
            $u = (int) ($stat->units ?? 0);
            $r = (float) ($stat->revenue ?? 0);
            $e = (int) ($stat->entries ?? 0);

            $row = [
                'key' => 'platform-' . $platform->id,
                'id' => $platform->id,
                'name' => $platform->name,
                'color' => $platform->color ?: '#2563EB',
                'is_own' => false,
                'is_active' => (bool) $platform->is_active,
                'orders' => $e,
                'units' => $u,
                'revenue' => $r,
                'unit_share' => $totalUnits > 0 ? round(($u / $totalUnits) * 100, 1) : 0.0,
                'revenue_share' => $totalRevenue > 0 ? round(($r / $totalRevenue) * 100, 1) : 0.0,
            ];
            $channels[] = $row;

            if ($u > 0 && ($topExternal === null || $u > $topExternal['units'])) {
                $topExternal = $row;
            }
        }

        return [
            'own_units' => $ownUnits,
            'own_revenue' => $ownRevenue,
            'own_orders' => $ownOrdersCount,
            'own_share' => $totalUnits > 0 ? round(($ownUnits / $totalUnits) * 100, 1) : 0.0,
            'external_units' => $extUnits,
            'external_revenue' => $extRevenue,
            'external_entries' => $extEntries,
            'external_share' => $totalUnits > 0 ? round(($extUnits / $totalUnits) * 100, 1) : 0.0,
            'total_units' => $totalUnits,
            'total_revenue' => $totalRevenue,
            'active_platforms' => $platforms->where('is_active', true)->count(),
            'top_external' => $topExternal,
            'channels' => $channels,
        ];
    }

    private function productComparisonQuery(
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

        $ownAgg = DB::table('order_items')
            ->joinSub($saleOrdersSub, 'so', fn ($join) => $join->on('order_items.order_id', '=', 'so.id'))
            ->groupBy('order_items.product_id')
            ->selectRaw('
                order_items.product_id,
                SUM(order_items.quantity) as own_units,
                SUM(order_items.total * so.exchange_rate) as own_revenue
            ');

        $extAgg = DB::table('external_sales')
            ->when($start, fn ($q) => $q->whereDate('sold_at', '>=', $start->toDateString()))
            ->when($end, fn ($q) => $q->whereDate('sold_at', '<', $end->toDateString()))
            ->groupBy('product_id')
            ->selectRaw('
                product_id,
                SUM(quantity) as external_units,
                SUM(total_amount) as external_revenue
            ');

        $query = Product::query()
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->leftJoinSub($ownAgg, 'oa', fn ($join) => $join->on('products.id', '=', 'oa.product_id'))
            ->leftJoinSub($extAgg, 'ea', fn ($join) => $join->on('products.id', '=', 'ea.product_id'))
            ->selectRaw('
                products.id,
                products.name,
                products.image,
                CAST(products.available_qty AS DECIMAL(12,0)) as available_qty,
                categories.name as category_name,
                COALESCE(oa.own_units, 0) as own_units,
                COALESCE(oa.own_revenue, 0) as own_revenue,
                COALESCE(ea.external_units, 0) as external_units,
                COALESCE(ea.external_revenue, 0) as external_revenue,
                (COALESCE(oa.own_units, 0) + COALESCE(ea.external_units, 0)) as total_units,
                (COALESCE(oa.own_revenue, 0) + COALESCE(ea.external_revenue, 0)) as total_revenue
            ');

        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where('products.name', 'like', $like);
        }

        if ($categoryId) {
            $query->where('products.category_id', $categoryId);
        }

        return match ($sort) {
            'own_units' => $query->orderByDesc('own_units')->orderBy('products.name'),
            'external_units' => $query->orderByDesc('external_units')->orderBy('products.name'),
            'total_revenue' => $query->orderByDesc('total_revenue')->orderBy('products.name'),
            'name' => $query->orderBy('products.name'),
            default => $query->orderByDesc('total_units')->orderBy('products.name'),
        };
    }

    /**
     * @param  array<int, int>  $productIds
     * @return array<int, array<int, array{name: string, color: string, units: int, revenue: float}>>
     */
    private function perProductPlatformBreakdown(?CarbonImmutable $start, ?CarbonImmutable $end, array $productIds): array
    {
        if (empty($productIds)) {
            return [];
        }

        $rows = DB::table('external_sales')
            ->join('sales_platforms', 'sales_platforms.id', '=', 'external_sales.sales_platform_id')
            ->whereIn('external_sales.product_id', $productIds)
            ->when($start, fn ($q) => $q->whereDate('external_sales.sold_at', '>=', $start->toDateString()))
            ->when($end, fn ($q) => $q->whereDate('external_sales.sold_at', '<', $end->toDateString()))
            ->groupBy('external_sales.product_id', 'sales_platforms.id', 'sales_platforms.name', 'sales_platforms.color')
            ->selectRaw('
                external_sales.product_id,
                sales_platforms.id as platform_id,
                sales_platforms.name as platform_name,
                sales_platforms.color as platform_color,
                SUM(external_sales.quantity) as units,
                SUM(external_sales.total_amount) as revenue
            ')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->product_id][(int) $row->platform_id] = [
                'name' => $row->platform_name,
                'color' => $row->platform_color ?: '#2563EB',
                'units' => (int) $row->units,
                'revenue' => (float) $row->revenue,
            ];
        }

        return $map;
    }

    private function log(ExternalSale $sale, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model' => 'ExternalSale',
            'model_id' => $sale->id,
            'description' => $description,
        ]);
    }
}
