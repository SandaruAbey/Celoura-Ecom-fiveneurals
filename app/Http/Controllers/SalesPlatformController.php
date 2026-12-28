<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\SalesPlatform;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SalesPlatformController extends Controller
{
    public function index(): View
    {
        $platforms = SalesPlatform::query()
            ->withCount('externalSales')
            ->withSum('externalSales', 'quantity')
            ->withSum('externalSales', 'total_amount')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('sales_platforms.index', [
            'platforms' => $platforms,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $platform = SalesPlatform::create([
            'name' => trim($validated['name']),
            'slug' => SalesPlatform::uniqueSlug($validated['name']),
            'color' => $validated['color'] ?? '#2563EB',
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'created_by' => Auth::id(),
        ]);

        $this->log($platform, 'created', "Sales platform {$platform->name} created.");

        return redirect()->route('sales-platforms.index')
            ->with('success', "Platform \"{$platform->name}\" added.");
    }

    public function update(Request $request, SalesPlatform $salesPlatform): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $salesPlatform->update([
            'name' => trim($validated['name']),
            'slug' => SalesPlatform::uniqueSlug($validated['name'], $salesPlatform->id),
            'color' => $validated['color'] ?? $salesPlatform->color,
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->log($salesPlatform, 'updated', "Sales platform {$salesPlatform->name} updated.");

        return redirect()->route('sales-platforms.index')
            ->with('success', "Platform \"{$salesPlatform->name}\" updated.");
    }

    public function statusUpdate(SalesPlatform $salesPlatform): RedirectResponse
    {
        $salesPlatform->update(['is_active' => ! $salesPlatform->is_active]);

        $state = $salesPlatform->is_active ? 'enabled' : 'disabled';
        $this->log($salesPlatform, 'status updated', "Sales platform {$salesPlatform->name} {$state}.");

        return back()->with('success', "Platform \"{$salesPlatform->name}\" {$state}.");
    }

    public function destroy(SalesPlatform $salesPlatform): RedirectResponse
    {
        if ($salesPlatform->externalSales()->exists()) {
            return redirect()->route('sales-platforms.index')
                ->with('danger', "\"{$salesPlatform->name}\" has recorded sales and cannot be deleted. Disable it instead.");
        }

        $name = $salesPlatform->name;
        $this->log($salesPlatform, 'deleted', "Sales platform {$name} deleted.");
        $salesPlatform->delete();

        return redirect()->route('sales-platforms.index')
            ->with('success', "Platform \"{$name}\" deleted.");
    }

    private function log(SalesPlatform $platform, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model' => 'SalesPlatform',
            'model_id' => $platform->id,
            'description' => $description,
        ]);
    }
}
