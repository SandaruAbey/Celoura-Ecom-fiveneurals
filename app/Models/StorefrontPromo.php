<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class StorefrontPromo extends Model
{
    public const GROUPS = [
        'hero_side' => 'Hero Left Side Banner',
        'hero_slide' => 'Hero Main Slider',
        'small_banner' => '3-Card Promo Row',
        'popular_side' => 'Popular Items Side Banner',
        'big_banner' => 'Mid-Page Wide Promo Banner',
        'mega_menu' => 'Header Mega Menu Banner',
    ];

    protected $fillable = [
        'slot_key',
        'group',
        'label',
        'badge_text',
        'title',
        'highlight_text',
        'subtitle',
        'button_text',
        'link_url',
        'image',
        'default_image',
        'recommended_width',
        'recommended_height',
        'min_width',
        'min_height',
        'max_width',
        'max_height',
        'is_active',
        'sort_order',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'recommended_width' => 'integer',
        'recommended_height' => 'integer',
        'min_width' => 'integer',
        'min_height' => 'integer',
        'max_width' => 'integer',
        'max_height' => 'integer',
        'sort_order' => 'integer',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function imageUrl(): string
    {
        if ($this->image && is_file(public_path('storage/promos/' . $this->image))) {
            return asset('storage/promos/' . $this->image);
        }

        if ($this->default_image) {
            return asset($this->default_image);
        }

        return asset('assets/gifoy/img/hero/slider-1.jpg');
    }

    public function dimensionsHint(): string
    {
        return "Recommended: {$this->recommended_width} × {$this->recommended_height} px (Allowed: {$this->min_width}×{$this->min_height} to {$this->max_width}×{$this->max_height} px, max 4 MB)";
    }

    public function isCustomSlide(): bool
    {
        return $this->group === 'hero_slide' && str_starts_with($this->slot_key, 'hero_slide_custom_');
    }

    /**
     * Safely renders the title with highlight_text wrapped in <span>.
     */
    public function renderedTitleHtml(): string
    {
        $escapedTitle = e((string) $this->title);
        $highlight = trim((string) $this->highlight_text);

        if ($highlight === '') {
            return $escapedTitle;
        }

        $escapedHighlight = e($highlight);

        return preg_replace(
            '/' . preg_quote($escapedHighlight, '/') . '/i',
            '<span>$0</span>',
            $escapedTitle,
            1
        ) ?: $escapedTitle;
    }

    public static function activeByGroup(): Collection
    {
        if (! Schema::hasTable('storefront_promos')) {
            return collect();
        }

        return static::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('group');
    }
}
