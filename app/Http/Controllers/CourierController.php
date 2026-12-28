<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Courier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CourierController extends Controller
{
    public function index(): View
    {
        $couriers = Courier::query()
            ->withCount('orders')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('couriers.index', [
            'couriers' => $couriers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tracking_url' => ['nullable', 'url', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $courier = Courier::create([
            'name' => trim($validated['name']),
            'tracking_url' => $validated['tracking_url'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->log($courier, 'created', "Courier '{$courier->name}' added.");

        return redirect()->route('couriers.index')->with('success', "Courier \"{$courier->name}\" added.");
    }

    public function update(Request $request, Courier $courier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tracking_url' => ['nullable', 'url', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $courier->update([
            'name' => trim($validated['name']),
            'tracking_url' => $validated['tracking_url'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->log($courier, 'updated', "Courier '{$courier->name}' updated.");

        return redirect()->route('couriers.index')->with('success', "Courier \"{$courier->name}\" updated.");
    }

    public function statusUpdate(Courier $courier): RedirectResponse
    {
        $courier->update(['is_active' => ! $courier->is_active]);
        $state = $courier->is_active ? 'enabled' : 'disabled';
        $this->log($courier, 'status updated', "Courier '{$courier->name}' {$state}.");

        return back()->with('success', "Courier \"{$courier->name}\" {$state}.");
    }

    public function destroy(Courier $courier): RedirectResponse
    {
        $name = $courier->name;
        $this->log($courier, 'deleted', "Courier '{$name}' deleted.");
        $courier->delete();

        return redirect()->route('couriers.index')->with('success', "Courier \"{$name}\" deleted.");
    }

    private function log(Courier $courier, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model' => 'Courier',
            'model_id' => $courier->id,
            'description' => $description,
        ]);
    }
}
