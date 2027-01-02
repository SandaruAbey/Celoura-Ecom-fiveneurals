<?php

namespace App\Http\Controllers;

use App\Notifications\SystemNotification;
use Illuminate\Validation\Rules\Password;
use App\Mail\CustomerOrderConfirmation;
use App\Mail\VendorOrderNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Services\PayHereService;
use App\Models\VariationOption;
use App\Models\SearchTracking;
use App\Models\DeliveryOption;
use App\Models\Configuration;
use App\Models\PaymentOption;
use Illuminate\Http\Request;
use App\Models\CustomerInfo;
use App\Models\ProductList;
use App\Models\ActivityLog;
use App\Models\OrderItem;
use App\Models\Subscribe;
use App\Models\Variation;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Review;
use App\Models\Banner;
use App\Models\Order;
use App\Models\Cart;
use App\Models\User;
use App\Support\GuestCart;
use Illuminate\Validation\Rule;
use Auth;

use Stripe\Stripe;
use Stripe\Checkout\Session;

class WelcomeController extends Controller
{
    private const SHOP_SORTS = [
        'featured' => 'Featured',
        'price_asc' => 'Price: Low to High',
        'price_desc' => 'Price: High to Low',
        'newest' => 'Release Date',
        'rating' => 'Avg. Rating',
    ];

    private const SHOP_PAGE_SIZES = [30, 50, 100, 150];

    /** SQL for the price a customer pays: the discount price when it is a real discount. */
    private const SELLING_PRICE = 'CASE WHEN discount_price > 0 AND discount_price < price THEN discount_price ELSE price END';

    public function index()
    {
        $banners = Banner::all();
        $side = $this->shopSideColumn();
        $categories = $side['categories'];
        $products = $this->storefrontProducts()->orderByDesc('id')->take(30)->get();
        $featuredProducts = $this->storefrontProducts()
            ->whereNotNull('discount_price')
            ->whereColumn('discount_price', '<', 'price')
            ->orderByDesc('id')
            ->take(12)
            ->get();
        $popularProducts = $this->storefrontProducts()->orderByDesc('sold_count')->orderByDesc('id')->take(12)->get();
        $trendingProducts = $this->storefrontProducts()
            ->withSum(['orderItems as recent_sold_count' => function ($query) {
                $this->onlyCompletedSales($query)->where('order_items.created_at', '>=', now()->subDays(30));
            }], 'quantity')
            ->orderByDesc('recent_sold_count')
            ->orderByDesc('id')
            ->take(3)
            ->get();
        $topRatedProducts = $this->storefrontProducts()->orderByDesc('reviews_avg_rating')->orderByDesc('id')->take(3)->get();
        $deals = $this->storefrontProducts()->activeDeal()->orderBy('deal_ends_at')->take(4)->get();
        $config = Configuration::first();
        $cartItemCount = Cart::current()
            ->where('status', 'pending')
            ->with('product')
            ->count();

        // Collections the owner switched on, in their order. Empty ones are skipped, as the page would show only a title.
        $productLists = ProductList::forHome()
            ->whereHas('products', fn ($query) => $query->onStore())
            ->with(['products' => fn ($query) => $query->onStore()->with(['category', 'images'])->withAvg('reviews', 'rating')->limit(ProductList::HOME_PRODUCTS)])
            ->take(ProductList::HOME_LIMIT)
            ->get();

        return view('welcome', array_merge($side, compact([
            'categories',
            'products',
            'featuredProducts',
            'popularProducts',
            'trendingProducts',
            'topRatedProducts',
            'deals',
            'config',
            'cartItemCount',
            'banners',
            'productLists',
        ])));
    }

    public function about()
    {
        return view('about', ['config' => Configuration::first()]);
    }

    public function contact()
    {
        return view('contact', ['config' => Configuration::first()]);
    }

    /**
     * Active products with everything the storefront product cards display.
     */
    private function storefrontProducts()
    {
        return Product::with(['category.variations', 'images'])
            ->withAvg('reviews', 'rating')
            ->withSum(['orderItems as sold_count' => function ($query) {
                $this->onlyCompletedSales($query);
            }], 'quantity')
            ->onStore();
    }

    private function onlyCompletedSales($query)
    {
        return $query->whereHas('order', function ($order) {
            $order->whereNotIn('order_status', ['canceled', 'cancelled']);
        });
    }

    public function onPending(Request $request)
    {
        return view('user.on-pending');
    }

    public function singleProduct($id)
    {
        $product = Product::with(['category', 'variants.options.variation', 'images', 'reviews', 'relatedProducts'])->findOrFail($id);

        // Hidden products are closed to customers. Staff can still open them to check how they look.
        $isStaff = Auth::check() && ! Auth::user()->hasRole('user');
        abort_unless($product->isOnStore() || $isStaff, 404);

        $config = Configuration::first();
        $setting = Setting::latest()->first();

        $cartItemCount = Cart::current()
            ->where('status', 'pending')
            ->with('product')
            ->count();

        $reviews = $product->reviews()->with(['user', 'replies.user'])->paginate(5)->withQueryString()->fragment('reviews');

        // The same rule the review form enforces when it is submitted.
        $hasPurchased = Auth::check() && Order::where('user_id', Auth::id())
            ->whereHas('orderItems', function ($query) use ($product) {
                $query->where('product_id', $product->id);
            })
            ->exists();

        return view('single-product', array_merge(
            compact(['product', 'config', 'cartItemCount', 'setting', 'reviews', 'hasPurchased']),
            ['relatedItems' => $this->relatedItems($product)],
            $this->shopSideColumn(),
        ));
    }

    /**
     * Products chosen in the admin panel, or others from the same category when none were chosen.
     */
    private function relatedItems(Product $product)
    {
        $chosenIds = $product->relatedProducts->pluck('related_product_id');
        $query = $this->storefrontProducts()->where('id', '!=', $product->id);

        if ($chosenIds->isNotEmpty()) {
            $query->whereIn('id', $chosenIds);
        } else {
            $query->where('category_id', $product->category_id)->orderByDesc('id');
        }

        return $query->take(4)->get();
    }

    /**
     * What the side column needs on the shop and product pages.
     */
    private function shopSideColumn(): array
    {
        return [
            'categories' => Category::where('is_active', true)
                ->withCount(['products' => function ($query) {
                    $query->where('is_active', true);
                }])
                ->get(),
            'minPrice' => 0,
            // In the customer's currency, like the prices on the page. The filter converts back below.
            'maxPrice' => (int) ceil(money()->price(Product::onStore()->max('price') ?: 1000)),
            'stockCounts' => [
                'instock' => Product::onStore()->where('is_stock_available', true)->count(),
                'outofstock' => Product::onStore()->where('is_stock_available', false)->count(),
            ],
            'newProducts' => $this->storefrontProducts()->orderByDesc('id')->take(3)->get(),
        ];
    }

    public function categoryFilter(Request $request, $slug)
    {
        $category = Category::where('slug', $slug)->where('is_active', true)->first();

        if (!$category) {
            abort(404, 'Category not found');
        }

        return $this->shopPage($request, $category);
    }

    public function search(Request $request)
    {
        return $this->shopPage($request);
    }

    /**
     * The product listing behind both the search page and the category pages.
     */
    private function shopPage(Request $request, ?Category $category = null)
    {
        $side = $this->shopSideColumn();
        $categories = $side['categories'];

        $selectedCategories = $category
            ? [$category->name]
            : array_values(array_filter((array) $request->input('categories', []), function ($name) {
                return is_string($name) && $name !== '';
            }));

        $query = $this->storefrontProducts();

        if ($request->boolean('deals')) {
            $query->activeDeal();
        }

        if ($selectedCategories) {
            $query->whereHas('category', function ($q) use ($selectedCategories) {
                $q->whereIn('name', $selectedCategories);
            });
        }

        if ($request->input('stock_filter') === 'instock') {
            $query->where('is_stock_available', true);
        } elseif ($request->input('stock_filter') === 'outofstock') {
            $query->where('is_stock_available', false);
        }

        // Filters on the price the customer actually pays, which is what the cards show.
        if (is_numeric($request->input('min_price'))) {
            $query->whereRaw(self::SELLING_PRICE . ' >= CAST(? AS DECIMAL(10,2))', [money()->toBase($request->input('min_price'))]);
        }

        if (is_numeric($request->input('max_price'))) {
            $query->whereRaw(self::SELLING_PRICE . ' <= CAST(? AS DECIMAL(10,2))', [money()->toBase($request->input('max_price'))]);
        }

        // The header box sends q and the phone menu sends qmobile. Spaces are tidied so " cinnamon " still finds it.
        $searchTerm = collect([$request->query('q'), $request->query('qmobile')])
            ->map(fn ($value) => is_string($value) ? mb_substr(\Illuminate\Support\Str::squish($value), 0, SearchTracking::MAX_LENGTH) : '')
            ->first(fn ($value) => $value !== '', '');

        if ($searchTerm !== '') {
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('description', 'LIKE', "%{$searchTerm}%");
            });
        }

        $sort = $request->input('sort');
        $sort = is_string($sort) && isset(self::SHOP_SORTS[$sort]) ? $sort : 'featured';

        $show = $request->input('show');
        $show = $show === 'all' || in_array($show, array_map('strval', self::SHOP_PAGE_SIZES), true)
            ? $show
            : (string) self::SHOP_PAGE_SIZES[0];
        $perPage = $show === 'all' ? max(1, (clone $query)->count()) : (int) $show;

        switch ($sort) {
            case 'price_asc':
                $query->orderByRaw(self::SELLING_PRICE . ' asc');
                break;
            case 'price_desc':
                $query->orderByRaw(self::SELLING_PRICE . ' desc');
                break;
            case 'rating':
                $query->orderByDesc('reviews_avg_rating');
                break;
            case 'featured':
                // Same meaning as the home page's Featured tab: discounted products lead.
                $query->orderByRaw('CASE WHEN ' . self::SELLING_PRICE . ' < price THEN 0 ELSE 1 END');
                break;
        }

        $products = $query->orderByDesc('id')->paginate($perPage);
        $products->appends($request->query());
        $config = Configuration::first();

        if ($searchTerm !== '') {
            SearchTracking::record($request, $searchTerm, $products->total());
        }
        $singleCategory = $category
            ?? (count($selectedCategories) === 1 ? $categories->firstWhere('name', $selectedCategories[0]) : null);
        $isFiltered = $selectedCategories
            || $request->filled('stock_filter')
            || $request->filled('min_price')
            || $request->filled('max_price');

        if (!empty($searchTerm)) {
            $searchTitle = 'Search Results for "' . $searchTerm . '"';
        } elseif ($request->boolean('deals')) {
            $searchTitle = 'Deals';
        } elseif ($singleCategory) {
            $searchTitle = $singleCategory->name;
        } elseif ($isFiltered) {
            $searchTitle = 'Filtered Products';
        } else {
            $searchTitle = 'All Products';
        }

        $hasActiveFilters = $isFiltered || !empty($searchTerm) || $request->boolean('deals');

        // Quick category pills: chosen ones first, each pill adds or removes itself from the filter.
        $otherFilters = collect($request->query())->except(['categories', 'page'])->all();
        $categoryTags = $categories
            ->sortByDesc(function ($item) use ($selectedCategories) {
                return in_array($item->name, $selectedCategories);
            })
            ->take(5)
            ->map(function ($item) use ($selectedCategories, $otherFilters) {
                $isActive = in_array($item->name, $selectedCategories);
                $next = $isActive
                    ? array_values(array_diff($selectedCategories, [$item->name]))
                    : array_merge($selectedCategories, [$item->name]);

                return [
                    'label' => $item->name,
                    'active' => $isActive,
                    'url' => route('search', $otherFilters + ($next ? ['categories' => $next] : [])),
                ];
            })
            ->values();

        $deals = $request->boolean('deals')
            ? collect()
            : $this->storefrontProducts()->activeDeal()->orderBy('deal_ends_at')->take(4)->get();

        $cartItemCount = Cart::current()
            ->where('status', 'pending')
            ->with('product')
            ->count();

        return view('search-results', $side + [
            'products' => $products,
            'config' => $config,
            'selectedCategories' => $selectedCategories,
            'categoryTags' => $categoryTags,
            'searchTitle' => $searchTitle,
            'searchTerm' => $searchTerm,
            'categoryDescription' => empty($searchTerm) && !$request->boolean('deals') ? $singleCategory?->description : null,
            'hasActiveFilters' => $hasActiveFilters,
            'deals' => $deals,
            'sort' => $sort,
            'sortOptions' => self::SHOP_SORTS,
            'show' => $show,
            'showOptions' => array_combine(self::SHOP_PAGE_SIZES, self::SHOP_PAGE_SIZES) + ['all' => 'All'],
            'cartItemCount' => $cartItemCount,
        ]);
    }

    public function suggestions(Request $request)
    {
        $config = Configuration::first();
        $query = $request->get('q');

        if (!$query || strlen($query) < 2) {
            return response()->json([]);
        }

        $productSuggestions = Product::select('name', 'image', 'price', 'discount_price', 'id')
            ->onStore()
            ->where('is_stock_available', true)
            ->where('name', 'LIKE', "%{$query}%")
            ->limit(8)
            ->get()
            ->map(function ($product) use ($config) {
                $imageUrl = null;

                if ($product->image) {
                    $imageUrl = asset('storage/products/' . $product->image);
                } else {
                    $imageUrl = asset('/assets/img/no-product.png');
                }
                return [
                    'type' => 'product',
                    'id' => $product->id,
                    'name' => $product->name,
                    'image' => $imageUrl,
                    // Ready to show, in the customer's currency.
                    'price' => money()->show($product->price),
                    'sale_price' => $product->discount_price && (float) $product->discount_price < (float) $product->price ? money()->show($product->discount_price) : null,
                    'url' => route('product.show', $product->id)
                ];
            });

        $categorySuggestions = Category::select('name', 'id')
            ->where('is_active', true)
            ->where('name', 'LIKE', "%{$query}%")
            ->limit(3)
            ->get()
            ->map(function ($category) {

                $imageUrl = null;
                if ($category->icon) {
                    $imageUrl = asset('storage/icons/' . $category->icon);
                } else {
                    $imageUrl = asset('/assets/img/no-product.png');
                }

                return [
                    'type' => 'category',
                    'id' => $category->id,
                    'name' => $category->name,
                    'image' => $imageUrl,
                    'url' => route('search', ['categories' => [$category->name]])
                ];
            });

        $popularSuggestions = $this->getPopularSuggestions($query);

        $suggestions = collect()
            ->merge($productSuggestions)
            ->merge($categorySuggestions)
            ->merge($popularSuggestions)
            ->take(10);


        return response()->json($suggestions);
    }

    private function getPopularSuggestions($query)
    {
        $popularTerms = [
            'fresh vegetables',
            'organic fruits',
            'dairy products',
            'meat products',
            'bakery items',
            'beverages'
        ];

        return collect($popularTerms)
            ->filter(function ($term) use ($query) {
                return stripos($term, $query) !== false;
            })
            ->map(function ($term) {
                return [
                    'type' => 'suggestion',
                    'name' => $term,
                    'url' => route('search', ['q' => $term])
                ];
            })
            ->take(3);
    }

    public function cart()
    {
        $cartItems = $this->currentCartLines();
        $config = Configuration::first();
        $cartItemCount = Cart::current()->where('status', 'pending')->count();

        return view('cart', compact(['cartItems', 'config', 'cartItemCount']));
    }

    /**
     * The visitor's cart lines at today's prices, so a saved cart cannot charge an old price.
     */
    private function currentCartLines()
    {
        $lines = Cart::current()
            ->where('status', 'pending')
            ->with(['product', 'variant'])
            ->latest()
            ->get();

        foreach ($lines as $line) {
            $price = $line->unitPrice();
            $total = round($price * $line->quantity, 2);

            // Rounded, or a total like 3 x 1.10 never compares equal and every view rewrites the line.
            if ((float) $line->price !== $price || (float) $line->total !== $total) {
                $line->update(['price' => $price, 'total' => $total]);
            }
        }

        return $lines;
    }

    /**
     * Header count and mini cart after a change, for pages that update without reloading.
     */
    private function cartState(): array
    {
        $lines = Cart::current()->where('status', 'pending')->with(['product', 'variant'])->latest()->get();

        return [
            'count' => $lines->count(),
            'panel' => view('layouts.partials.mini-cart', [
                'miniCartItems' => $lines,
                'config' => Configuration::first(),
            ])->render(),
        ];
    }

    private function cartReply(Request $request, ?string $problem, string $success)
    {
        if ($request->expectsJson()) {
            return response()->json(
                ['success' => ! $problem, 'message' => $problem ?? $success] + $this->cartState(),
                $problem ? 422 : 200
            );
        }

        return redirect()->back()->with($problem ? 'danger' : 'success', $problem ?? $success);
    }

    /**
     * Adds to the matching cart line or starts a new one. Returns the problem if it cannot be added.
     */
    private function addLineToCart(Product $product, int $quantity, ?ProductVariant $variant = null): ?string
    {
        $stock = $variant ? ($variant->is_active ? $variant->stock : 0) : ($product->is_stock_available ? (int) $product->available_qty : 0);

        if (! $product->isOnStore() || $stock < 1) {
            return $variant ? 'This option is out of stock.' : 'This product is out of stock.';
        }

        $options = json_encode($variant ? $variant->chosenOptions() : []);
        $line = Cart::current()
            ->where('product_id', $product->id)
            ->where('status', 'pending')
            ->where('product_variant_id', $variant?->id)
            ->first();

        $newQuantity = ($line?->quantity ?? 0) + $quantity;

        if ($product->is_sell_as_a_single_item && $newQuantity > 1) {
            return 'This product is sold as a single item only, so you cannot add more than one to the cart.';
        }

        if ($newQuantity > $stock) {
            return $line
                ? "You already have {$line->quantity} in your cart, and only {$stock} are in stock."
                : "Only {$stock} left in stock.";
        }

        $price = $variant ? $variant->sellingPrice() : $product->sellingPrice();

        if ($line) {
            $line->update(['quantity' => $newQuantity, 'price' => $price, 'total' => $newQuantity * $price]);
        } else {
            Cart::create(GuestCart::owner() + [
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => $quantity,
                'price' => $price,
                'total' => $quantity * $price,
                'variation' => $options,
                'status' => 'pending',
            ]);
        }

        ActivityLog::create([
            'user_id' => Auth::id() ?? 0,
            'action' => 'added to cart',
            'model' => 'Cart',
            'model_id' => $product->id,
            'description' => "Product '{$product->name}' added to cart successfully.",
        ]);

        return null;
    }

    public function addToCart(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        if ($product->has_variants) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Please choose your options on the product page.'] + $this->cartState(), 422)
                : redirect()->route('product.show', $product->id);
        }

        return $this->cartReply($request, $this->addLineToCart($product, 1), 'Product added to cart successfully.');
    }

    public function addToCartSinglePage(Request $request, $id)
    {
        $request->validate([
            'qty' => 'required|integer|min:1',
            'variant_id' => 'nullable|integer',
        ]);

        $product = Product::findOrFail($id);
        $variant = null;

        // The combination comes from this product's own list, so its price and stock are always the store's.
        if ($product->has_variants) {
            $variant = $product->variants()->with('options.variation')->whereKey((int) $request->input('variant_id'))->first();

            if (! $variant || ! $variant->is_active) {
                return $this->cartReply($request, 'Please choose from the options shown.', '');
            }
        }

        $problem = $this->addLineToCart($product, (int) $request->qty, $variant);

        if ($request->boolean('buy_now')) {
            if ($problem) {
                return redirect()->back()->with('danger', $problem);
            }

            $line = Cart::current()
                ->where('product_id', $product->id)
                ->where('status', 'pending')
                ->where('product_variant_id', $variant?->id)
                ->latest('id')
                ->first();

            if ($line) {
                session(['buy_now_target' => ['product_id' => $product->id, 'variant_id' => $variant?->id]]);
                return redirect()->route('cart.checkout', ['items' => [$line->id]]);
            }

            return redirect()->route('cart.checkout');
        }

        return $this->cartReply(
            $request,
            $problem,
            'Product added to cart successfully.'
        );
    }

    public function removeFromCart(Request $request, $id)
    {
        $line = Cart::current()->with('product')->findOrFail($id);
        $name = $line->product->name;
        $line->delete();

        // Removing a line changes the cart, so the wait before a reminder starts again.
        Cart::current()->where('status', 'pending')->touch();

        ActivityLog::create([
            'user_id' => Auth::id() ?? 0,
            'action' => 'removed from cart',
            'model' => 'Cart',
            'model_id' => $line->id,
            'description' => 'Product removed from cart successfully.',
        ]);

        if ($request->filled('from_checkout')) {
            $remaining = collect((array) $request->input('remaining_items', []))
                ->map(fn ($v) => (int) $v)
                ->filter(fn ($v) => $v > 0 && $v !== (int) $line->id)
                ->values()
                ->all();

            if ($request->boolean('was_filtered')) {
                return $remaining !== []
                    ? redirect()->route('cart.checkout', ['items' => $remaining])->with('success', "Removed {$name} from checkout.")
                    : redirect()->route('cart')->with('info', 'No items left for checkout.');
            }

            return Cart::current()->where('status', 'pending')->exists()
                ? redirect()->route('cart.checkout')->with('success', "Removed {$name} from your cart.")
                : redirect()->route('cart')->with('info', 'Your cart is now empty.');
        }

        return $this->cartReply($request, null, "{$name} removed from your cart.");
    }

    public function clearCart(Request $request)
    {
        Cart::current()->where('status', 'pending')->delete();

        return $this->cartReply($request, null, 'Your cart is now empty.');
    }

    public function updateCart(Request $request, $id)
    {
        $line = Cart::current()->with(['product', 'variant'])->findOrFail($id);
        $product = $line->product;
        $quantity = (int) $request->input('quantity', 1);
        $left = $line->stockLeft();
        $problem = null;

        if ($quantity < 1) {
            $problem = 'Quantity must be at least 1.';
        } elseif (! $product->isOnStore() || $left < 1) {
            $problem = 'This product is out of stock.';
        } elseif ($product->is_sell_as_a_single_item && $quantity > 1) {
            $problem = 'This product is sold as a single item only, so you cannot add more than one to the cart.';
        } elseif ($quantity > $left) {
            $problem = "Only {$left} left in stock.";
        }

        if (! $problem) {
            $price = $line->unitPrice();
            $line->update(['quantity' => $quantity, 'price' => $price, 'total' => $quantity * $price]);

            ActivityLog::create([
                'user_id' => Auth::id() ?? 0,
                'action' => 'updated cart',
                'model' => 'Cart',
                'model_id' => $line->id,
                'description' => 'Cart updated successfully.',
            ]);
        }

        return response()->json([
            'success' => ! $problem,
            'message' => $problem ?? 'Cart updated successfully.',
            'qty' => $line->quantity,
            'total' => money()->format(money()->line($line->price, $line->quantity)),
            'cartTotal' => money()->format(money()->cartTotal(Cart::current()->where('status', 'pending')->get())),
            'issue' => $line->fresh(['product', 'variant'])->problem(),
        ] + $this->cartState(), $problem ? 422 : 200);
    }

    /**
     * Resolves the cart lines being checked out: either explicitly selected item IDs (from Cart checkboxes or Buy Now)
     * or all pending cart lines when no filter was passed.
     */
    private function selectedCheckoutLines(Request $request): array
    {
        $allLines = $this->currentCartLines();
        $rawIds = $request->input('items');

        if (is_array($rawIds) && $rawIds !== []) {
            $selectedIds = collect($rawIds)->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
            $filtered = $allLines->whereIn('id', $selectedIds)->values();

            // Guest Buy Now fallback: after login merges guest cart, the cart row ID may have changed.
            if ($filtered->isEmpty() && ($target = session('buy_now_target'))) {
                $filtered = $allLines
                    ->where('product_id', (int) ($target['product_id'] ?? 0))
                    ->where('product_variant_id', $target['variant_id'] ?? null)
                    ->values();
            }

            return [$filtered, true];
        }

        return [$allLines, false];
    }

    public function checkoutCart(Request $request)
    {
        [$cartItems, $isSelectedCheckout] = $this->selectedCheckoutLines($request);

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart')->with('info', $isSelectedCheckout ? 'Please select at least one item to check out.' : 'Your cart is empty.');
        }

        if ($cartItems->contains(fn ($item) => $item->problem())) {
            return redirect()->route('cart')->with('danger', 'Some items in your cart need attention before checkout.');
        }

        $config = Configuration::first();
        $totalAmount = $cartItems->sum('total');

        if ($config->minimum_spent && $config->minimum_spent > $totalAmount) {
            return redirect()->route('cart')->with('danger', 'Minimum order amount is ' . money()->format(money()->fee($config->minimum_spent)));
        }

        $cartItemCount = Cart::current()->where('status', 'pending')->count();

        $paymentOptions = PaymentOption::where('is_active', true)->get();

        // Every zone's options. The page shows those for the chosen country, and the server checks the choice.
        $deliveryZones = \App\Models\DeliveryZone::with(['options' => fn ($query) => $query->where('is_active', true)])->orderBy('position')->orderBy('id')->get();
        $pickupStores = \App\Models\PickupStore::where('is_active', true)->orderBy('id')->get();

        return view('checkout', compact(['cartItems', 'config', 'cartItemCount', 'paymentOptions', 'deliveryZones', 'isSelectedCheckout', 'pickupStores']));
    }

    public function checkoutProcess(Request $request)
    {
        [$cartItems, $isSelectedCheckout] = $this->selectedCheckoutLines($request);

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart')->with('info', $isSelectedCheckout ? 'Please select at least one item to check out.' : 'Your cart is empty.');
        }

        if ($cartItems->contains(fn ($item) => $item->problem())) {
            return redirect()->route('cart')->with('danger', 'Some items in your cart need attention before checkout.');
        }

        $totalAmount = $cartItems->sum('total');
        $config = Configuration::first();

        if ($config->minimum_spent && $config->minimum_spent > $totalAmount) {
            return redirect()->route('cart')->with('danger', 'Minimum order amount is ' . money()->format(money()->fee($config->minimum_spent)));
        }

        $enabledOrderTypes = $config ? $config->enabledOrderTypes() : ['self'];
        $defaultOrderType = in_array('self', $enabledOrderTypes, true) ? 'self' : $enabledOrderTypes[0];
        $orderType = $request->filled('order_type') ? (string) $request->input('order_type') : $defaultOrderType;
        $isGiftOrder = $orderType === 'gift';
        $isStorePickup = $orderType === 'pickup';

        // Outside the try below, so a mistake in the form returns to it with the typed values and field messages.
        // Only the options for the delivery country. A country with none cannot be delivered to yet (unless Store Pickup).
        $zone = \App\Models\DeliveryZone::forCountry($request->input('country'));
        $deliveryIds = (! $isStorePickup && $zone) ? $zone->options()->where('is_active', true)->pluck('id')->all() : [];
        $storeHasDelivery = DeliveryOption::where('is_active', true)->exists();
        if (! $isStorePickup && $storeHasDelivery && ! $deliveryIds && is_string($request->input('country')) && isset(config('shop.countries')[$request->input('country')])) {
            return back()->withInput()->withErrors(['country' => 'Sorry, we do not deliver to '.config('shop.countries')[$request->input('country')].' yet. Please contact us.']);
        }

        $isDirectPayment = $request->input('payment_method') === 'direct_payment';
        $activePickupStoreIds = $isStorePickup
            ? \App\Models\PickupStore::where('is_active', true)->pluck('id')->all()
            : [];

        $request->validate([
            ...$this->addressRules($request),
            'order_type' => ['nullable', 'string', Rule::in($enabledOrderTypes)],
            'pickup_store_id' => ($isStorePickup && $activePickupStoreIds !== [])
                ? ['required', Rule::in($activePickupStoreIds)]
                : ['nullable'],
            'gift_sender_first_name' => [Rule::requiredIf($isGiftOrder), 'nullable', 'string', 'max:100'],
            'gift_sender_last_name' => [Rule::requiredIf($isGiftOrder), 'nullable', 'string', 'max:100'],
            'gift_sender_phone' => [Rule::requiredIf($isGiftOrder), 'nullable', 'string', 'max:40'],
            'gift_sender_email' => [Rule::requiredIf($isGiftOrder), 'nullable', 'email', 'max:150'],
            'gift_anonymous' => ['nullable', 'boolean'],
            'gift_message' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::in(PaymentOption::where('is_active', true)->pluck('slug')->all()),
                // The courier collects cash in Sri Lanka only. Orders abroad are paid by card or direct transfer.
                Rule::when($request->input('country') !== config('shop.home_country', 'LK'), [Rule::notIn(['cash_on_delivery'])])],
            'delivery_fee' => (! $isStorePickup && $deliveryIds) ? ['required', Rule::in($deliveryIds)] : ['nullable'],
            'direct_payment_bank' => [Rule::requiredIf($isDirectPayment), 'nullable', 'string', 'max:150'],
            'direct_payment_date' => [Rule::requiredIf($isDirectPayment), 'nullable', 'date'],
            'direct_payment_amount' => [Rule::requiredIf($isDirectPayment), 'nullable', 'numeric', 'min:0.01', 'max:99999999.99'],
            'direct_payment_reference' => [Rule::requiredIf($isDirectPayment), 'nullable', 'string', 'max:150'],
            'direct_payment_slip' => [Rule::requiredIf($isDirectPayment), 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'delivery_fee.required' => 'Please select a delivery option',
            'delivery_fee.in' => 'Please choose a delivery option for this country.',
            'payment_method.not_in' => 'Cash on delivery is only for addresses in Sri Lanka. Please pay by card or bank transfer.',
            'direct_payment_bank.required' => 'Please enter the bank name you transferred from.',
            'direct_payment_date.required' => 'Please enter the payment date.',
            'direct_payment_amount.required' => 'Please enter the paid amount.',
            'direct_payment_reference.required' => 'Please enter your payment reference number.',
            'direct_payment_slip.required' => 'Please upload your bank transfer slip (JPG, PNG, WebP, or PDF).',
            'direct_payment_slip.mimes' => 'Payment slip must be a JPG, PNG, WebP, or PDF file.',
            'direct_payment_slip.max' => 'Payment slip must be 5 MB or smaller.',
            'order_type.in' => 'The selected order option is not available right now.',
            'pickup_store_id.required' => 'Please select a store for pickup.',
            'pickup_store_id.in' => 'The selected pickup store is no longer available.',
            'gift_sender_first_name.required' => "Please enter the sender's first name.",
            'gift_sender_last_name.required' => "Please enter the sender's last name.",
            'gift_sender_phone.required' => "Please enter the sender's phone number.",
            'gift_sender_email.required' => "Please enter the sender's email address.",
            'gift_sender_email.email' => "Please enter a valid sender email address.",
            ...self::ADDRESS_MESSAGES,
        ]);

        DB::beginTransaction();

        try {

            $placedAtCheckout = in_array($request->payment_method, ['cash_on_delivery', 'direct_payment'], true);
            if ($placedAtCheckout && Cart::current()->whereKey($cartItems->modelKeys())->delete() !== $cartItems->count()) {
                DB::rollBack();

                return redirect()->route('cart')->with('info', 'Your cart has changed. Review it before checking out.');
            }

            // For personal/pickup orders, save the customer's address for next time and snapshot an order copy.
            // For gift orders, create an order-only recipient snapshot without overwriting the customer's saved address.
            if ($isGiftOrder) {
                $customerInfo = CustomerInfo::create(array_merge(
                    $this->addressValues($request),
                    ['user_id' => Auth::id(), 'is_order_copy' => true]
                ));
            } else {
                $customerInfo = CustomerInfo::updateOrCreate(
                    ['user_id' => Auth::id(), 'is_order_copy' => false],
                    $this->addressValues($request)
                )->copyForOrder();
            }

            $deliveryOption = (! $isStorePickup && $deliveryIds)
                ? DeliveryOption::whereKey($request->delivery_fee)->whereIn('id', $deliveryIds)->first()
                : null;
            // Free over an amount is judged on the order before delivery, in the base currency.
            $delivery_fee = $isStorePickup
                ? 0
                : ($deliveryOption ? $deliveryOption->feeFor(round($cartItems->sum(fn ($line) => (float) $line->price * (int) $line->quantity), 2)) : 0);


            // The order is kept in the currency it is paid in, at today's rate. Cash on delivery is
            // collected in the base currency, whatever the customer was browsing in.
            $orderMoney = $request->payment_method === 'cash_on_delivery'
                ? new \App\Support\Money(\App\Models\Currency::base())
                : money();
            $orderCurrency = $orderMoney->currency();
            $subTotal = $orderMoney->cartTotal($cartItems);
            $deliveryAmount = $orderMoney->fee($delivery_fee ?? 0);

            $slipPath = null;
            if ($isDirectPayment && $request->hasFile('direct_payment_slip')) {
                $slipPath = $request->file('direct_payment_slip')->store('direct_payments', 'local');
            }

            $pickupStore = ($isStorePickup && $request->filled('pickup_store_id'))
                ? \App\Models\PickupStore::where('is_active', true)->find($request->input('pickup_store_id'))
                : null;

            $order = Order::create([
                'user_id' => Auth::id(),
                'customer_info_id' => $customerInfo->id,
                'sub_total_amount' => $subTotal,
                'delivery_fee' => $deliveryAmount,
                'delivery_option_id' => $deliveryOption->id ?? 0,
                'delivery_option_name' => $isStorePickup
                    ? ($pickupStore ? 'Store Pickup — ' . $pickupStore->name : 'Store Pickup')
                    : ($deliveryOption->name ?? ''),
                'order_type' => $orderType,
                'pickup_store_id' => $pickupStore?->id,
                'pickup_store_name' => $pickupStore?->name,
                'pickup_store_address' => $pickupStore?->address,
                'pickup_store_map_url' => $pickupStore?->resolvedMapUrl(),
                'gift_sender_first_name' => $isGiftOrder ? trim((string) $request->input('gift_sender_first_name')) : null,
                'gift_sender_last_name' => $isGiftOrder ? trim((string) $request->input('gift_sender_last_name')) : null,
                'gift_sender_phone' => $isGiftOrder ? trim((string) $request->input('gift_sender_phone')) : null,
                'gift_sender_email' => $isGiftOrder ? trim((string) $request->input('gift_sender_email')) : null,
                'gift_anonymous' => $isGiftOrder && $request->boolean('gift_anonymous'),
                'gift_message' => $isGiftOrder ? (trim((string) $request->input('gift_message')) ?: null) : null,
                'total_amount' => round($subTotal + $deliveryAmount, 2),
                'currency' => $orderCurrency->code,
                'exchange_rate' => $orderCurrency->is_base ? 1 : $orderCurrency->base_per_unit,
                'payment_status' => 'pending',
                'order_status' => 'pending',
                'payment_option' => $request->payment_method,
                'direct_payment_bank' => $isDirectPayment ? trim((string) $request->input('direct_payment_bank')) : null,
                'direct_payment_date' => $isDirectPayment ? $request->input('direct_payment_date') : null,
                'direct_payment_amount' => $isDirectPayment ? $request->input('direct_payment_amount') : null,
                'direct_payment_reference' => $isDirectPayment ? trim((string) $request->input('direct_payment_reference')) : null,
                'direct_payment_slip' => $slipPath,
            ]);

            foreach ($cartItems as $item) {
                $unitCost = $item->variant?->purchase_price ?? $item->product?->purchase_price ?? 0;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'quantity' => $item->quantity,
                    'price' => $orderMoney->price($item->price),
                    'unit_cost' => $unitCost,
                    'total' => $orderMoney->line($item->price, $item->quantity),
                    'variation' => $item->variation,
                ]);
            }

            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'checkout',
                'model' => 'Order',
                'model_id' => $order->id,
                'description' => "Order placed with a total of {$order->money($order->total_amount)}.",
            ]);

            if ($placedAtCheckout) {
                $order->load('orderItems')->syncStock();
                $this->notifyNewOrder($order);
            }

            DB::commit();

            if ($request->payment_method === 'payhere') {
                $payHereService = new PayHereService();
                $paymentData = $payHereService->preparePaymentData($order, $customerInfo);
                session(['pending_order_id' => $order->id]);
                $cartItemCount = Cart::current()->where('status', 'pending')->count();
                return view('payment.payhere', compact('paymentData', 'config', 'cartItemCount'));
            } else if ($placedAtCheckout) {
                return redirect()->route('order.success', $order->order_uuid)->with('success', 'Order placed successfully!');
            } else if ($request->payment_method === 'stripe') {
                return view('payment.stripe', compact('order', 'config'));
            }


        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Checkout failed', ['user_id' => Auth::id(), 'error' => $e->getMessage()]);
            return redirect()->route('cart.checkout')->with('danger', 'Unable to place your order right now. Please try again or contact support.');
        }

    }

    public function stripeCheckout(Request $request)
    {
        $config = Configuration::first();
        $validated = $request->validate(['order_id' => ['required', 'uuid']]);
        $order = Order::where('user_id', Auth::id())->where('order_uuid', $validated['order_id'])->firstOrFail();
        session(['pending_order_id' => $order->id]);
        $stripe = new \Stripe\StripeClient(config('services.stripe.secret'));
        $redirectUrl = route('stripe.checkout.success') . '?session_id={CHECKOUT_SESSION_ID}';
        $response = $stripe->checkout->sessions->create([
            'success_url' => $redirectUrl,
            'client_reference_id' => $order->order_uuid,
            'payment_method_types' => ['card'],
            'line_items' => [
                [
                    'price_data' => [
                        'product_data' => [
                            'name' => 'Order ' . $order->orderNumber(),
                        ],
                        'unit_amount' => (int) round(100 * $order->total_amount),
                        'currency' => strtolower($order->currency),
                    ],
                    'quantity' => 1
                ],
            ],
            'mode' => 'payment',
            'allow_promotion_codes' => false
        ]);

        return redirect($response['url']);
    }

    public function stripeCheckoutSuccess(Request $request)
    {
        $sessionId = $request->query('session_id');
        if (!$sessionId) {
            return redirect()->route('cart')->with('danger', 'Invalid session ID.');
        }

        $stripe = new \Stripe\StripeClient(config('services.stripe.secret'));
        $session = $stripe->checkout->sessions->retrieve($sessionId, []);

        if ($session->payment_status !== 'paid') {
            return redirect()->route('cart')->with('danger', 'Payment not completed.');
        }


        $order = Order::where('id', session('pending_order_id'))
            ->where('user_id', Auth::id())
            ->first();
        if (!$order) {
            return redirect()->route('cart')->with('danger', 'Order not found.');
        }

        // The paid session must be for this order, and a returning customer must not be processed twice.
        if (! in_array((string) $session->client_reference_id, [$order->order_uuid, (string) $order->id], true)) {
            return redirect()->route('cart')->with('danger', 'This payment does not match your order.');
        }

        if (! $this->completeOnlineOrder($order, $request)) {
            return redirect()->route('order.success', $order->order_uuid);
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'stripe payment',
            'model' => 'Order',
            'model_id' => $order->id,
            'description' => "Order payment completed successfully.",
        ]);

        return redirect()->route('order.success', ['id' => $order->order_uuid])->with('success', 'Payment successful. Order placed successfully.');
    }




    public function orderSuccess($id)
    {
        $order = Order::with(['orderItems.product', 'customerInfo', 'logs'])->where('order_uuid', $id)->firstOrFail();
        if ($order->user_id != Auth::id()) {
            abort(403, 'You are not authorized to view this order.');
        }

        return view('order-success', [
            'order' => $order,
            'config' => Configuration::first(),
        ]);
    }

    public function myOrders(Request $request)
    {
        return $this->accountPage($request, 'orders');
    }

    public function myProfile(Request $request)
    {
        $tab = $request->query('tab');

        return $this->accountPage($request, in_array($tab, ['address', 'details'], true) ? $tab : 'dashboard');
    }

    /**
     * My Profile and My Orders are panes of one page, as on the reference, each with its own address.
     */
    private function accountPage(Request $request, string $tab)
    {
        $user = Auth::user();
        $placed = Order::where('user_id', $user->id)->placed();
        $status = array_key_exists($request->query('status'), Order::STATUS_LABELS) ? $request->query('status') : null;
        $orderSearch = trim((string) $request->query('q', ''));

        $orders = (clone $placed)
            ->when($status, fn ($query) => $query->whereIn('order_status', Order::STATUS_VALUES[$status]))
            ->when($orderSearch !== '', function ($query) use ($orderSearch) {
                $like = '%' . addcslashes($orderSearch, '%_\\') . '%';
                $stripped = preg_replace('/^(ORD|INV|RCP)-/i', '', $orderSearch);
                $strippedLike = '%' . addcslashes((string) $stripped, '%_\\') . '%';
                $query->where(function ($sub) use ($like, $strippedLike) {
                    $sub->where('order_number', 'like', $like)
                        ->orWhere('reference_code', 'like', $like)
                        ->orWhere('reference_code', 'like', $strippedLike)
                        ->orWhere('tracking_number', 'like', $like)
                        ->orWhere('courier_name', 'like', $like)
                        ->orWhere('pickup_store_name', 'like', $like)
                        ->orWhereHas('orderItems.product', fn ($p) => $p->where('name', 'like', $like));
                });
            })
            ->with(['orderItems.product', 'customerInfo', 'logs'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withPath(route('my.orders'))
            ->appends(array_filter(['status' => $status, 'q' => $orderSearch !== '' ? $orderSearch : null]));

        return view('account', [
            'tab' => $tab,
            'user' => $user,
            'info' => $user->customerInfo,
            'orders' => $orders,
            'status' => $status,
            'orderSearch' => $orderSearch,
            'orderCount' => (clone $placed)->count(),
            // Orders can be in different currencies: each is counted in the base at its own rate, then shown in the customer's.
            'totalSpent' => money()->fee((clone $placed)->whereNotIn('order_status', Order::STATUS_VALUES['cancelled'])->sum(DB::raw('total_amount * exchange_rate'))),
            'config' => Configuration::first(),
        ]);
    }

    private function backToAccount(string $tab)
    {
        return redirect()->route('my.profile', ['tab' => $tab]);
    }

    public function updateProfile(Request $request)
    {
        $validator = Validator::make($request->all(), ['name' => 'required|string|max:255']);

        if ($validator->fails()) {
            return $this->backToAccount('details')->withErrors($validator)->withInput();
        }

        $user = Auth::user();
        $user->update(['name' => $request->name]);

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'updated profile',
            'model' => 'User',
            'model_id' => $user->id,
            'description' => 'Profile updated successfully.',
        ]);

        return $this->backToAccount('details')->with('success', 'Your details have been saved.');
    }

    public function updateAddress(Request $request)
    {
        $validator = Validator::make($request->all(), $this->addressRules($request), self::ADDRESS_MESSAGES);

        if ($validator->fails()) {
            return $this->backToAccount('address')->withErrors($validator)->withInput();
        }

        $customerInfo = CustomerInfo::updateOrCreate(['user_id' => Auth::id(), 'is_order_copy' => false], $this->addressValues($request));

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'updated address',
            'model' => 'CustomerInfo',
            'model_id' => $customerInfo->id,
            'description' => 'Address updated successfully.',
        ]);

        return $this->backToAccount('address')->with('success', 'Your address has been saved.');
    }

    public function updateAvatar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'profile_picture' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return $this->backToAccount('details')->withErrors($validator);
        }

        $user = Auth::user();
        $image = $request->file('profile_picture');
        $imageName = $image->hashName();
        $image->move(public_path('assets/img/avatars'), $imageName);

        // New accounts share the avt*.png pictures, so deleting one would break it for everyone.
        $oldName = $user->profile_picture;
        if ($oldName && ! preg_match('/^avt\d+\.png$/', $oldName)) {
            $oldPath = public_path('assets/img/avatars/' . basename($oldName));
            if (file_exists($oldPath)) {
                unlink($oldPath);
            }
        }

        $user->update(['profile_picture' => $imageName]);

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'profile picture',
            'model' => 'User',
            'model_id' => $user->id,
            'description' => 'profile picture updated successfully.',
        ]);

        return $this->backToAccount('details')->with('success', 'Your photo has been updated.');
    }

    public function changePassword(Request $request)
    {
        $user = Auth::user();

        // Accounts made with Google have no password yet, so there is no current one to ask for.
        $validator = Validator::make($request->all(), [
            'current_password' => $user->password ? ['required'] : ['nullable'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $validator->after(function ($validator) use ($request, $user) {
            if ($user->password && $request->filled('current_password') && ! Hash::check($request->current_password, $user->password)) {
                $validator->errors()->add('current_password', 'The current password is incorrect.');
            }
        });

        if ($validator->fails()) {
            return $this->backToAccount('details')->withErrors($validator);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return $this->backToAccount('details')->with('success', 'Password updated successfully!');
    }

    private const ADDRESS_MESSAGES = [
        'zip.required' => 'Please enter your postcode',
    ];

    /**
     * The delivery address form, the same at checkout and in the account.
     */
    private function addressRules(Request $request): array
    {
        return [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'address' => 'required|string|max:150',
            'address_line2' => 'nullable|string|max:100',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'zip' => ['nullable', 'string', 'max:20', Rule::requiredIf(in_array($request->country, config('shop.postcode_required'), true))],
            'country' => ['required', Rule::in(array_keys(config('shop.countries')))],
        ];
    }

    private function addressValues(Request $request): array
    {
        return [
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'phone' => $request->phone,
            'address' => trim($request->address . ($request->address_line2 ? ', ' . $request->address_line2 : '')),
            'city' => $request->city,
            'state' => $request->state,
            'zip' => $request->zip,
            'country' => $request->country,
        ];
    }

    public function categoriesList(Request $request)
    {
        $categories = Category::where('is_active', true)
            ->withCount(['products' => function ($query) {
                $query->where('is_active', true);
            }])
            ->get();
        $config = Configuration::first();
        $cartItemCount = Cart::current()
            ->where('status', 'pending')
            ->with('product')
            ->count();
        return view('category', compact('categories', 'cartItemCount', 'config'));
    }

    public function subscribe(Request $request)
    {

        $validated = $request->validate([
            'email' => 'required|email',
        ]);

        $subscribe = Subscribe::firstOrCreate([
            'email' => $validated['email'],
        ]);

        ActivityLog::create([
            'user_id' => Auth::id() ?? 0,
            'action' => 'Email Subscribed',
            'model' => 'Subscribe',
            'model_id' => $subscribe->id,
            'description' => "Subscribe '{$validated['email']}' to the system.",
        ]);

        return redirect()->back()->with('success', 'Congratulations! Your email successfully subscribed.');
    }

    public function verifyEmail(Request $request)
    {
        $config = Configuration::first();
        $cartItemCount = Cart::current()
            ->where('status', 'pending')
            ->with('product')
            ->count();
        $email = $request->email;
        return view('send-verify-email-success', compact('config', 'cartItemCount', 'email'));
    }

    public function paymentNotify(Request $request)
    {

        \Log::info('PayHere payment notify received', [
            'order_id' => $request->input('order_id'),
            'status_code' => $request->input('status_code'),
            'payhere_currency' => $request->input('payhere_currency'),
        ]);

        $payHereService = new PayHereService();

        $merchantId = $request->merchant_id;
        $orderId = $request->order_id;
        $payhereAmount = $request->payhere_amount;
        $payhereCurrency = $request->payhere_currency;
        $statusCode = $request->status_code;
        $md5sig = $request->md5sig;

        if ($payHereService->verifyPayment($merchantId, $orderId, $payhereAmount, $payhereCurrency, $statusCode, $md5sig)) {
            $order = ctype_digit((string) $orderId) ? Order::find($orderId) : Order::where('order_uuid', $orderId)->first();
            $matches = $order
                && strtoupper((string) $payhereCurrency) === strtoupper((string) $order->currency)
                && abs((float) $payhereAmount - (float) $order->total_amount) < 0.01;
            if ($order && ! $matches) {
                \Log::warning('PayHere notice does not match the order', ['order_id' => $orderId, 'amount' => $payhereAmount, 'currency' => $payhereCurrency]);
            }
            if ($order && $matches) {
                if ($statusCode == 2) {
                    $this->completeOnlineOrder($order, $request);
                } elseif ($statusCode == -1) {
                    Order::whereKey($order->id)->where('payment_status', '!=', 'paid')->update(['payment_status' => 'canceled']);

                } elseif ($statusCode == -2) {
                    Order::whereKey($order->id)->where('payment_status', '!=', 'paid')->update(['payment_status' => 'failed']);

                } elseif ($statusCode == 0) {
                    Order::whereKey($order->id)->where('payment_status', '!=', 'paid')->update(['payment_status' => 'pending']);
                }
            }
        }

        return response('OK', 200);
    }

    public function paymentReturn(Request $request)
    {
        $orderId = session('pending_order_id');

        if ($orderId) {
            $order = Order::find($orderId);

            session()->forget('pending_order_id');

            if ($order) {
                return redirect()->route('order.success', $order->order_uuid);
            }
        }

        return redirect()->route('cart')->with('info', 'Payment completed. Please check your order status.');
    }

    public function paymentCancel(Request $request)
    {
        $orderId = session('pending_order_id');

        if ($orderId) {
            $order = Order::find($orderId);

            if ($order) {
                $order->update([
                    'payment_status' => 'canceled',
                    'order_status' => 'canceled'
                ]);
            }

            session()->forget('pending_order_id');
        }

        return redirect()->route('cart')->with('info', 'Payment was canceled. Your order has been canceled.');
    }

    private function completeOnlineOrder(Order $order, Request $request): bool
    {
        return DB::transaction(function () use ($order, $request) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->isPaid()) {
                return false;
            }

            $order->update([
                'payment_status' => 'paid',
                'payment_id' => $request->input('payment_id'),
                'payhere_payment_id' => $request->input('payment_id'),
                'payment_method_used' => $request->input('method'),
                'payment_completed_at' => now(),
                'card_holder_name' => $request->input('card_holder_name'),
                'card_no' => $request->input('card_no'),
                'card_expiry' => $request->input('card_expiry'),
            ]);
            $order->load('orderItems')->syncStock();
            foreach ($order->orderItems as $orderedItem) {
                Cart::where('user_id', $order->user_id)
                    ->where('product_id', $orderedItem->product_id)
                    ->where('product_variant_id', $orderedItem->product_variant_id)
                    ->where('status', 'pending')
                    ->delete();
            }
            $this->notifyNewOrder($order);

            return true;
        });
    }

    private function notifyNewOrder(Order $order): void
    {
        $recipients = User::whereHas('roles', fn ($roles) => $roles->whereIn('name', ['admin', 'superadmin', 'vendor']))
            ->where(fn ($users) => $users->where('is_blocked', false)->orWhereNull('is_blocked'))->get();

        notifier()->sendToUsers(
            users: $recipients,
            title: 'New order '.$order->orderNumber(),
            message: $order->customerName().' placed an order for '.$order->money($order->total_amount).'.',
            channels: 'push',
            options: [
                'category' => 'order',
                'sender' => $order->user,
                'action_text' => 'View order',
                'action_url' => route('orders.show', $order->order_uuid),
                'meta' => ['order_id' => $order->id],
            ]
        );

        $customerInfo = $order->customerInfo;
        $config = Configuration::first();
        $order->load('customerInfo', 'orderItems');
        $orderItemsCollection = $order->orderItems;

        try {
            Mail::to($customerInfo->user->email)->queue(
                new CustomerOrderConfirmation($order, $customerInfo, $orderItemsCollection, $config)
            );
        } catch (\Exception $emailException) {
            \Log::error('Failed to queue customer confirmation email: ' . $emailException->getMessage());
        }

        foreach ($recipients as $user) {
            try {
                Mail::to($user->email)->queue(
                    new VendorOrderNotification($order, $customerInfo, $orderItemsCollection, $config)
                );
            } catch (\Exception $emailException) {
                \Log::error("Failed to queue vendor notification email to {$user->email}: " . $emailException->getMessage());
            }
        }
    }
}
