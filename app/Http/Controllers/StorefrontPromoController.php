<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\StorefrontPromo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class StorefrontPromoController extends Controller
{
    public function index(): View
    {
        $slides = StorefrontPromo::where('group', 'hero_slide')->orderBy('sort_order')->orderBy('id')
            ->paginate(6, ['*'], 'slides_page')->withQueryString();
        $promos = StorefrontPromo::where('group', '!=', 'hero_slide')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('group');

        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return view('storefront_promos.index', [
            'promosByGroup' => $promos,
            'heroSlides' => $slides,
            'groups' => StorefrontPromo::GROUPS,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'badge_text' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:160'],
            'highlight_text' => ['nullable', 'string', 'max:80'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'button_text' => ['nullable', 'string', 'max:60'],
            'link_url' => ['nullable', 'string', 'max:255'],
            'image' => [
                'required',
                'image',
                'mimes:jpeg,png,jpg,webp',
                'max:4096',
                'dimensions:min_width=700,min_height=300,max_width=2560,max_height=1600',
            ],
        ], [
            'image.dimensions' => 'Hero slide image must be between 700×300 px and 2560×1600 px (recommended: 1200×520 px).',
            'image.max' => 'Image size cannot exceed 4 MB.',
        ]);

        $filename = $this->storeImage($request);
        $nextOrder = (int) StorefrontPromo::where('group', 'hero_slide')->max('sort_order') + 1;

        $promo = StorefrontPromo::create([
            'slot_key' => 'hero_slide_custom_' . time(),
            'group' => 'hero_slide',
            'label' => trim($validated['label']),
            'badge_text' => $validated['badge_text'] ?? null,
            'title' => $validated['title'],
            'highlight_text' => $validated['highlight_text'] ?? null,
            'subtitle' => $validated['subtitle'] ?? null,
            'button_text' => $validated['button_text'] ?: 'Shop Now',
            'link_url' => $validated['link_url'] ?: '/search',
            'image' => $filename,
            'default_image' => 'assets/gifoy/img/hero/slider-1.jpg',
            'recommended_width' => 1200,
            'recommended_height' => 520,
            'min_width' => 700,
            'min_height' => 300,
            'max_width' => 2560,
            'max_height' => 1600,
            'is_active' => true,
            'sort_order' => $nextOrder,
            'updated_by' => Auth::id(),
        ]);

        $this->log($promo, 'created', "Added storefront hero slide '{$promo->label}'.");

        return redirect()->route('storefront-promos.index')
            ->with('success', "Hero slide \"{$promo->label}\" added.");
    }

    public function update(Request $request, StorefrontPromo $storefrontPromo): RedirectResponse
    {
        $minW = $storefrontPromo->min_width;
        $minH = $storefrontPromo->min_height;
        $maxW = $storefrontPromo->max_width;
        $maxH = $storefrontPromo->max_height;
        $recW = $storefrontPromo->recommended_width;
        $recH = $storefrontPromo->recommended_height;

        $validated = $request->validate([
            'badge_text' => ['nullable', 'string', 'max:80'],
            'title' => ['nullable', 'string', 'max:160'],
            'highlight_text' => ['nullable', 'string', 'max:80'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'button_text' => ['nullable', 'string', 'max:60'],
            'link_url' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'reset_image' => ['nullable', 'boolean'],
            'image' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,webp',
                'max:4096',
                "dimensions:min_width={$minW},min_height={$minH},max_width={$maxW},max_height={$maxH}",
            ],
        ], [
            'image.dimensions' => "Image for \"{$storefrontPromo->label}\" must be between {$minW}×{$minH} px and {$maxW}×{$maxH} px (recommended: {$recW}×{$recH} px).",
            'image.max' => 'Image size cannot exceed 4 MB.',
        ]);

        $oldImage = $storefrontPromo->image;
        $newImage = $this->storeImage($request);

        $storefrontPromo->fill([
            'badge_text' => $validated['badge_text'] ?? null,
            'title' => $validated['title'] ?? null,
            'highlight_text' => $validated['highlight_text'] ?? null,
            'subtitle' => $validated['subtitle'] ?? null,
            'button_text' => $validated['button_text'] ?? null,
            'link_url' => $validated['link_url'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'updated_by' => Auth::id(),
        ]);

        if ($newImage) {
            $storefrontPromo->image = $newImage;
        } elseif ($request->boolean('reset_image')) {
            $storefrontPromo->image = null;
        }

        $storefrontPromo->save();

        if (($newImage || $request->boolean('reset_image')) && $oldImage) {
            Storage::disk('public')->delete('promos/' . $oldImage);
        }

        $this->log($storefrontPromo, 'updated', "Updated storefront promo '{$storefrontPromo->label}'.");

        return redirect()->route('storefront-promos.index')
            ->with('success', "\"{$storefrontPromo->label}\" saved.");
    }

    public function statusUpdate(StorefrontPromo $storefrontPromo): RedirectResponse
    {
        $storefrontPromo->update([
            'is_active' => ! $storefrontPromo->is_active,
            'updated_by' => Auth::id(),
        ]);

        $state = $storefrontPromo->is_active ? 'enabled' : 'hidden';
        $this->log($storefrontPromo, 'status updated', "Storefront promo '{$storefrontPromo->label}' {$state}.");

        return back()->with('success', "\"{$storefrontPromo->label}\" {$state}.");
    }

    public function destroy(StorefrontPromo $storefrontPromo): RedirectResponse
    {
        if (! $storefrontPromo->isCustomSlide()) {
            return redirect()->route('storefront-promos.index')
                ->with('danger', 'Core promo slots cannot be deleted. You can disable or edit them instead.');
        }

        $label = $storefrontPromo->label;
        if ($storefrontPromo->image) {
            Storage::disk('public')->delete('promos/' . $storefrontPromo->image);
        }

        $this->log($storefrontPromo, 'deleted', "Deleted custom hero slide '{$label}'.");
        $storefrontPromo->delete();

        return redirect()->route('storefront-promos.index')
            ->with('success', "Slide \"{$label}\" deleted.");
    }

    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $file = $request->file('image');
        $name = 'promo_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->storeAs('promos', $name, 'public');

        return $name;
    }

    private function log(StorefrontPromo $promo, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model' => 'StorefrontPromo',
            'model_id' => $promo->id,
            'description' => $description,
        ]);
    }
}
