<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('categories') && ! Schema::hasColumn('categories', 'icon_class')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->string('icon_class', 80)->nullable()->after('icon');
            });
        }

        if (! Schema::hasTable('storefront_promos')) {
            Schema::create('storefront_promos', function (Blueprint $table) {
                $table->id();
                $table->string('slot_key', 80)->unique();
                $table->string('group', 40)->index(); // hero_side, hero_slide, small_banner, popular_side, big_banner, mega_menu
                $table->string('label', 120);
                $table->string('badge_text', 80)->nullable();
                $table->string('title', 160)->nullable();
                $table->string('highlight_text', 80)->nullable();
                $table->string('subtitle', 255)->nullable();
                $table->string('button_text', 60)->nullable();
                $table->string('link_url', 255)->nullable();
                $table->string('image', 255)->nullable();
                $table->string('default_image', 255)->nullable();
                $table->unsignedSmallInteger('recommended_width')->default(800);
                $table->unsignedSmallInteger('recommended_height')->default(400);
                $table->unsignedSmallInteger('min_width')->default(300);
                $table->unsignedSmallInteger('min_height')->default(200);
                $table->unsignedSmallInteger('max_width')->default(2560);
                $table->unsignedSmallInteger('max_height')->default(2000);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            $now = now();
            DB::table('storefront_promos')->insert([
                [
                    'slot_key' => 'hero_side',
                    'group' => 'hero_side',
                    'label' => 'Hero Left Side Banner',
                    'badge_text' => 'Everyday Luxury',
                    'title' => 'Special Gift Boxes For Her',
                    'highlight_text' => null,
                    'subtitle' => null,
                    'button_text' => 'Shop Now',
                    'link_url' => '/search',
                    'image' => null,
                    'default_image' => 'assets/gifoy/img/banner/hs-1-banner.jpg',
                    'recommended_width' => 400,
                    'recommended_height' => 520,
                    'min_width' => 280,
                    'min_height' => 320,
                    'max_width' => 2000,
                    'max_height' => 2400,
                    'is_active' => true,
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'slot_key' => 'hero_slide_1',
                    'group' => 'hero_slide',
                    'label' => 'Hero Main Slide 1',
                    'badge_text' => 'CelouraOnline Gift Boutique',
                    'title' => 'Choose Perfect Gifts & Fancy Items',
                    'highlight_text' => 'Gifts',
                    'subtitle' => 'Curated luxury gift boxes, elegant jewelry, and women\'s everyday accessories delivered across Sri Lanka.',
                    'button_text' => 'Shop Now',
                    'link_url' => '/search',
                    'image' => null,
                    'default_image' => 'assets/gifoy/img/hero/slider-1.jpg',
                    'recommended_width' => 1200,
                    'recommended_height' => 520,
                    'min_width' => 700,
                    'min_height' => 300,
                    'max_width' => 2560,
                    'max_height' => 1600,
                    'is_active' => true,
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'slot_key' => 'hero_slide_2',
                    'group' => 'hero_slide',
                    'label' => 'Hero Main Slide 2',
                    'badge_text' => 'Beauty • Style • Luxury',
                    'title' => 'Trending Women\'s Fancy Collection',
                    'highlight_text' => 'Fancy',
                    'subtitle' => 'Discover handbags, jewelry, fragrances, and thoughtful gift sets handpicked to make her shine.',
                    'button_text' => 'Explore Collection',
                    'link_url' => '/categories/list',
                    'image' => null,
                    'default_image' => 'assets/gifoy/img/hero/slider-2.jpg',
                    'recommended_width' => 1200,
                    'recommended_height' => 520,
                    'min_width' => 700,
                    'min_height' => 300,
                    'max_width' => 2560,
                    'max_height' => 1600,
                    'is_active' => true,
                    'sort_order' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'slot_key' => 'hero_slide_3',
                    'group' => 'hero_slide',
                    'label' => 'Hero Main Slide 3',
                    'badge_text' => 'Hot Deals & Combos',
                    'title' => 'Unforgettable Occasion Gift Sets',
                    'highlight_text' => 'Occasion',
                    'subtitle' => 'Birthdays, anniversaries, and surprises wrapped with care at CelouraOnline.',
                    'button_text' => 'View Deals',
                    'link_url' => '/search?deals=1',
                    'image' => null,
                    'default_image' => 'assets/gifoy/img/hero/slider-3.jpg',
                    'recommended_width' => 1200,
                    'recommended_height' => 520,
                    'min_width' => 700,
                    'min_height' => 300,
                    'max_width' => 2560,
                    'max_height' => 1600,
                    'is_active' => true,
                    'sort_order' => 3,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'slot_key' => 'small_banner_1',
                    'group' => 'small_banner',
                    'label' => 'Promo Card 1 (Left)',
                    'badge_text' => 'GIFT BOX',
                    'title' => 'Awesome Gift Box Collections',
                    'highlight_text' => null,
                    'subtitle' => null,
                    'button_text' => 'Shop Now',
                    'link_url' => '/search',
                    'image' => null,
                    'default_image' => 'assets/gifoy/img/banner/mini-banner-1.jpg',
                    'recommended_width' => 600,
                    'recommended_height' => 320,
                    'min_width' => 360,
                    'min_height' => 180,
                    'max_width' => 1800,
                    'max_height' => 1200,
                    'is_active' => true,
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'slot_key' => 'small_banner_2',
                    'group' => 'small_banner',
                    'label' => 'Promo Card 2 (Center)',
                    'badge_text' => 'OCCASION GIFT',
                    'title' => 'Best Occasion Gift Collections',
                    'highlight_text' => null,
                    'subtitle' => null,
                    'button_text' => 'Discover Now',
                    'link_url' => '/categories/list',
                    'image' => null,
                    'default_image' => 'assets/gifoy/img/banner/mini-banner-2.jpg',
                    'recommended_width' => 600,
                    'recommended_height' => 320,
                    'min_width' => 360,
                    'min_height' => 180,
                    'max_width' => 1800,
                    'max_height' => 1200,
                    'is_active' => true,
                    'sort_order' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'slot_key' => 'small_banner_3',
                    'group' => 'small_banner',
                    'label' => 'Promo Card 3 (Right)',
                    'badge_text' => 'HOT SALE',
                    'title' => 'Combo Gift Sets Up To 50% Off',
                    'highlight_text' => '50%',
                    'subtitle' => null,
                    'button_text' => 'Discover Now',
                    'link_url' => '/search?deals=1',
                    'image' => null,
                    'default_image' => 'assets/gifoy/img/banner/mini-banner-3.jpg',
                    'recommended_width' => 600,
                    'recommended_height' => 320,
                    'min_width' => 360,
                    'min_height' => 180,
                    'max_width' => 1800,
                    'max_height' => 1200,
                    'is_active' => true,
                    'sort_order' => 3,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'slot_key' => 'popular_side',
                    'group' => 'popular_side',
                    'label' => 'Popular Items Side Banner',
                    'badge_text' => 'WOMEN\'S LUXURY',
                    'title' => 'You Deserve To Shine',
                    'highlight_text' => null,
                    'subtitle' => 'Explore curated fancy items & accessories.',
                    'button_text' => 'Shop Now',
                    'link_url' => '/search',
                    'image' => null,
                    'default_image' => 'assets/gifoy/img/banner/side-banner.jpg',
                    'recommended_width' => 400,
                    'recommended_height' => 560,
                    'min_width' => 260,
                    'min_height' => 340,
                    'max_width' => 1600,
                    'max_height' => 2200,
                    'is_active' => true,
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'slot_key' => 'big_banner',
                    'group' => 'big_banner',
                    'label' => 'Mid-Page Wide Promo Banner',
                    'badge_text' => 'MEGA COLLECTIONS',
                    'title' => 'Huge Sale Up To 40% Off',
                    'highlight_text' => '40%',
                    'subtitle' => 'Shop exclusive gifts, jewelry, handbags, and women\'s fancy accessories at CelouraOnline.',
                    'button_text' => 'Shop Now',
                    'link_url' => '/search?deals=1',
                    'image' => null,
                    'default_image' => 'assets/gifoy/img/banner/big-banner.jpg',
                    'recommended_width' => 1400,
                    'recommended_height' => 420,
                    'min_width' => 800,
                    'min_height' => 240,
                    'max_width' => 2560,
                    'max_height' => 1400,
                    'is_active' => true,
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'slot_key' => 'mega_menu_banner',
                    'group' => 'mega_menu',
                    'label' => 'Header Categories Dropdown Banner',
                    'badge_text' => 'FEATURED',
                    'title' => 'Celoura Gift Picks',
                    'highlight_text' => null,
                    'subtitle' => null,
                    'button_text' => 'Explore',
                    'link_url' => '/search',
                    'image' => null,
                    'default_image' => 'assets/gifoy/img/banner/mega-menu-banner.jpg',
                    'recommended_width' => 400,
                    'recommended_height' => 450,
                    'min_width' => 240,
                    'min_height' => 240,
                    'max_width' => 1400,
                    'max_height' => 1600,
                    'is_active' => true,
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if (Schema::hasTable('system_plans')) {
            $plans = DB::table('system_plans')->get();
            foreach ($plans as $plan) {
                $flags = json_decode((string) $plan->feature_flags, true);
                if (! is_array($flags)) {
                    $flags = [];
                }
                if (! array_key_exists('storefront_promos', $flags)) {
                    $flags['storefront_promos'] = true;
                    DB::table('system_plans')->where('id', $plan->id)->update([
                        'feature_flags' => json_encode($flags),
                    ]);
                }
            }
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $permNames = [
                'storefront_promo_management',
                'view_storefront_promo_management',
                'create_storefront_promo_management',
                'update_storefront_promo_management',
                'delete_storefront_promo_management',
            ];

            $perms = [];
            foreach ($permNames as $perm) {
                $perms[] = Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            }

            $roles = Role::where('guard_name', 'web')->get();
            foreach ($roles as $role) {
                if ($role->name === 'superadmin' || $role->name === 'admin') {
                    $role->givePermissionTo($perms);
                }
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_promos');

        if (Schema::hasTable('categories') && Schema::hasColumn('categories', 'icon_class')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropColumn('icon_class');
            });
        }
    }
};
