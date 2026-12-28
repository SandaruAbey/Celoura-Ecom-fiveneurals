<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Support\CsvExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $status = in_array($request->query('status'), ['active', 'hidden'], true) ? $request->query('status') : '';

        $categories = Category::withCount('products')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%");
            }))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('categories.index', [
            'categories' => $categories,
            'search' => $search,
            'status' => $status,
            'total' => Category::count(),
            'hidden' => Category::where('is_active', false)->count(),
        ]);
    }

    public function export(Request $request)
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $status = in_array($request->query('status'), ['active', 'hidden'], true) ? $request->query('status') : '';

        $categories = Category::withCount('products')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%");
            }))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->get();

        $rows = $categories->map(fn (Category $c) => [
            $c->id,
            $c->name,
            $c->slug,
            (int) $c->products_count,
            $c->is_active ? 'Visible' : 'Hidden',
            $c->created_at?->format('Y-m-d') ?? '',
        ]);

        return CsvExporter::download(
            'categories-' . now()->format('Y-m-d') . '.csv',
            ['ID', 'Name', 'Slug', 'Products', 'Status', 'Created'],
            $rows
        );
    }

    public function create()
    {
        return view('categories.create');
    }

    public function store(CategoryRequest $request)
    {
        $category = DB::transaction(function () use ($request) {
            $category = Category::create([
                'name' => $request->validated('name'),
                'slug' => $request->validated('slug'),
                'description' => $request->validated('description'),
                'icon' => $this->storeIcon($request),
                'icon_class' => $request->validated('icon_class') ?: null,
                'is_active' => $request->boolean('is_active'),
                'created_by' => Auth::id(),
            ]);

            $this->log($category, 'created', "Category '{$category->name}' created.");

            return $category;
        });

        return redirect()->route('categories')->with('success', "{$category->name} was added.");
    }

    public function edit($id)
    {
        return view('categories.edit', ['category' => $this->findManageable($id)]);
    }

    public function update(CategoryRequest $request, $id)
    {
        $category = $this->findManageable($id);
        $oldIcon = $category->icon;
        $newIcon = $this->storeIcon($request);

        DB::transaction(function () use ($request, $category, $newIcon) {
            $category->fill([
                'name' => $request->validated('name'),
                'slug' => $request->validated('slug'),
                'description' => $request->validated('description'),
                'icon_class' => $request->validated('icon_class') ?: null,
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($newIcon) {
                $category->icon = $newIcon;
            } elseif ($request->boolean('remove_icon')) {
                $category->icon = null;
            }

            $category->save();

            $this->log($category, 'updated', "Category '{$category->name}' updated.");
        });

        if ($oldIcon && $oldIcon !== $category->icon) {
            Storage::disk('public')->delete('icons/'.$oldIcon);
        }

        return redirect()->route('categories')->with('success', "{$category->name} was saved.");
    }

    public function destroy($id)
    {
        $category = $this->findManageable($id);

        // Products are removed with their category by the database, along with their reviews and photos.
        $products = $category->products()->count();
        if ($products > 0) {
            return redirect()->route('categories')
                ->with('danger', "{$category->name} still has {$products} ".str('product')->plural($products).'. Move them first, or hide the category.');
        }

        $name = $category->name;
        $icon = $category->icon;

        DB::transaction(function () use ($category, $name) {
            $category->variations()->detach();
            $category->delete();

            $this->log($category, 'deleted', "Category '{$name}' deleted.");
        });

        if ($icon) {
            Storage::disk('public')->delete('icons/'.$icon);
        }

        return redirect()->route('categories')->with('success', "{$name} was deleted.");
    }

    public function statusUpdate($id)
    {
        $category = $this->findManageable($id);

        DB::transaction(function () use ($category) {
            $category->is_active = ! $category->is_active;
            $category->save();

            $this->log($category, 'status updated', "Category '{$category->name}' is now ".($category->is_active ? 'active' : 'hidden').'.');
        });

        return back()->with('success', $category->is_active
            ? "{$category->name} is now on the store."
            : "{$category->name} is now hidden from the store.");
    }

    private function findManageable($id): Category
    {
        $category = Category::findOrFail($id);

        abort_unless($category->canBeManagedBy(Auth::user()), 403, 'You can only change categories you added.');

        return $category;
    }

    /**
     * Saved under a generated name, so a file name from someone's computer never reaches the site.
     */
    private function storeIcon(CategoryRequest $request): ?string
    {
        return $request->hasFile('icon') ? basename($request->file('icon')->store('icons', 'public')) : null;
    }

    private function log(Category $category, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model' => 'Category',
            'model_id' => $category->id,
            'description' => $description,
        ]);
    }
}
