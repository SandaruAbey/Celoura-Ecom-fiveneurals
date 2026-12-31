<?php

namespace App\Support;

class CategoryIcons
{
    /**
     * Full curated FontAwesome 6.5 Free Solid icon pack organized by store department.
     *
     * @return array<string, array<string, string>>
     */
    public static function grouped(): array
    {
        return [
            'Gifts & Occasions' => [
                'fa-solid fa-gift' => 'Gift Box',
                'fa-solid fa-gifts' => 'Gift Sets & Combos',
                'fa-solid fa-box-open' => 'Surprise Boxes',
                'fa-solid fa-ribbon' => 'Ribbons & Bows',
                'fa-solid fa-heart' => 'Love & Romantic',
                'fa-solid fa-hands-holding-heart' => 'Thoughtful Gifts',
                'fa-solid fa-cake-candles' => 'Birthday & Cakes',
                'fa-solid fa-champagne-glasses' => 'Party & Celebration',
                'fa-solid fa-wand-magic-sparkles' => 'Magic & Fancy',
                'fa-solid fa-wand-sparkles' => 'Sparkle & Festive',
                'fa-solid fa-star' => 'Bestsellers & Stars',
                'fa-solid fa-award' => 'Awards & Keepsakes',
                'fa-solid fa-trophy' => 'Trophies & Prizes',
                'fa-solid fa-medal' => 'Medals & Honors',
                'fa-solid fa-envelope-open-text' => 'Greeting Cards',
                'fa-solid fa-bell' => 'Festive Bells',
                'fa-solid fa-calendar-days' => 'Occasions & Events',
                'fa-solid fa-fire-flame-curved' => 'Scented Candles',
                'fa-solid fa-burst' => 'Special Surprises',
                'fa-solid fa-clover' => 'Lucky Charms',
            ],
            'Beauty & Personal Care' => [
                'fa-solid fa-spa' => 'Skincare & Spa',
                'fa-solid fa-spray-can-sparkles' => 'Perfumes & Fragrances',
                'fa-solid fa-pump-soap' => 'Lotions & Washes',
                'fa-solid fa-soap' => 'Soaps & Bath Bars',
                'fa-solid fa-hand-sparkles' => 'Hand & Nail Care',
                'fa-solid fa-brush' => 'Makeup Brushes',
                'fa-solid fa-eye' => 'Eye Makeup',
                'fa-solid fa-face-smile' => 'Face Care',
                'fa-solid fa-droplet' => 'Serums & Oils',
                'fa-solid fa-leaf' => 'Herbal & Natural',
                'fa-solid fa-seedling' => 'Organic & Botanical',
                'fa-solid fa-sun' => 'Sun Care',
                'fa-solid fa-moon' => 'Night Care',
                'fa-solid fa-bath' => 'Bath & Body',
                'fa-solid fa-shower' => 'Shower Essentials',
                'fa-solid fa-heart-pulse' => 'Wellness & Health',
                'fa-solid fa-kit-medical' => 'Personal First Aid',
                'fa-solid fa-pills' => 'Vitamins & Supplements',
                'fa-solid fa-wind' => 'Hair Dryers & Styling',
                'fa-solid fa-feather' => 'Soft & Sensitive Care',
            ],
            'Fashion & Jewelry' => [
                'fa-solid fa-gem' => 'Jewelry & Gems',
                'fa-solid fa-crown' => 'Luxury & Tiaras',
                'fa-solid fa-ring' => 'Rings & Bridal',
                'fa-solid fa-diamond' => 'Diamonds & Fine Jewelry',
                'fa-solid fa-clock' => 'Watches',
                'fa-solid fa-bag-shopping' => 'Handbags & Totes',
                'fa-solid fa-shirt' => 'Clothing & Apparel',
                'fa-solid fa-person-dress' => 'Women\'s Dresses',
                'fa-solid fa-user-tie' => 'Men\'s Formalwear',
                'fa-solid fa-vest' => 'Jackets & Wraps',
                'fa-solid fa-vest-patches' => 'Casual Wear',
                'fa-solid fa-socks' => 'Socks & Hosiery',
                'fa-solid fa-shoe-prints' => 'Footwear & Heels',
                'fa-solid fa-glasses' => 'Sunglasses & Eyewear',
                'fa-solid fa-hat-cowboy' => 'Hats & Headwear',
                'fa-solid fa-hat-wizard' => 'Costume & Party Hats',
                'fa-solid fa-umbrella' => 'Umbrellas & Rainwear',
                'fa-solid fa-wallet' => 'Wallets & Purses',
                'fa-solid fa-briefcase' => 'Work & Office Bags',
                'fa-solid fa-suitcase' => 'Travel Luggage',
                'fa-solid fa-suitcase-rolling' => 'Trolley & Travel Bags',
                'fa-solid fa-feather-pointed' => 'Scarves & Shawls',
                'fa-solid fa-scissors' => 'Tailoring & Accessories',
                'fa-solid fa-infinity' => 'Bracelets & Chains',
            ],
            'Home & Living' => [
                'fa-solid fa-house' => 'Home & Living',
                'fa-solid fa-couch' => 'Living Room & Sofa',
                'fa-solid fa-bed' => 'Bedroom & Bedding',
                'fa-solid fa-chair' => 'Furniture & Chairs',
                'fa-solid fa-lightbulb' => 'Lamps & Lighting',
                'fa-solid fa-fan' => 'Fans & Cooling',
                'fa-solid fa-rug' => 'Rugs & Mats',
                'fa-solid fa-sink' => 'Bath & Basin',
                'fa-solid fa-broom' => 'Cleaning Supplies',
                'fa-solid fa-bucket' => 'Laundry & Storage',
                'fa-solid fa-box' => 'Organizers & Boxes',
                'fa-solid fa-boxes-stacked' => 'Storage Sets',
                'fa-solid fa-image' => 'Wall Art & Frames',
                'fa-solid fa-door-open' => 'Home Decor',
                'fa-solid fa-plug' => 'Home Appliances',
                'fa-solid fa-temperature-half' => 'Thermos & Climate',
                'fa-solid fa-wrench' => 'Tools & Hardware',
                'fa-solid fa-hammer' => 'DIY & Repair',
                'fa-solid fa-screwdriver-wrench' => 'Home Maintenance',
                'fa-solid fa-toolbox' => 'Tool Kits',
                'fa-solid fa-paint-roller' => 'Paint & Wall Decor',
                'fa-solid fa-key' => 'Keychains & Holders',
                'fa-solid fa-lock' => 'Home Security',
                'fa-solid fa-tree' => 'Garden & Outdoor',
            ],
            'Kitchen & Treats' => [
                'fa-solid fa-mug-hot' => 'Mugs & Hot Drinks',
                'fa-solid fa-mug-saucer' => 'Tea & Coffee Sets',
                'fa-solid fa-bottle-water' => 'Water Bottles & Tumblers',
                'fa-solid fa-wine-glass' => 'Glassware',
                'fa-solid fa-martini-glass-citrus' => 'Drinkware & Mocktails',
                'fa-solid fa-utensils' => 'Cutlery & Dining',
                'fa-solid fa-kitchen-set' => 'Cookware & Kitchen',
                'fa-solid fa-blender' => 'Kitchen Appliances',
                'fa-solid fa-bowl-food' => 'Serving Bowls',
                'fa-solid fa-bowl-rice' => 'Tableware',
                'fa-solid fa-jar' => 'Jars & Containers',
                'fa-solid fa-cookie' => 'Cookies & Biscuits',
                'fa-solid fa-cookie-bite' => 'Chocolates & Sweets',
                'fa-solid fa-candy-cane' => 'Candies & Confectionery',
                'fa-solid fa-ice-cream' => 'Desserts & Treats',
                'fa-solid fa-apple-whole' => 'Fresh & Organic',
                'fa-solid fa-lemon' => 'Citrus & Flavors',
                'fa-solid fa-pepper-hot' => 'Spices & Gourmet',
                'fa-solid fa-bread-slice' => 'Bakery & Snacks',
                'fa-solid fa-cheese' => 'Gourmet Hampers',
            ],
            'Electronics & Mobile' => [
                'fa-solid fa-mobile-screen-button' => 'Mobile Accessories',
                'fa-solid fa-mobile-screen' => 'Phone Cases & Covers',
                'fa-solid fa-tablet-screen-button' => 'Tablets & Covers',
                'fa-solid fa-laptop' => 'Laptops & Sleeves',
                'fa-solid fa-desktop' => 'Desktop & Monitors',
                'fa-solid fa-tv' => 'TV & Entertainment',
                'fa-solid fa-headphones' => 'Headphones & Earbuds',
                'fa-solid fa-headset' => 'Gaming Headsets',
                'fa-solid fa-microphone' => 'Microphones & Audio',
                'fa-solid fa-volume-high' => 'Bluetooth Speakers',
                'fa-solid fa-camera' => 'Cameras & Instant Print',
                'fa-solid fa-camera-retro' => 'Vintage Cameras',
                'fa-solid fa-video' => 'Action Cams & Ring Lights',
                'fa-solid fa-gamepad' => 'Gaming Accessories',
                'fa-solid fa-keyboard' => 'Keyboards & Desk Setup',
                'fa-solid fa-computer-mouse' => 'Mice & Pads',
                'fa-solid fa-battery-full' => 'Power Banks & Batteries',
                'fa-solid fa-bolt' => 'Fast Chargers & Cables',
                'fa-solid fa-charging-station' => 'Charging Docks',
                'fa-solid fa-wifi' => 'Smart Home & Wi-Fi',
                'fa-solid fa-microchip' => 'Tech Gadgets',
                'fa-solid fa-sd-card' => 'Memory & Storage',
                'fa-solid fa-print' => 'Mini Printers',
                'fa-solid fa-robot' => 'Smart Gadgets & Toys',
            ],
            'Stationery & Crafts' => [
                'fa-solid fa-pen-nib' => 'Fountain Pens & Ink',
                'fa-solid fa-pen-fancy' => 'Luxury Pens',
                'fa-solid fa-pen' => 'Stationery',
                'fa-solid fa-pencil' => 'Pencils & Sketching',
                'fa-solid fa-highlighter' => 'Highlighters & Markers',
                'fa-solid fa-paintbrush' => 'Art & Painting',
                'fa-solid fa-palette' => 'Craft & DIY Kits',
                'fa-solid fa-book' => 'Books & Journals',
                'fa-solid fa-book-open' => 'Diaries & Planners',
                'fa-solid fa-bookmark' => 'Bookmarks',
                'fa-solid fa-note-sticky' => 'Sticky Notes & Stickers',
                'fa-solid fa-clipboard' => 'Office & Desk Supplies',
                'fa-solid fa-folder' => 'Files & Organizers',
                'fa-solid fa-graduation-cap' => 'School & Student Gifts',
                'fa-solid fa-compass-drafting' => 'Geometry & Drafting',
                'fa-solid fa-calculator' => 'Calculators & Office',
                'fa-solid fa-stamp' => 'Custom Stamps & Seals',
                'fa-solid fa-paper-plane' => 'Paper Craft & Origami',
            ],
            'Kids, Toys & Hobbies' => [
                'fa-solid fa-baby' => 'Baby Essentials',
                'fa-solid fa-baby-carriage' => 'Baby Gifts & Gear',
                'fa-solid fa-puzzle-piece' => 'Puzzles & Educational',
                'fa-solid fa-dice' => 'Board Games',
                'fa-solid fa-chess' => 'Strategy Games',
                'fa-solid fa-chess-queen' => 'Collectibles',
                'fa-solid fa-rocket' => 'Kids Toys & Space',
                'fa-solid fa-car-side' => 'Toy Cars & Auto Accessories',
                'fa-solid fa-bicycle' => 'Cycling & Ride-Ons',
                'fa-solid fa-music' => 'Music Boxes & Audio',
                'fa-solid fa-guitar' => 'Musical Instruments',
                'fa-solid fa-record-vinyl' => 'Vinyl & Retro Gifts',
                'fa-solid fa-masks-theater' => 'Party & Costumes',
                'fa-solid fa-film' => 'Movie & Pop Culture',
                'fa-solid fa-ticket' => 'Gift Vouchers & Passes',
            ],
            'Sports, Travel & Pets' => [
                'fa-solid fa-dumbbell' => 'Fitness & Gym',
                'fa-solid fa-person-running' => 'Activewear & Running',
                'fa-solid fa-person-biking' => 'Cycling Gear',
                'fa-solid fa-person-swimming' => 'Swim & Beach',
                'fa-solid fa-basketball' => 'Sports Gear',
                'fa-solid fa-futbol' => 'Outdoor Sports',
                'fa-solid fa-stopwatch' => 'Fitness Trackers',
                'fa-solid fa-plane' => 'Travel Accessories',
                'fa-solid fa-compass' => 'Adventure & Outdoor',
                'fa-solid fa-campground' => 'Camping & Picnic',
                'fa-solid fa-mountain' => 'Hiking & Trekking',
                'fa-solid fa-binoculars' => 'Sightseeing & Travel',
                'fa-solid fa-globe' => 'World & Souvenirs',
                'fa-solid fa-paw' => 'Pet Supplies',
                'fa-solid fa-dog' => 'Dog Accessories',
                'fa-solid fa-cat' => 'Cat Accessories',
                'fa-solid fa-dove' => 'Bird & Nature',
            ],
            'Store & Promotions' => [
                'fa-solid fa-tags' => 'Hot Deals & Bundles',
                'fa-solid fa-tag' => 'Special Offers',
                'fa-solid fa-percent' => 'Discounts & Clearance',
                'fa-solid fa-fire' => 'Trending Now',
                'fa-solid fa-bolt-lightning' => 'Flash Sales',
                'fa-solid fa-store' => 'Store Exclusives',
                'fa-solid fa-basket-shopping' => 'Gift Baskets',
                'fa-solid fa-cart-shopping' => 'Everyday Essentials',
                'fa-solid fa-truck-fast' => 'Express Delivery',
                'fa-solid fa-shield-halved' => 'Verified Quality',
                'fa-solid fa-thumbs-up' => 'Customer Favorites',
                'fa-solid fa-cube' => 'Mystery Boxes',
                'fa-solid fa-cubes' => 'Combo Packs',
                'fa-solid fa-layer-group' => 'Collections',
                'fa-solid fa-credit-card' => 'Gift Cards',
                'fa-solid fa-coins' => 'Budget Finds',
            ],
        ];
    }

    /**
     * Flat associative array of icon class => label across all departments.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        $flat = [];
        foreach (static::grouped() as $icons) {
            foreach ($icons as $class => $label) {
                $flat[$class] = $label;
            }
        }

        return $flat;
    }

    public static function isValid(?string $class): bool
    {
        if ($class === null || trim($class) === '') {
            return false;
        }

        return array_key_exists($class, static::all())
            || (bool) preg_match('/^fa-(solid|regular|brands)\s+fa-[a-z0-9-]+$/', $class);
    }

    public static function fallbackForIndex(int $index): string
    {
        $keys = array_keys(static::all());

        return $keys[$index % count($keys)];
    }
}
