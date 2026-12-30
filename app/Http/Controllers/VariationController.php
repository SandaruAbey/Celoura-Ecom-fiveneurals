<?php

namespace App\Http\Controllers;

use App\Http\Requests\VariationRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Models\Variation;
use App\Models\VariationOption;
use App\Support\CsvExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Option groups (Size, Grade) and their options. Products use them for their own price and stock per combination,
 * so nothing here may silently remove a combination a product is sold in.
 */
class VariationController extends Controller
{
    public function index(Request $request)
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $status = in_array($request->query('status'), ['active', 'off'], true) ? $request->query('status') : '';

        $variations = Variation::with(['options', 'categories' => fn ($query) => $query->orderBy('name')])
            ->addSelect(['products_count' => $this->productCountQuery()])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhereHas('options', fn ($query) => $query->where('name', 'like', "%{$search}%"));
            }))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('variations.index', [
            'variations' => $variations,
            'search' => $search,
            'status' => $status,
            'total' => Variation::count(),
            'off' => Variation::where('is_active', false)->count(),
        ]);
    }

    public function export(Request $request)
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $status = in_array($request->query('status'), ['active', 'off'], true) ? $request->query('status') : '';

        $variations = Variation::with(['options', 'categories' => fn ($query) => $query->orderBy('name')])
            ->addSelect(['products_count' => $this->productCountQuery()])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhereHas('options', fn ($query) => $query->where('name', 'like', "%{$search}%"));
            }))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->get();

        $rows = $variations->map(fn (Variation $v) => [
            $v->id,
            $v->name,
            $v->options->pluck('name')->implode(', '),
            $v->categories->pluck('name')->implode(', '),
            (int) ($v->products_count ?? 0),
            $v->is_active ? 'Active' : 'Off',
        ]);

        return CsvExporter::download(
            'variations-' . now()->format('Y-m-d') . '.csv',
            ['ID', 'Variation', 'Options', 'Categories', 'Products Using', 'Status'],
            $rows
        );
    }

    public function create()
    {
        return view('variations.create', ['categories' => $this->categories()]);
    }

    public function store(VariationRequest $request)
    {
        $variation = DB::transaction(function () use ($request) {
            $variation = Variation::create([
                'name' => $request->validated('name'),
                'description' => $request->validated('description'),
                'is_active' => $request->boolean('is_active'),
            ]);

            $variation->categories()->sync($request->validated('categories'));
            $this->saveOptions($variation, $request->validated('options'));
            $this->log($variation, 'created', "Variation '{$variation->name}' created.");

            return $variation;
        });

        return redirect()->route('variations')->with('success', "{$variation->name} was added.");
    }

    public function edit($id)
    {
        $variation = Variation::with('options', 'categories')->findOrFail($id);

        return view('variations.edit', [
            'variation' => $variation,
            'categories' => $this->categories(),
            'optionUse' => $variation->productCountsByOption(),
            'products' => $variation->productsUsing(),
        ]);
    }

    public function update(VariationRequest $request, $id)
    {
        $variation = Variation::with('options', 'categories')->findOrFail($id);
        $options = $request->validated('options');
        $categoryIds = collect($request->validated('categories'))->map(fn ($id) => (int) $id);

        // Refuse anything that would take a size or grade away from a product that sells in it.
        $removed = $variation->options->pluck('id')->diff(collect($options)->pluck('id')->filter()->map(fn ($id) => (int) $id));
        $errors = [];

        foreach ($removed as $optionId) {
            $users = $variation->productsUsing([$optionId]);
            if ($users->isNotEmpty()) {
                $name = $variation->options->firstWhere('id', $optionId)->name;
                $errors['options'][] = "{$name} cannot be removed: {$this->describe($users)} ".($users->count() === 1 ? 'is' : 'are')
                    .' sold in it. Untick it on '.($users->count() === 1 ? 'that product' : 'those products').' first.';
            }
        }

        $unlinked = $variation->categories->pluck('id')->diff($categoryIds);
        if ($unlinked->isNotEmpty()) {
            $stuck = $variation->productsUsing()->whereIn('category_id', $unlinked->all());
            if ($stuck->isNotEmpty()) {
                $names = Category::whereIn('id', $stuck->pluck('category_id')->unique())->orderBy('name')->pluck('name')->join(', ', ' and ');
                $errors['categories'][] = "{$names} must stay linked: {$this->describe($stuck)} ".($stuck->count() === 1 ? 'is' : 'are')." sold in {$variation->name} options.";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($request, $variation, $options, $removed) {
            $variation->update([
                'name' => $request->validated('name'),
                'description' => $request->validated('description'),
                'is_active' => $request->boolean('is_active'),
            ]);

            $variation->categories()->sync($request->validated('categories'));
            // One by one, so the model's own clean-up runs. None of these is used by a product, as checked above.
            VariationOption::whereIn('id', $removed)->get()->each->delete();
            $this->saveOptions($variation, $options);
            $this->log($variation, 'updated', "Variation '{$variation->name}' updated.");
        });

        return redirect()->route('variations')->with('success', "{$variation->name} was saved.");
    }

    public function statusUpdate($id)
    {
        $variation = Variation::findOrFail($id);
        $variation->update(['is_active' => ! $variation->is_active]);
        $this->log($variation, 'status updated', "Variation '{$variation->name}' ".($variation->is_active ? 'switched on.' : 'switched off.'));

        return back()->with('success', $variation->is_active
            ? "{$variation->name} is offered on the product form again."
            : "{$variation->name} is no longer offered for new products. Products already sold in it keep it.");
    }

    public function destroy($id)
    {
        $variation = Variation::with('options')->findOrFail($id);

        $users = $variation->productsUsing();
        if ($users->isNotEmpty()) {
            return redirect()->route('variations')
                ->with('danger', "{$variation->name} cannot be deleted: {$this->describe($users)} ".($users->count() === 1 ? 'is' : 'are').' sold in its options. Switch it off instead.');
        }

        $name = $variation->name;
        DB::transaction(function () use ($variation) {
            $variation->options->each->delete();
            $variation->categories()->detach();
            $this->log($variation, 'deleted', "Variation '{$variation->name}' deleted.");
            $variation->delete();
        });

        return redirect()->route('variations')->with('success', "{$name} was deleted.");
    }

    /**
     * Renames options in place, so products keep them, adds new ones, and saves the order shown.
     */
    private function saveOptions(Variation $variation, array $options): void
    {
        foreach (array_values($options) as $index => $option) {
            $values = [
                'name' => $option['name'],
                'color_code' => $option['color_code'] ?? null,
                'position' => $index + 1,
            ];

            $option['id']
                ? VariationOption::where('variation_id', $variation->id)->whereKey($option['id'])->update($values)
                : $variation->options()->create($values);
        }
    }

    /**
     * How many products sell in each group, without loading them.
     */
    private function productCountQuery()
    {
        return ProductVariant::query()
            ->join('product_variant_options', 'product_variant_options.product_variant_id', '=', 'product_variants.id')
            ->join('variation_options', 'variation_options.id', '=', 'product_variant_options.variation_option_id')
            ->whereColumn('variation_options.variation_id', 'variations.id')
            ->selectRaw('COUNT(DISTINCT product_variants.product_id)');
    }

    private function categories(): Collection
    {
        return Category::orderBy('name')->get(['id', 'name', 'is_active']);
    }

    /**
     * "Cinnamon", "Cinnamon and Cloves", or "Cinnamon, Cloves and 3 other products".
     */
    private function describe(Collection $products): string
    {
        $names = $products->pluck('name');

        return $names->count() <= 3
            ? $names->join(', ', ' and ')
            : $names->take(2)->join(', ').' and '.($names->count() - 2).' other products';
    }

    private function log(Variation $variation, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model' => 'Variation',
            'model_id' => $variation->id,
            'description' => $description,
        ]);
    }
}
