<?php

namespace App\Http\Controllers\Neura;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Currency;
use App\Models\CustomerInfo;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route as RouteFacade;

class BridgeController extends Controller
{
    public const SPEC_VERSION = '1.0';

    public const CAPABILITIES = [
        'category.read',
        'customer.read',
        'inventory.read',
        'order.read',
        'order.search',
        'product.read',
        'product.search',
        'sync.incremental',
    ];

    /**
     * GET /neura/v1/health (unauthenticated)
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'spec_version' => self::SPEC_VERSION,
            'platform' => 'fiveneurals-ecom',
            'capabilities' => self::CAPABILITIES,
        ]);
    }

    /**
     * GET /neura/v1/products
     */
    public function products(Request $request): JsonResponse
    {
        $since = $this->parseTimestamp($request->query('updated_since'));
        if ($since === false) {
            return response()->json(['error' => 'Invalid updated_since timestamp.'], 400);
        }

        $limit = max(1, min(200, (int) $request->query('limit', 50)));
        $afterId = $this->parseCursor($request->query('cursor'));
        $currency = $this->storeCurrencyCode();

        $query = Product::query()
            ->with(['category', 'images', 'variants.options.variation'])
            ->where('id', '>', $afterId);

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($sub) use ($escaped) {
                $sub->where('name', 'like', "%{$escaped}%")
                    ->orWhere('description', 'like', "%{$escaped}%");
            });
        }

        $categoryRaw = trim((string) $request->query('category_ids', ''));
        if ($categoryRaw !== '') {
            $categoryIds = collect(explode(',', $categoryRaw))
                ->map(fn (string $v) => trim($v))
                ->filter(fn (string $v) => ctype_digit($v))
                ->map(fn (string $v) => (int) $v)
                ->values()
                ->all();

            if ($categoryIds === []) {
                return response()->json(['items' => [], 'next_cursor' => null]);
            }

            $query->whereIn('category_id', $categoryIds);
        }

        if ($request->query('in_stock_only') === 'true') {
            $query->where(function ($sub) {
                $sub->where(function ($simple) {
                    $simple->where('has_variants', false)
                        ->where('is_stock_available', true)
                        ->whereRaw('CAST(available_qty AS DECIMAL(10,0)) > 0');
                })->orWhere(function ($withVariants) {
                    $withVariants->where('has_variants', true)
                        ->whereHas('variants', fn ($v) => $v->where('is_active', true)->where('stock', '>', 0));
                });
            });
        }

        if ($since instanceof Carbon) {
            $localSince = $since->copy()->setTimezone(config('app.timezone', 'UTC'));
            $query->where(function ($sub) use ($localSince) {
                $sub->where('updated_at', '>=', $localSince)
                    ->orWhereHas('variants', fn ($v) => $v->where('updated_at', '>=', $localSince));
            });
        }

        $rows = $query->orderBy('id', 'asc')->limit($limit + 1)->get();
        $hasMore = $rows->count() > $limit;
        $window = $hasMore ? $rows->slice(0, $limit)->values() : $rows->values();
        $nextCursor = $hasMore && $window->isNotEmpty() ? (string) $window->last()->id : null;

        return response()->json([
            'items' => $window->map(fn (Product $p) => $this->mapProduct($p, $currency))->all(),
            'next_cursor' => $nextCursor,
        ]);
    }

    /**
     * GET /neura/v1/products/{id}
     */
    public function product(string $id): JsonResponse
    {
        if (! ctype_digit($id)) {
            return response()->json(['error' => "Product not found: {$id}"], 404);
        }

        $product = Product::with(['category', 'images', 'variants.options.variation'])->find((int) $id);
        if (! $product) {
            return response()->json(['error' => "Product not found: {$id}"], 404);
        }

        return response()->json($this->mapProduct($product, $this->storeCurrencyCode()));
    }

    /**
     * GET /neura/v1/categories
     */
    public function categories(): JsonResponse
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (Category $cat) => [
                'external_id' => (string) $cat->id,
                'name' => (string) $cat->name,
                'parent_external_id' => null,
                'description' => $cat->description !== null && $cat->description !== '' ? (string) $cat->description : null,
                'url' => RouteFacade::has('category.filter') && $cat->slug
                    ? route('category.filter', $cat->slug)
                    : url('/category/' . $cat->slug),
            ])
            ->values()
            ->all();

        return response()->json($categories);
    }

    /**
     * GET /neura/v1/inventory?variant_ids=a,b,c
     */
    public function inventory(Request $request): JsonResponse
    {
        $wanted = collect(explode(',', (string) $request->query('variant_ids', '')))
            ->map(fn (string $v) => trim($v))
            ->filter(fn (string $v) => $v !== '')
            ->unique()
            ->values();

        if ($wanted->isEmpty()) {
            return response()->json([]);
        }

        $simpleIds = [];
        $variantIds = [];

        foreach ($wanted as $token) {
            if (str_starts_with($token, 'pv_') && ctype_digit(substr($token, 3))) {
                $variantIds[(int) substr($token, 3)] = $token;
            } elseif (str_starts_with($token, 'p_') && ctype_digit(substr($token, 2))) {
                $simpleIds[(int) substr($token, 2)] = $token;
            } elseif (ctype_digit($token)) {
                $simpleIds[(int) $token] = $token;
            }
        }

        $levels = [];

        if ($simpleIds !== []) {
            $products = Product::with('category')->whereIn('id', array_keys($simpleIds))->get();
            foreach ($products as $product) {
                if ($product->has_variants) {
                    continue;
                }
                $onStore = $this->isProductOnStore($product);
                $qty = $onStore && $product->is_stock_available ? max(0, (int) $product->available_qty) : 0;
                $levels[] = [
                    'variant_external_id' => $simpleIds[$product->id],
                    'quantity' => $qty,
                    'in_stock' => $qty > 0,
                ];
            }
        }

        if ($variantIds !== []) {
            $variants = ProductVariant::with('product.category')->whereIn('id', array_keys($variantIds))->get();
            foreach ($variants as $variant) {
                $product = $variant->product;
                $onStore = $product ? $this->isProductOnStore($product) : false;
                $qty = $onStore && $variant->is_active ? max(0, (int) $variant->stock) : 0;
                $levels[] = [
                    'variant_external_id' => $variantIds[$variant->id],
                    'quantity' => $qty,
                    'in_stock' => $qty > 0,
                ];
            }
        }

        return response()->json($levels);
    }

    /**
     * GET /neura/v1/orders
     */
    public function orders(Request $request): JsonResponse
    {
        $since = $this->parseTimestamp($request->query('updated_since'));
        if ($since === false) {
            return response()->json(['error' => 'Invalid updated_since timestamp.'], 400);
        }

        $limit = max(1, min(200, (int) $request->query('limit', 50)));
        $afterId = $this->parseCursor($request->query('cursor'));

        $query = Order::query()
            ->placed()
            ->with(['customerInfo.user', 'user', 'orderItems.product', 'orderItems.variant', 'logs'])
            ->where('id', '>', $afterId);

        $email = trim((string) $request->query('email', ''));
        if ($email !== '') {
            $query->where(function ($sub) use ($email) {
                $sub->whereHas('user', fn ($u) => $u->where('email', $email))
                    ->orWhereHas('customerInfo.user', fn ($u) => $u->where('email', $email));
            });
        }

        $phone = trim((string) $request->query('phone', ''));
        if ($phone !== '') {
            $query->whereHas('customerInfo', fn ($ci) => $ci->where('phone', $phone));
        }

        $customerId = trim((string) $request->query('customer_id', ''));
        if ($customerId !== '') {
            if (! ctype_digit($customerId)) {
                return response()->json(['items' => [], 'next_cursor' => null]);
            }
            $query->where('user_id', (int) $customerId);
        }

        $orderNumber = ltrim(trim((string) $request->query('order_number', '')), '#');
        if ($orderNumber !== '') {
            if (ctype_digit($orderNumber)) {
                $query->whereKey((int) $orderNumber);
            } else {
                $query->matchingReference($orderNumber);
            }
        }

        if ($since instanceof Carbon) {
            $localSince = $since->copy()->setTimezone(config('app.timezone', 'UTC'));
            $query->where('updated_at', '>=', $localSince);
        }

        $rows = $query->orderBy('id', 'asc')->limit($limit + 1)->get();
        $hasMore = $rows->count() > $limit;
        $window = $hasMore ? $rows->slice(0, $limit)->values() : $rows->values();
        $nextCursor = $hasMore && $window->isNotEmpty() ? (string) $window->last()->id : null;

        return response()->json([
            'items' => $window->map(fn (Order $o) => $this->mapOrder($o))->all(),
            'next_cursor' => $nextCursor,
        ]);
    }

    /**
     * GET /neura/v1/orders/{id}
     */
    public function order(string $id): JsonResponse
    {
        $reference = ltrim(trim($id), '#');
        $order = Order::query()
            ->placed()
            ->with(['customerInfo.user', 'user', 'orderItems.product', 'orderItems.variant', 'logs'])
            ->when(ctype_digit($reference),
                fn ($query) => $query->whereKey((int) $reference),
                fn ($query) => $query->where('order_uuid', $reference))
            ->first();

        if (! $order) {
            return response()->json(['error' => "Order not found: {$id}"], 404);
        }

        return response()->json($this->mapOrder($order));
    }

    /**
     * GET /neura/v1/customers/{id}
     */
    public function customer(string $id): JsonResponse
    {
        if (! ctype_digit($id)) {
            return response()->json(['error' => "Customer not found: {$id}"], 404);
        }

        $user = User::with(['customerInfo', 'roles'])->find((int) $id);
        if (! $user || ! $user->hasRole('user')) {
            return response()->json(['error' => "Customer not found: {$id}"], 404);
        }

        $info = $user->customerInfo;
        $firstName = $info?->first_name;
        $lastName = $info?->last_name;

        if (! $firstName && ! $lastName && $user->name) {
            $parts = preg_split('/\s+/', trim((string) $user->name), 2) ?: [];
            $firstName = $parts[0] ?? null;
            $lastName = $parts[1] ?? null;
        }

        $placedOrders = $user->filteredOrders()->get(['total_amount', 'currency', 'exchange_rate']);
        $baseCurrency = $this->storeCurrencyCode();
        $totalBase = $placedOrders->sum(fn (Order $o) => $o->inBase($o->total_amount));

        return response()->json([
            'external_id' => (string) $user->id,
            'email' => $user->email,
            'phone' => $info?->phone ?: null,
            'first_name' => $firstName ?: null,
            'last_name' => $lastName ?: null,
            'default_address' => $info ? $this->mapAddress($info) : null,
            'order_count' => $placedOrders->count(),
            'total_spent' => $this->money($totalBase, $baseCurrency),
            'created_at' => $this->isoUtc($user->created_at),
        ]);
    }

    /**
     * GET /neura/v1/policies
     */
    public function policies(): JsonResponse
    {
        return response()->json([]);
    }

    // ── Mapping Helpers ──────────────────────────────────────────────────────

    private function mapProduct(Product $product, string $currency): array
    {
        $onStore = $this->isProductOnStore($product);
        $status = $onStore ? 'active' : 'draft';

        $variants = [];
        $prices = [];

        if ($product->has_variants && $product->variants->isNotEmpty()) {
            $sourceVariants = $product->variants->where('is_active', true);
            if ($sourceVariants->isEmpty()) {
                $sourceVariants = $product->variants;
            }

            foreach ($sourceVariants as $variant) {
                $selling = $variant->sellingPrice();
                $prices[] = $selling;
                $options = [];
                foreach ($variant->chosenOptions() as $opt) {
                    $key = trim((string) ($opt['variation_name'] ?? 'Option'));
                    $val = trim((string) ($opt['name'] ?? ''));
                    if ($key !== '' && $val !== '') {
                        $options[$key] = $val;
                    }
                }

                $qty = $onStore && $variant->is_active ? max(0, (int) $variant->stock) : 0;
                $variants[] = [
                    'external_id' => 'pv_' . $variant->id,
                    'sku' => 'PV-' . $product->id . '-' . $variant->id,
                    'title' => $variant->label() ?: $product->name,
                    'price' => $this->money($selling, $currency),
                    'compare_at_price' => $variant->hasSale() ? $this->money($variant->price, $currency) : null,
                    'options' => (object) $options,
                    'in_stock' => $qty > 0,
                    'stock_quantity' => $qty,
                ];
            }
        } else {
            $selling = $product->sellingPrice();
            $prices[] = $selling;
            $hasSale = $product->discount_price !== null
                && (float) $product->discount_price > 0
                && (float) $product->discount_price < (float) $product->price;
            $qty = $onStore && $product->is_stock_available ? max(0, (int) $product->available_qty) : 0;

            $variants[] = [
                'external_id' => 'p_' . $product->id,
                'sku' => 'P-' . $product->id,
                'title' => (string) $product->name,
                'price' => $this->money($selling, $currency),
                'compare_at_price' => $hasSale ? $this->money($product->price, $currency) : null,
                'options' => (object) [],
                'in_stock' => $qty > 0,
                'stock_quantity' => $qty,
            ];
        }

        $imageUrls = [];
        if ($product->image) {
            $imageUrls[] = $this->imageUrl((string) $product->image);
        }
        foreach ($product->images as $img) {
            $path = $img->image_path ?? $img->image ?? null;
            if ($path) {
                $url = $this->imageUrl((string) $path);
                if (! in_array($url, $imageUrls, true)) {
                    $imageUrls[] = $url;
                }
            }
        }

        $latestTs = $product->updated_at;
        foreach ($product->variants as $variant) {
            if ($variant->updated_at && (! $latestTs || $variant->updated_at->gt($latestTs))) {
                $latestTs = $variant->updated_at;
            }
        }

        $minPrice = $prices !== [] ? min($prices) : $product->sellingPrice();
        $maxPrice = $prices !== [] ? max($prices) : $product->sellingPrice();

        $description = $product->description !== null ? trim(strip_tags((string) $product->description)) : null;

        return [
            'external_id' => (string) $product->id,
            'title' => (string) $product->name,
            'description' => $description !== '' ? $description : null,
            'status' => $status,
            'url' => RouteFacade::has('product.show')
                ? route('product.show', $product->id)
                : url('/product/' . $product->id),
            'image_urls' => $imageUrls,
            'category_ids' => $product->category_id ? [(string) $product->category_id] : [],
            'variants' => $variants,
            'price_range_min' => $this->money($minPrice, $currency),
            'price_range_max' => $this->money($maxPrice, $currency),
            'updated_at' => $this->isoUtc($latestTs ?? $product->created_at),
        ];
    }

    private function mapOrder(Order $order): array
    {
        $currency = $this->normalizeCurrency($order->currency ?: $this->storeCurrencyCode());
        $rawOrderStatus = strtolower(trim((string) $order->order_status));

        $status = match ($rawOrderStatus) {
            'pending' => 'pending',
            'processing' => 'processing',
            'shipped' => 'shipped',
            'delivered' => 'delivered',
            'cancelled', 'canceled' => 'cancelled',
            'refunded' => 'refunded',
            default => $order->statusKey(),
        };

        $rawPayment = strtolower(trim((string) $order->payment_status));
        $paymentStatus = match ($rawPayment) {
            'paid' => 'paid',
            'authorized' => 'authorized',
            'partially_refunded' => 'partially_refunded',
            'refunded' => 'refunded',
            'failed' => 'failed',
            default => 'pending',
        };

        $fulfillmentStatus = in_array($status, ['shipped', 'delivered'], true)
            ? 'fulfilled'
            : 'unfulfilled';

        $fulfillments = [];
        if ($fulfillmentStatus === 'fulfilled') {
            $shippedAt = $order->logs
                ->filter(fn ($l) => strtolower((string) $l->status) === 'shipped')
                ->max('created_at');
            $deliveredAt = $order->logs
                ->filter(fn ($l) => strtolower((string) $l->status) === 'delivered')
                ->max('created_at');

            $fulfillments[] = [
                'external_id' => 'ful_' . $order->id,
                'status' => 'fulfilled',
                'carrier' => $order->delivery_option_name ?: null,
                'shipped_at' => $this->isoUtc($shippedAt ?? ($status === 'shipped' ? $order->updated_at : null)),
                'delivered_at' => $status === 'delivered' ? $this->isoUtc($deliveredAt ?? $order->updated_at) : null,
            ];
        }

        $lines = $order->orderItems->map(function (OrderItem $item) use ($currency) {
            $variantId = $item->product_variant_id
                ? 'pv_' . $item->product_variant_id
                : ($item->product_id ? 'p_' . $item->product_id : null);
            $title = $item->product?->name ?? ('Product #' . ($item->product_id ?? $item->id));
            if ($item->variation) {
                $decoded = is_string($item->variation) ? json_decode($item->variation, true) : $item->variation;
                if (is_array($decoded)) {
                    $optLabels = collect($decoded)->pluck('name')->filter()->implode(' · ');
                    if ($optLabels !== '') {
                        $title .= ' (' . $optLabels . ')';
                    }
                }
            }

            $qty = max(1, (int) $item->quantity);
            $unit = $item->price ?? 0;
            $lineTotal = $item->total ?? ((float) $unit * $qty);

            return [
                'external_id' => (string) $item->id,
                'product_external_id' => $item->product_id ? (string) $item->product_id : null,
                'variant_external_id' => $variantId,
                'title' => $title,
                'quantity' => $qty,
                'unit_price' => $this->money($unit, $currency),
                'total' => $this->money($lineTotal, $currency),
            ];
        })->values()->all();

        $cancelledAt = null;
        if ($status === 'cancelled') {
            $cancelledLog = $order->logs
                ->filter(fn ($l) => in_array(strtolower((string) $l->status), ['cancelled', 'canceled'], true))
                ->max('created_at');
            $cancelledAt = $this->isoUtc($cancelledLog ?? $order->updated_at);
        }

        return [
            'external_id' => (string) $order->id,
            'order_number' => $order->orderNumber(),
            'order_uuid' => $order->order_uuid,
            'status' => $status,
            'payment_status' => $paymentStatus,
            'fulfillment_status' => $fulfillmentStatus,
            'customer_external_id' => $order->user_id ? (string) $order->user_id : null,
            'customer_email' => $order->customerEmail(),
            'lines' => $lines,
            'fulfillments' => $fulfillments,
            'subtotal' => $order->sub_total_amount !== null ? $this->money($order->sub_total_amount, $currency) : null,
            'shipping_total' => $order->delivery_fee !== null ? $this->money($order->delivery_fee, $currency) : null,
            'total' => $this->money($order->total_amount ?? 0, $currency),
            'shipping_address' => $order->customerInfo ? $this->mapAddress($order->customerInfo) : null,
            'placed_at' => $this->isoUtc($order->created_at),
            'updated_at' => $this->isoUtc($order->updated_at ?? $order->created_at),
            'cancelled_at' => $cancelledAt,
        ];
    }

    private function mapAddress(CustomerInfo $info): array
    {
        $country = strtoupper(trim((string) $info->country));

        return [
            'line1' => $info->address ?: null,
            'line2' => null,
            'city' => $info->city ?: null,
            'region' => $info->state ?: null,
            'postcode' => $info->zip ?: null,
            'country' => strlen($country) === 2 ? $country : ($info->countryName() ?: null),
        ];
    }

    private function isProductOnStore(Product $product): bool
    {
        if (! $product->is_active) {
            return false;
        }

        return $product->category === null || (bool) $product->category->is_active;
    }

    private function storeCurrencyCode(): string
    {
        $configured = trim((string) config('neura.currency', ''));
        if ($configured !== '') {
            return $this->normalizeCurrency($configured);
        }

        try {
            return $this->normalizeCurrency(Currency::base()->code);
        } catch (\Throwable) {
            return 'LKR';
        }
    }

    private function normalizeCurrency(?string $code): string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $code) ?? '');

        return strlen($clean) === 3 ? $clean : 'LKR';
    }

    private function money(float|int|string|null $amount, string $currency): array
    {
        return [
            'amount' => number_format((float) $amount, 2, '.', ''),
            'currency' => $currency,
        ];
    }

    private function imageUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $clean = ltrim($path, '/');
        if (str_starts_with($clean, 'storage/') || str_starts_with($clean, 'assets/')) {
            return url('/' . $clean);
        }

        return url('/storage/' . $clean);
    }

    private function isoUtc(?CarbonInterface $dt): ?string
    {
        return $dt ? Carbon::instance($dt)->utc()->format('Y-m-d\TH:i:s\Z') : null;
    }

    private function parseCursor(mixed $cursor): int
    {
        $raw = trim((string) ($cursor ?? ''));

        return $raw !== '' && ctype_digit($raw) ? (int) $raw : 0;
    }

    private function parseTimestamp(mixed $raw): Carbon|false|null
    {
        $str = trim((string) ($raw ?? ''));
        if ($str === '') {
            return null;
        }

        try {
            return Carbon::parse($str)->utc();
        } catch (\Throwable) {
            return false;
        }
    }
}
