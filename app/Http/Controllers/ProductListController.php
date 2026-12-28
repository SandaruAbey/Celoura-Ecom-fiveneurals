<?php

namespace App\Http\Controllers;

use App\Http\Requests\CollectionRequest;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\ProductList;
use App\Support\CsvExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Collections: hand-picked products shown as rows on the home page, in the order set here.
 * The model and table keep the old name, ProductList.
 */
class ProductListController extends Controller
{
    public function index(Request $request)
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';

        $collections = ProductList::with(['products' => fn ($query) => $query->select('products.id', 'products.name', 'products.image')])
            ->withCount('products')
            ->withCount(['products as on_store_count' => fn ($query) => $query->onStore()])
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('position')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('product_lists.index', [
            'collections' => $collections,
            'search' => $search,
            'onHome' => $this->homeIds(),
        ]);
    }

    public function export(Request $request)
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $onHome = $this->homeIds();

        $collections = ProductList::withCount('products')
            ->withCount(['products as on_store_count' => fn ($query) => $query->onStore()])
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $rows = $collections->map(fn (ProductList $col) => [
            $col->id,
            $col->position,
            $col->name,
            (int) $col->products_count,
            (int) $col->on_store_count,
            $onHome->contains($col->id) ? 'Shown on home' : ($col->is_active ? 'Active' : 'Hidden'),
            $col->created_at?->format('Y-m-d') ?? '',
        ]);

        return CsvExporter::download(
            'collections-' . now()->format('Y-m-d') . '.csv',
            ['ID', 'Position', 'Collection', 'Total Products', 'On Store', 'Status', 'Created'],
            $rows
        );
    }

    public function create()
    {
        return view('product_lists.create', ['catalogue' => $this->catalogue()]);
    }

    public function store(CollectionRequest $request)
    {
        $collection = DB::transaction(function () use ($request) {
            $collection = ProductList::create([
                'name' => $request->validated('name'),
                'description' => $request->validated('description'),
                'is_active' => $request->boolean('is_active'),
                // New collections go last, so the home page does not change until the owner moves them up.
                'position' => (int) ProductList::max('position') + 1,
                'created_by' => Auth::id(),
            ]);

            $this->syncProducts($collection, $request->validated('products'));
            $this->log($collection, 'created', "Collection '{$collection->name}' created.");

            return $collection;
        });

        return redirect()->route('collections')->with('success', "{$collection->name} was added.");
    }

    public function edit($id)
    {
        $collection = $this->findManageable($id);
        $collection->load(['products' => fn ($query) => $query->select('products.id')]);

        return view('product_lists.edit', [
            'collection' => $collection,
            'catalogue' => $this->catalogue(),
            'isOnHome' => $this->homeIds()->contains($collection->id),
        ]);
    }

    public function update(CollectionRequest $request, $id)
    {
        $collection = $this->findManageable($id);

        DB::transaction(function () use ($request, $collection) {
            $collection->update([
                'name' => $request->validated('name'),
                'description' => $request->validated('description'),
                'is_active' => $request->boolean('is_active'),
            ]);

            $this->syncProducts($collection, $request->validated('products'));
            $this->log($collection, 'updated', "Collection '{$collection->name}' updated.");
        });

        return redirect()->route('collections')->with('success', "{$collection->name} was saved.");
    }

    public function statusUpdate($id)
    {
        $collection = $this->findManageable($id);
        $collection->update(['is_active' => ! $collection->is_active]);
        $this->log($collection, 'status updated', "Collection '{$collection->name}' ".($collection->is_active ? 'shown.' : 'hidden.'));

        return back()->with('success', $collection->is_active ? "{$collection->name} can show on the home page." : "{$collection->name} is hidden from the home page.");
    }

    /**
     * Swaps a collection with the one above or below it. The order decides which show on the home page.
     */
    public function move(Request $request, $id)
    {
        $direction = $request->input('direction') === 'up' ? 'up' : 'down';

        DB::transaction(function () use ($id, $direction) {
            $ordered = ProductList::orderBy('position')->orderBy('id')->lockForUpdate()->get(['id', 'position']);
            $index = $ordered->search(fn ($collection) => $collection->id === (int) $id);
            abort_if($index === false, 404);

            $swap = $direction === 'up' ? $index - 1 : $index + 1;
            if (! isset($ordered[$swap])) {
                return;
            }

            $ids = $ordered->pluck('id')->all();
            [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];
            // Numbered again from 1, so equal positions left by older data cannot block a move.
            foreach ($ids as $position => $collectionId) {
                ProductList::whereKey($collectionId)->update(['position' => $position + 1]);
            }
        });

        return redirect()->route('collections')->with('moved', ['id' => (int) $id, 'direction' => $direction]);
    }

    public function destroy($id)
    {
        $collection = $this->findManageable($id);
        $name = $collection->name;

        DB::transaction(function () use ($collection) {
            $this->log($collection, 'deleted', "Collection '{$collection->name}' deleted.");
            // Its rows go with it, through the database link. The products stay.
            $collection->delete();
        });

        return redirect()->route('collections')->with('success', "{$name} was deleted. Its products were not changed.");
    }

    /**
     * Saves the products in the order given, keeping each row's date added.
     */
    private function syncProducts(ProductList $collection, array $productIds): void
    {
        $collection->products()->sync(collect($productIds)->values()->mapWithKeys(
            fn ($productId, $index) => [(int) $productId => ['position' => $index + 1]]
        )->all());
    }

    /**
     * Every product, for the picker: name, category, photo, and whether customers can see it.
     */
    private function catalogue(): array
    {
        return Product::with('category:id,name,is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'image', 'category_id', 'is_active'])
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category?->name,
                'image' => $product->image ? asset('storage/products/'.$product->image) : null,
                'hidden' => ! $product->isOnStore(),
            ])
            ->all();
    }

    /**
     * The collections the home page shows right now.
     */
    private function homeIds()
    {
        return ProductList::forHome()->whereHas('products', fn ($query) => $query->onStore())->take(ProductList::HOME_LIMIT)->pluck('id');
    }

    private function findManageable($id): ProductList
    {
        $collection = ProductList::findOrFail($id);

        abort_unless($collection->canBeManagedBy(Auth::user()), 403, 'You can only change collections you added.');

        return $collection;
    }

    private function log(ProductList $collection, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model' => 'ProductList',
            'model_id' => $collection->id,
            'description' => $description,
        ]);
    }
}
