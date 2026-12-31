<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\McpToken;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Strictly read-only Model Context Protocol (MCP) tool registry and executor.
 * Exposes Order, Finance, and Product Stock tools subject to:
 *   Super Admin Allowed Scopes ∩ Client Admin Enabled Scopes ∩ Bearer Token Scopes.
 */
class McpServerService
{
    public const PROTOCOL_VERSION = '2025-03-26';

    public const SERVER_VERSION = '1.0.0';

    /**
     * All read-only tools with their scope and JSON Schema input definitions.
     *
     * @return array<string, array<string, mixed>>
     */
    public function catalog(): array
    {
        $readOnlyAnnotations = [
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ];

        return [
            'list_orders' => [
                'scope' => 'orders',
                'definition' => [
                    'name' => 'list_orders',
                    'description' => 'Read-only list of placed store orders with optional filtering by status, payment status, payment method, search term, and recent days.',
                    'annotations' => $readOnlyAnnotations,
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => [
                            'status' => ['type' => 'string', 'enum' => ['all', 'pending', 'shipped', 'delivered', 'cancelled'], 'description' => 'Filter by order status.'],
                            'payment_status' => ['type' => 'string', 'enum' => ['all', 'paid', 'pending'], 'description' => 'Filter by payment status.'],
                            'payment_method' => ['type' => 'string', 'description' => 'Filter by payment method slug (e.g. cash_on_delivery, direct_payment, stripe, payhere).'],
                            'days' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 365, 'description' => 'Only include orders placed within the last N days.'],
                            'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 20, 'description' => 'Maximum number of orders to return (1–50).'],
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'get_order_details' => [
                'scope' => 'orders',
                'definition' => [
                    'name' => 'get_order_details',
                    'description' => 'Read-only detailed view of a single placed order including line items, totals, payment verification status, and status history.',
                    'annotations' => $readOnlyAnnotations,
                    'inputSchema' => [
                        'type' => 'object',
                        'required' => ['order_id'],
                        'properties' => [
                            'order_id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Numeric ID of the order.'],
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'get_order_summary' => [
                'scope' => 'orders',
                'definition' => [
                    'name' => 'get_order_summary',
                    'description' => 'Read-only summary of order counts by status, pending direct bank transfers awaiting confirmation, and total order value for a period.',
                    'annotations' => $readOnlyAnnotations,
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => [
                            'period' => ['type' => 'string', 'enum' => ['7', '30', '6m', '12m', 'all'], 'default' => '30', 'description' => 'Time window: 7 (days), 30 (days), 6m (6 months), 12m (12 months), or all.'],
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'get_finance_summary' => [
                'scope' => 'finance',
                'definition' => [
                    'name' => 'get_finance_summary',
                    'description' => 'Read-only financial overview in base currency: total income, total spend (COGS), net profit, profit margin %, units sold, and current inventory spend value.',
                    'annotations' => $readOnlyAnnotations,
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => [
                            'period' => ['type' => 'string', 'enum' => ['7', '30', '6m', '12m', 'all'], 'default' => '30', 'description' => 'Time window: 7, 30, 6m, 12m, or all.'],
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'get_product_finance_breakdown' => [
                'scope' => 'finance',
                'definition' => [
                    'name' => 'get_product_finance_breakdown',
                    'description' => 'Read-only product-wise spend, sales income, net profit, profit margin, and inventory valuation.',
                    'annotations' => $readOnlyAnnotations,
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => [
                            'period' => ['type' => 'string', 'enum' => ['7', '30', '6m', '12m', 'all'], 'default' => '30'],
                            'sort' => ['type' => 'string', 'enum' => ['income', 'profit', 'spend', 'units', 'stock_value'], 'default' => 'income'],
                            'search' => ['type' => 'string', 'description' => 'Filter by product name substring.'],
                            'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 20],
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'list_products_stock' => [
                'scope' => 'inventory',
                'definition' => [
                    'name' => 'list_products_stock',
                    'description' => 'Read-only product catalog and live stock levels including variants, selling prices, purchase costs, and active/hidden status.',
                    'annotations' => $readOnlyAnnotations,
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => [
                            'search' => ['type' => 'string', 'description' => 'Filter by product name.'],
                            'category' => ['type' => 'string', 'description' => 'Filter by category name.'],
                            'stock_level' => ['type' => 'string', 'enum' => ['all', 'in', 'low', 'out'], 'default' => 'all'],
                            'status' => ['type' => 'string', 'enum' => ['all', 'active', 'hidden'], 'default' => 'all'],
                            'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 25],
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'get_stock_alerts' => [
                'scope' => 'inventory',
                'definition' => [
                    'name' => 'get_stock_alerts',
                    'description' => 'Read-only inventory alert report listing all active out-of-stock and low-stock products.',
                    'annotations' => $readOnlyAnnotations,
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => [
                            'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 50],
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
        ];
    }

    /**
     * Returns only the MCP tool definitions authorized for this token & system configuration.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAuthorizedTools(McpToken $token): array
    {
        $allowedScopes = systemControl()->effectiveMcpScopes($token);
        $tools = [];

        foreach ($this->catalog() as $entry) {
            if (in_array($entry['scope'], $allowedScopes, true)) {
                $tools[] = $entry['definition'];
            }
        }

        return $tools;
    }

    /**
     * Executes a single read-only tool and returns ['scope' => string, 'data' => array].
     *
     * @param  array<string, mixed>  $arguments
     * @return array{scope: string, data: array<string, mixed>}
     */
    public function executeTool(McpToken $token, string $toolName, array $arguments = []): array
    {
        $catalog = $this->catalog();
        if (! isset($catalog[$toolName])) {
            throw new InvalidArgumentException("Unknown MCP tool: {$toolName}");
        }

        $scope = $catalog[$toolName]['scope'];
        $allowedScopes = systemControl()->effectiveMcpScopes($token);
        if (! in_array($scope, $allowedScopes, true)) {
            throw new RuntimeException("Scope '{$scope}' is not enabled or not permitted for this token.");
        }

        $data = match ($toolName) {
            'list_orders' => $this->toolListOrders($arguments),
            'get_order_details' => $this->toolGetOrderDetails($arguments),
            'get_order_summary' => $this->toolGetOrderSummary($arguments),
            'get_finance_summary' => $this->toolGetFinanceSummary($arguments),
            'get_product_finance_breakdown' => $this->toolGetProductFinanceBreakdown($arguments),
            'list_products_stock' => $this->toolListProductsStock($arguments),
            'get_stock_alerts' => $this->toolGetStockAlerts($arguments),
        };

        return [
            'scope' => $scope,
            'data' => $data,
        ];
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
            '7' => $today->subDays(6),
            default => $today->subDays(29),
        };

        return [$start, $end];
    }

    private function toolListOrders(array $args): array
    {
        $status = (string) ($args['status'] ?? 'all');
        $paymentStatus = (string) ($args['payment_status'] ?? 'all');
        $paymentMethod = trim((string) ($args['payment_method'] ?? ''));
        $days = isset($args['days']) ? max(1, min(365, (int) $args['days'])) : null;
        $limit = max(1, min(50, (int) ($args['limit'] ?? 20)));

        $query = Order::placed()
            ->with(['customerInfo:id,first_name,last_name,city,country'])
            ->withSum('orderItems as items_count', 'quantity')
            ->latest('id');

        if ($status !== 'all' && isset(Order::STATUS_VALUES[$status])) {
            $query->whereIn('order_status', Order::STATUS_VALUES[$status]);
        }

        if (in_array($paymentStatus, ['paid', 'pending'], true)) {
            $query->where('payment_status', $paymentStatus);
        }

        if ($paymentMethod !== '') {
            $query->where('payment_option', $paymentMethod);
        }

        if ($days !== null) {
            $query->where('created_at', '>=', now()->subDays($days));
        }

        $baseCode = Currency::base()->code;
        $orders = $query->limit($limit)->get()->map(fn (Order $o) => [
            'order_id' => $o->id,
            'order_number' => $o->orderNumber(),
            'order_uuid' => $o->order_uuid,
            'placed_at' => $o->created_at?->toIso8601String(),
            'status' => $o->statusKey(),
            'status_label' => $o->statusLabel(),
            'payment_status' => $o->payment_status,
            'payment_method' => $o->payment_option,
            'currency' => $o->currency ?: $baseCode,
            'subtotal' => round((float) $o->sub_total_amount, 2),
            'delivery_fee' => round((float) $o->delivery_fee, 2),
            'total' => round((float) $o->total_amount, 2),
            'total_in_base_currency' => $o->inBase($o->total_amount),
            'items_count' => (int) ($o->items_count ?? 0),
            'customer_name' => $o->customerName(),
            'city' => $o->customerInfo->city ?? null,
            'country' => $o->customerInfo->country ?? null,
        ])->values()->all();

        return [
            'base_currency' => $baseCode,
            'count' => count($orders),
            'orders' => $orders,
        ];
    }

    private function toolGetOrderDetails(array $args): array
    {
        $orderId = (int) ($args['order_id'] ?? 0);
        if ($orderId <= 0) {
            throw new InvalidArgumentException('order_id must be a positive integer.');
        }

        $order = Order::placed()
            ->with(['customerInfo:id,first_name,last_name,city,state,country', 'orderItems.product:id,name', 'logs:id,order_id,status,created_at'])
            ->find($orderId);

        if (! $order) {
            return ['found' => false, 'order_id' => $orderId];
        }

        $baseCode = Currency::base()->code;

        $payload = [
            'found' => true,
            'order_id' => $order->id,
            'order_number' => $order->orderNumber(),
            'order_uuid' => $order->order_uuid,
            'placed_at' => $order->created_at?->toIso8601String(),
            'status' => $order->statusKey(),
            'status_label' => $order->statusLabel(),
            'payment_status' => $order->payment_status,
            'payment_method' => $order->payment_option,
            'payment_completed_at' => $order->payment_completed_at?->toIso8601String(),
            'currency' => $order->currency ?: $baseCode,
            'subtotal' => round((float) $order->sub_total_amount, 2),
            'delivery_option' => $order->delivery_option_name ?: null,
            'delivery_fee' => round((float) $order->delivery_fee, 2),
            'total' => round((float) $order->total_amount, 2),
            'total_in_base_currency' => $order->inBase($order->total_amount),
            'customer' => [
                'name' => $order->customerName(),
                'city' => $order->customerInfo->city ?? null,
                'state' => $order->customerInfo->state ?? null,
                'country' => $order->customerInfo->country ?? null,
            ],
            'items' => $order->orderItems->map(function (OrderItem $item) {
                $options = collect(json_decode($item->variation ?: '[]', true) ?: [])
                    ->pluck('name')
                    ->filter()
                    ->values()
                    ->all();

                return [
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name ?? 'Deleted product',
                    'options' => $options,
                    'quantity' => (int) $item->quantity,
                    'unit_price' => round((float) $item->price, 2),
                    'line_total' => round((float) $item->total, 2),
                ];
            })->values()->all(),
            'history' => $order->logs->map(fn ($l) => [
                'status' => $l->status,
                'at' => $l->created_at?->toIso8601String(),
            ])->values()->all(),
        ];

        if ($order->isDirectPayment()) {
            $payload['direct_payment'] = [
                'bank_name' => $order->direct_payment_bank,
                'transfer_date' => $order->direct_payment_date?->format('Y-m-d'),
                'amount_transferred' => $order->direct_payment_amount !== null ? (float) $order->direct_payment_amount : null,
                'reference_number' => $order->direct_payment_reference,
                'slip_uploaded' => ! empty($order->direct_payment_slip),
                'admin_remarks' => $order->payment_remarks,
            ];
        }

        return $payload;
    }

    private function toolGetOrderSummary(array $args): array
    {
        $period = (string) ($args['period'] ?? '30');
        [$start, $end] = $this->periodRange($period);

        $placed = Order::placed()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<', $end));

        $counts = (clone $placed)
            ->selectRaw('LOWER(order_status) as status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byStatus = [];
        foreach (Order::STATUS_VALUES as $key => $values) {
            $byStatus[$key] = (int) $counts->only($values)->sum();
        }

        $grossSales = (float) Order::sale()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<', $end))
            ->selectRaw('COALESCE(SUM(total_amount * exchange_rate), 0) as total')
            ->value('total');

        $pendingDirect = Order::placed()
            ->where('payment_option', 'direct_payment')
            ->where('payment_status', '!=', 'paid')
            ->whereNotIn('order_status', Order::STATUS_VALUES['cancelled'])
            ->count();

        $codToCollect = Order::where('payment_option', 'cash_on_delivery')
            ->where('payment_status', '!=', 'paid')
            ->whereIn('order_status', Order::STATUS_VALUES['delivered'])
            ->count();

        return [
            'period' => $period,
            'base_currency' => Currency::base()->code,
            'total_placed_orders' => array_sum($byStatus),
            'by_status' => $byStatus,
            'gross_sales' => round($grossSales, 2),
            'pending_direct_payments_to_confirm' => $pendingDirect,
            'delivered_cod_to_collect' => $codToCollect,
        ];
    }

    private function toolGetFinanceSummary(array $args): array
    {
        $period = (string) ($args['period'] ?? '30');
        [$start, $end] = $this->periodRange($period);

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

        $grossIncome = (float) Order::sale()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<', $end))
            ->selectRaw('COALESCE(SUM(total_amount * exchange_rate), 0) as total')
            ->value('total');

        $totalIncome = $grossIncome > 0 ? $grossIncome : (float) ($totals->item_income ?? 0);
        $totalSpend = (float) ($totals->total_spend ?? 0);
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

        $ordersCount = (int) Order::sale()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<', $end))
            ->count();

        return [
            'period' => $period,
            'base_currency' => Currency::base()->code,
            'total_income' => round($totalIncome, 2),
            'total_spend_cogs' => round($totalSpend, 2),
            'net_profit' => round($netProfit, 2),
            'profit_margin_pct' => $margin,
            'orders_count' => $ordersCount,
            'units_sold' => (int) ($totals->units_sold ?? 0),
            'inventory_spend_value' => round($inventoryValue, 2),
        ];
    }

    private function toolGetProductFinanceBreakdown(array $args): array
    {
        $period = (string) ($args['period'] ?? '30');
        $sort = (string) ($args['sort'] ?? 'income');
        $search = trim((string) ($args['search'] ?? ''));
        $limit = max(1, min(50, (int) ($args['limit'] ?? 20)));
        [$start, $end] = $this->periodRange($period);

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
                products.price,
                CASE
                    WHEN products.has_variants = 1 AND COALESCE(vs.variant_stock_qty, 0) > 0
                        THEN ROUND(vs.variant_stock_value / vs.variant_stock_qty, 2)
                    ELSE COALESCE(products.purchase_price, 0)
                END as purchase_price,
                CAST(products.available_qty AS DECIMAL(12,0)) as available_qty,
                categories.name as category_name,
                COALESCE(sa.units_sold, 0) as units_sold,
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

        match ($sort) {
            'profit' => $query->orderByDesc('net_profit'),
            'spend' => $query->orderByDesc('total_spend'),
            'units' => $query->orderByDesc('units_sold'),
            'stock_value' => $query->orderByDesc('stock_value'),
            default => $query->orderByDesc('total_income'),
        };

        $rows = $query->limit($limit)->get()->map(function ($r) {
            $income = round((float) $r->total_income, 2);
            $spend = round((float) $r->total_spend, 2);
            $profit = round($income - $spend, 2);

            return [
                'product_id' => (int) $r->id,
                'name' => $r->name,
                'category' => $r->category_name ?: 'Uncategorized',
                'purchase_cost' => round((float) $r->purchase_price, 2),
                'selling_price' => round((float) $r->price, 2),
                'units_sold' => (int) $r->units_sold,
                'total_spend' => $spend,
                'total_income' => $income,
                'net_profit' => $profit,
                'margin_pct' => $income > 0 ? round(($profit / $income) * 100, 1) : 0.0,
                'current_stock' => (int) $r->available_qty,
                'inventory_spend_value' => round((float) $r->stock_value, 2),
            ];
        })->values()->all();

        return [
            'period' => $period,
            'base_currency' => Currency::base()->code,
            'count' => count($rows),
            'products' => $rows,
        ];
    }

    private function toolListProductsStock(array $args): array
    {
        $search = trim((string) ($args['search'] ?? ''));
        $category = trim((string) ($args['category'] ?? ''));
        $stockLevel = (string) ($args['stock_level'] ?? 'all');
        $status = (string) ($args['status'] ?? 'all');
        $limit = max(1, min(50, (int) ($args['limit'] ?? 25)));

        $query = Product::with(['category:id,name', 'variants.options:id,name'])
            ->orderBy('name');

        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where('name', 'like', $like);
        }

        if ($category !== '') {
            $likeCat = '%' . addcslashes($category, '%_\\') . '%';
            $query->whereHas('category', fn ($q) => $q->where('name', 'like', $likeCat));
        }

        if (in_array($stockLevel, ['in', 'low', 'out'], true)) {
            $query->stockLevel($stockLevel);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'hidden') {
            $query->where('is_active', false);
        }

        $products = $query->limit($limit)->get()->map(function (Product $p) {
            $qty = (int) $p->available_qty;
            $stockStatus = $qty <= 0 ? 'out_of_stock' : ($qty <= Product::LOW_STOCK_LIMIT ? 'low_stock' : 'in_stock');

            return [
                'product_id' => $p->id,
                'name' => $p->name,
                'category' => $p->category->name ?? 'Uncategorized',
                'is_active' => (bool) $p->is_active,
                'selling_price' => round((float) $p->price, 2),
                'sale_price' => $p->discount_price !== null ? round((float) $p->discount_price, 2) : null,
                'purchase_cost' => round((float) ($p->purchase_price ?? 0), 2),
                'available_qty' => $qty,
                'stock_status' => $stockStatus,
                'variants' => $p->variants->map(fn ($v) => [
                    'variant_id' => $v->id,
                    'options' => $v->options->pluck('name')->values()->all(),
                    'price' => round((float) $v->price, 2),
                    'purchase_cost' => round((float) ($v->purchase_price ?? 0), 2),
                    'stock' => (int) $v->stock,
                ])->values()->all(),
            ];
        })->values()->all();

        return [
            'base_currency' => Currency::base()->code,
            'low_stock_threshold' => Product::LOW_STOCK_LIMIT,
            'count' => count($products),
            'products' => $products,
        ];
    }

    private function toolGetStockAlerts(array $args): array
    {
        $limit = max(1, min(100, (int) ($args['limit'] ?? 50)));

        $outOfStock = Product::outOfStock()
            ->with('category:id,name')
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (Product $p) => [
                'product_id' => $p->id,
                'name' => $p->name,
                'category' => $p->category->name ?? 'Uncategorized',
                'available_qty' => (int) $p->available_qty,
                'selling_price' => round((float) $p->price, 2),
            ])->values()->all();

        $lowStock = Product::lowStock()
            ->with('category:id,name')
            ->orderByRaw('CAST(available_qty AS DECIMAL(10,0)) ASC')
            ->limit($limit)
            ->get()
            ->map(fn (Product $p) => [
                'product_id' => $p->id,
                'name' => $p->name,
                'category' => $p->category->name ?? 'Uncategorized',
                'available_qty' => (int) $p->available_qty,
                'selling_price' => round((float) $p->price, 2),
            ])->values()->all();

        return [
            'base_currency' => Currency::base()->code,
            'low_stock_threshold' => Product::LOW_STOCK_LIMIT,
            'out_of_stock_count' => count($outOfStock),
            'low_stock_count' => count($lowStock),
            'out_of_stock' => $outOfStock,
            'low_stock' => $lowStock,
        ];
    }
}
