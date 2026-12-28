<?php

namespace App\Support;

class CategoryIcons
{
    /**
     * Curated FontAwesome 6 Free icons tailored for Gift, Fancy, Beauty & Women's Fashion categories.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return [
            'fa-solid fa-gift' => 'Gift Box',
            'fa-solid fa-gifts' => 'Gift Sets & Combos',
            'fa-solid fa-gem' => 'Jewelry & Gems',
            'fa-solid fa-crown' => 'Luxury & Tiara',
            'fa-solid fa-bag-shopping' => 'Handbags & Totes',
            'fa-solid fa-heart' => 'Romantic & Love Gifts',
            'fa-solid fa-wand-magic-sparkles' => 'Beauty & Cosmetics',
            'fa-solid fa-ring' => 'Rings & Bridal',
            'fa-solid fa-clock' => 'Watches',
            'fa-solid fa-glasses' => 'Sunglasses & Eyewear',
            'fa-solid fa-shirt' => 'Women\'s Apparel',
            'fa-solid fa-spa' => 'Skincare & Spa',
            'fa-solid fa-star' => 'Fancy & Bestsellers',
            'fa-solid fa-ribbon' => 'Hair Accessories',
            'fa-solid fa-spray-can-sparkles' => 'Perfumes & Fragrances',
            'fa-solid fa-mug-hot' => 'Mugs & Drinkware',
            'fa-solid fa-cake-candles' => 'Birthday & Celebration',
            'fa-solid fa-house' => 'Home & Living Decor',
            'fa-solid fa-pen-nib' => 'Stationery & Journals',
            'fa-solid fa-camera' => 'Photo Frames & Keepsakes',
            'fa-solid fa-music' => 'Music Boxes & Audio',
            'fa-solid fa-champagne-glasses' => 'Occasion & Party',
            'fa-solid fa-box-open' => 'Surprise Boxes',
            'fa-solid fa-tags' => 'Hot Deals & Bundles',
            'fa-solid fa-palette' => 'Art & Craft Gifts',
            'fa-solid fa-feather' => 'Silk & Scarves',
            'fa-solid fa-fan' => 'Decorative & Fancy',
            'fa-solid fa-sun' => 'Summer & Resort',
            'fa-solid fa-leaf' => 'Botanical & Natural',
            'fa-solid fa-shoe-prints' => 'Footwear & Heels',
            'fa-solid fa-hat-cowboy' => 'Hats & Headwear',
            'fa-solid fa-vest' => 'Wraps & Fashion',
        ];
    }

    public static function isValid(?string $class): bool
    {
        return $class !== null && array_key_exists($class, static::all());
    }

    public static function fallbackForIndex(int $index): string
    {
        $keys = array_keys(static::all());

        return $keys[$index % count($keys)];
    }
}
