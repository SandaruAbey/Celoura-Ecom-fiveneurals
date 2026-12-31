<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Configuration;
use App\Models\Product;
use App\Models\VariationOption;
use App\Models\ProductVariant;
use App\Models\RelatedProduct;
use App\Support\CsvExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    private const SORTS = [
        'newest' => 'Newest first',
        'name' => 'Name A to Z',
        'price_low' => 'Price: low to high',
        'price_high' => 'Price: high to low',
        'stock_low' => 'Stock: low to high',
    ];

    public function index(Request $request)
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $status = in_array($request->query('status'), ['active', 'hidden'], true) ? $request->query('status') : '';
        $stock = in_array($request->query('stock_level'), ['in', 'low', 'out'], true) ? $request->query('stock_level') : '';
        $category = filter_var($request->query('category_id'), FILTER_VALIDATE_INT) ?: null;
        $sort = array_key_exists((string) (is_string($request->query('sort')) ? $request->query('sort') : ''), self::SORTS) ? $request->query('sort') : 'newest';

        $products = Product::with('category')
            ->withCount(['orderItems', 'reviews', 'variants'])
            ->withAvg('reviews', 'rating')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->when($category, fn ($query) => $query->where('category_id', $category))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->when($stock !== '', fn ($query) => $query->stockLevel($stock));

        match ($sort) {
            'name' => $products->orderBy('name'),
            'price_low' => $products->orderBy('price'),
            'price_high' => $products->orderByDesc('price'),
            'stock_low' => $products->orderByRaw('CAST(available_qty AS DECIMAL(10,0))'),
            default => $products->latest()->orderByDesc('id'),
        };

        return view('products.index', [
            'products' => $products->paginate(25)->withQueryString(),
            'categories' => Category::orderBy('name')->get(['id', 'name', 'is_active']),
            'configuration' => Configuration::first(),
            'sorts' => self::SORTS,
            'search' => $search,
            'status' => $status,
            'stock' => $stock,
            'category' => $category,
            'sort' => $sort,
            'total' => Product::count(),
            'hidden' => Product::where('is_active', false)->count(),
        ]);
    }

    public function export(Request $request)
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $status = in_array($request->query('status'), ['active', 'hidden'], true) ? $request->query('status') : '';
        $stock = in_array($request->query('stock_level'), ['in', 'low', 'out'], true) ? $request->query('stock_level') : '';
        $category = filter_var($request->query('category_id'), FILTER_VALIDATE_INT) ?: null;
        $sort = array_key_exists((string) (is_string($request->query('sort')) ? $request->query('sort') : ''), self::SORTS) ? $request->query('sort') : 'newest';

        $products = Product::with('category')
            ->withCount(['orderItems', 'variants'])
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->when($category, fn ($query) => $query->where('category_id', $category))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->when($stock !== '', fn ($query) => $query->stockLevel($stock));

        match ($sort) {
            'name' => $products->orderBy('name'),
            'price_low' => $products->orderBy('price'),
            'price_high' => $products->orderByDesc('price'),
            'stock_low' => $products->orderByRaw('CAST(available_qty AS DECIMAL(10,0))'),
            default => $products->latest()->orderByDesc('id'),
        };

        $rows = $products->get()->map(fn (Product $p) => [
            $p->id,
            $p->name,
            $p->category->name ?? 'Uncategorized',
            number_format((float) $p->price, 2, '.', ''),
            $p->discount_price !== null ? number_format((float) $p->discount_price, 2, '.', '') : '',
            number_format((float) ($p->purchase_price ?? 0), 2, '.', ''),
            (int) $p->available_qty,
            (int) $p->variants_count,
            $p->is_active ? 'Active' : 'Hidden',
            $p->created_at?->format('Y-m-d') ?? '',
        ]);

        return CsvExporter::download(
            'products-' . now()->format('Y-m-d') . '.csv',
            ['ID', 'Name', 'Category', 'Selling Price', 'Sale Price', 'Purchase Value', 'Stock', 'Variants', 'Status', 'Created'],
            $rows
        );
    }

    public function create()
    {
        return view('products.create', $this->formData());
    }

    public function store(ProductRequest $request)
    {
        if ($quotaError = systemControl()->productQuotaError(Auth::user())) {
            return back()->withInput()->with('error', $quotaError);
        }

        $product = DB::transaction(function () use ($request) {
            $product = Product::create($this->values($request) + [
                'image' => $this->storeImage($request),
                'created_by' => Auth::id(),
            ]);

            $this->addPhotos($request, $product);
            $this->syncRelated($request, $product);
            $this->syncVariants($request, $product);
            $this->log($product, 'created', "Product '{$product->name}' created.");

            return $product;
        });

        return redirect()->route('products')->with('success', "{$product->name} was added.");
    }

    public function edit($id)
    {
        $product = $this->findManageable($id)->load('images', 'relatedProducts', 'variants.options');

        return view('products.edit', ['product' => $product] + $this->formData($product));
    }

    public function update(ProductRequest $request, $id)
    {
        $product = $this->findManageable($id);
        $oldImage = $product->image;
        $newImage = $this->storeImage($request);
        $removedPhotos = [];

        DB::transaction(function () use ($request, $product, $newImage, &$removedPhotos) {
            $product->fill($this->values($request));

            if ($newImage) {
                $product->image = $newImage;
            } elseif ($request->boolean('remove_image')) {
                $product->image = null;
            }

            $product->save();

            // Only this product's own photos can be removed.
            $photos = $product->images()->whereIn('id', (array) $request->validated('remove_images'))->get();
            $removedPhotos = $photos->pluck('image_path')->all();
            $photos->each->delete();

            $this->addPhotos($request, $product);
            $this->syncRelated($request, $product);
            $this->syncVariants($request, $product);
            $this->log($product, 'updated', "Product '{$product->name}' updated.");
        });

        if ($oldImage && $oldImage !== $product->image) {
            Storage::disk('public')->delete('products/'.$oldImage);
        }
        foreach (array_filter($removedPhotos) as $path) {
            Storage::disk('public')->delete('products/sub-images/'.$path);
        }

        return redirect()->route('products')->with('success', "{$product->name} was saved.");
    }

    public function destroy($id)
    {
        $product = $this->findManageable($id)->load(['images', 'variants']);

        // Past orders still point at their products, so these stay. Customers cannot see a hidden one.
        if ($product->orderItems()->exists()) {
            return redirect()->route('products')
                ->with('danger', "{$product->name} is on past orders, so it cannot be deleted. Hide it instead.");
        }

        $name = $product->name;
        $files = [
            ...($product->image ? ['products/'.$product->image] : []),
            ...$product->images->pluck('image_path')->filter()->map(fn ($path) => 'products/sub-images/'.$path),
            ...$product->variants->pluck('image')->filter()->map(fn ($path) => 'products/variants/'.$path),
        ];

        DB::transaction(function () use ($product, $name) {
            // These two tables have no database link to products, so they are cleared by hand.
            RelatedProduct::where('product_id', $product->id)->orWhere('related_product_id', $product->id)->delete();
            DB::table('product_list_items')->where('product_id', $product->id)->delete();

            $product->delete();

            $this->log($product, 'deleted', "Product '{$name}' deleted.");
        });

        Storage::disk('public')->delete($files);

        return redirect()->route('products')->with('success', "{$name} was deleted.");
    }

    public function statusUpdate($id)
    {
        $product = $this->findManageable($id);

        DB::transaction(function () use ($product) {
            $product->is_active = ! $product->is_active;
            $product->save();

            $this->log($product, 'status updated', "Product '{$product->name}' is now ".($product->is_active ? 'active' : 'hidden').'.');
        });

        return back()->with('success', $product->is_active
            ? "{$product->name} is now on the store."
            : "{$product->name} is now hidden from the store.");
    }

    public function stockUpdate(Request $request, $id)
    {
        $product = $this->findManageable($id);

        if ($product->has_variants) {
            return back()->with('danger', "{$product->name} has stock for each option. Change it on the product's page.");
        }

        $validated = $request->validate(
            ['available_qty' => ['required', 'integer', 'min:0', 'max:1000000']],
            ['available_qty.*' => "Enter a whole number of 0 or more for {$product->name}."]
        );

        DB::transaction(function () use ($product, $validated) {
            $product->available_qty = $validated['available_qty'];
            $product->is_stock_available = (int) $validated['available_qty'] > 0;
            $product->save();

            $this->log($product, 'stock updated', "Product '{$product->name}' stock set to {$validated['available_qty']}.");
        });

        return back()->with('success', "{$product->name} now has {$validated['available_qty']} in stock.");
    }

    private function formData(?Product $product = null): array
    {
        // Each category's option groups, so the form can offer them as soon as a category is chosen.
        // A switched-off group is still offered to a product already sold in it, or saving would drop those rows.
        $usedGroups = $product
            ? VariationOption::whereHas('productVariants', fn ($query) => $query->where('product_id', $product->id))->distinct()->pluck('variation_id')
            : collect();

        $optionGroups = Category::with(['variations' => fn ($query) => $query->orderBy('variations.id'), 'variations.options'])
            ->get()
            ->mapWithKeys(fn (Category $category) => [$category->id => $category->variations
                ->filter(fn ($variation) => $variation->options->isNotEmpty() && ($variation->is_active || $usedGroups->contains($variation->id)))
                ->map(fn ($variation) => [
                    'id' => $variation->id,
                    'name' => $variation->name,
                    'options' => $variation->options->map(fn ($option) => [
                        'id' => $option->id,
                        'name' => $option->name,
                        'color_code' => $option->color_code,
                    ])->values(),
                ])->values()]);

        return [
            'optionGroups' => $optionGroups,
            'categories' => Category::orderBy('name')->get(['id', 'name', 'is_active']),
            'otherProducts' => Product::orderBy('name')->when($product, fn ($query) => $query->where('id', '!=', $product->id))->get(['id', 'name']),
        ];
    }

    private function values(ProductRequest $request): array
    {
        $quantity = (int) $request->validated('available_qty');

        // Combinations set their own price and stock. These stand in until syncVariants() writes the summary.
        if ($request->usesVariants()) {
            $rows = collect($request->validated('variants'));

            return [
                'name' => $request->validated('name'),
                'description' => $request->validated('description'),
                'price' => $rows->min('price'),
                'purchase_price' => $rows->pluck('purchase_price')->filter(fn ($v) => $v !== null)->min() ?? ($request->validated('purchase_price') ?? 0),
                'discount_price' => null,
                'deal_ends_at' => $request->validated('deal_ends_at'),
                'category_id' => $request->validated('category_id'),
                'is_active' => $request->boolean('is_active'),
                'is_sell_as_a_single_item' => $request->boolean('is_sell_as_a_single_item'),
            ];
        }

        return [
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'price' => $request->validated('price'),
            'purchase_price' => $request->validated('purchase_price') ?? 0,
            'discount_price' => $request->validated('discount_price'),
            'deal_ends_at' => $request->validated('deal_ends_at'),
            'category_id' => $request->validated('category_id'),
            'available_qty' => $quantity,
            // The quantity decides this, so the two can never disagree.
            'is_stock_available' => $quantity > 0,
            'is_active' => $request->boolean('is_active'),
            'is_sell_as_a_single_item' => $request->boolean('is_sell_as_a_single_item'),
        ];
    }

    private function findManageable($id): Product
    {
        $product = Product::findOrFail($id);

        abort_unless($product->canBeManagedBy(Auth::user()), 403, 'You can only change products you added.');

        return $product;
    }

    /**
     * Saved under generated names, so a file name from someone's computer never reaches the site.
     */
    private function storeImage(ProductRequest $request): ?string
    {
        return $request->hasFile('image') ? basename($request->file('image')->store('products', 'public')) : null;
    }

    private function addPhotos(ProductRequest $request, Product $product): void
    {
        foreach ($request->file('sub_images', []) as $photo) {
            $product->images()->create(['image_path' => basename($photo->store('products/sub-images', 'public'))]);
        }
    }

    /**
     * Makes the saved list match the form, so a product taken off the list really goes.
     */
    private function syncRelated(ProductRequest $request, Product $product): void
    {
        $chosen = collect($request->validated('related_products') ?? [])
            ->map(fn ($id) => (int) $id)
            ->reject(fn ($id) => $id === $product->id)
            ->unique();

        RelatedProduct::where('product_id', $product->id)->whereNotIn('related_product_id', $chosen)->delete();

        $saved = RelatedProduct::where('product_id', $product->id)->pluck('related_product_id');
        foreach ($chosen->diff($saved) as $id) {
            RelatedProduct::create(['product_id' => $product->id, 'related_product_id' => $id]);
        }
    }

    /**
     * Makes the saved combinations match the form. Ones taken off are removed,
     * which also takes them out of any cart. Orders keep their own copy of what was bought.
     */
    private function syncVariants(ProductRequest $request, Product $product): void
    {
        $rows = collect($request->validated('variants') ?? []);
        $default = (string) $request->validated('default_variant');
        $staleFiles = [];

        $removedVariants = $product->variants()
            ->whereNotIn('option_key', $rows->keys()->map(fn ($key) => (string) $key)->all())
            ->get();

        foreach ($removedVariants as $removed) {
            if ($removed->image) {
                $staleFiles[] = 'products/variants/' . $removed->image;
            }
            $removed->delete();
        }

        foreach ($rows as $key => $row) {
            $key = (string) $key;
            $variant = $product->variants()->updateOrCreate(['option_key' => $key], [
                'price' => $row['price'],
                'purchase_price' => $row['purchase_price'] !== null ? $row['purchase_price'] : ($product->purchase_price ?? 0),
                'discount_price' => $row['discount_price'],
                'stock' => (int) $row['stock'],
                'is_active' => (bool) $row['is_active'],
                'is_default' => $key === $default,
            ]);

            if ($variant->wasRecentlyCreated) {
                $variant->options()->sync(explode('-', $key));
            }

            if ($request->hasFile("variant_images.{$key}")) {
                $oldVariantImage = $variant->image;
                $newVariantImage = basename($request->file("variant_images.{$key}")->store('products/variants', 'public'));
                $variant->update(['image' => $newVariantImage]);
                if ($oldVariantImage && $oldVariantImage !== $newVariantImage) {
                    $staleFiles[] = 'products/variants/' . $oldVariantImage;
                }
            } elseif ($request->boolean("remove_variant_images.{$key}") && $variant->image) {
                $staleFiles[] = 'products/variants/' . $variant->image;
                $variant->update(['image' => null]);
            }
        }

        if ($staleFiles !== []) {
            Storage::disk('public')->delete($staleFiles);
        }

        $product->syncFromVariants();
    }

    private function log(Product $product, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model' => 'Product',
            'model_id' => $product->id,
            'description' => $description,
        ]);
    }
}
