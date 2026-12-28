<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StorefrontPromo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class StorefrontRedesignAndPromosTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private User $admin;

    private User $limited;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        $adminRole = Role::findOrCreate('admin');
        $limitedRole = Role::findOrCreate('limited');

        foreach ([
            'category_management', 'view_category_management', 'create_category_management', 'update_category_management',
            'storefront_promo_management', 'view_storefront_promo_management', 'create_storefront_promo_management',
            'update_storefront_promo_management', 'delete_storefront_promo_management',
        ] as $perm) {
            $adminRole->givePermissionTo(Permission::findOrCreate($perm));
        }

        $this->admin = User::factory()->create(['email' => 'admin-promo@celoura.test']);
        $this->admin->assignRole($adminRole);

        $this->limited = User::factory()->create(['email' => 'limited@celoura.test']);
        $this->limited->assignRole($limitedRole);
    }

    public function test_category_icon_picker_saves_and_renders_on_storefront(): void
    {
        $this->actingAs($this->admin)
            ->post(route('categories.store'), [
                'name' => 'Luxury Jewelry',
                'slug' => 'luxury-jewelry',
                'icon_class' => 'fa-solid fa-gem',
                'is_active' => 1,
            ])
            ->assertRedirect(route('categories'));

        $category = Category::where('slug', 'luxury-jewelry')->firstOrFail();
        $this->assertSame('fa-solid fa-gem', $category->icon_class);

        $this->get('/')->assertOk()->assertSee('fa-solid fa-gem', false);
        $this->get(route('categories.frontend'))->assertOk()->assertSee('fa-solid fa-gem', false);
    }

    public function test_storefront_promos_are_permission_gated_and_validate_image_dimensions(): void
    {
        Storage::fake('public');

        $promo = StorefrontPromo::where('slot_key', 'small_banner_1')->firstOrFail();

        // Unauthorized user blocked
        $this->actingAs($this->limited)->get(route('storefront-promos.index'))->assertForbidden();
        $this->actingAs($this->limited)->put(route('storefront-promos.update', $promo), ['title' => 'Hacked'])->assertForbidden();

        // Admin can view
        $this->actingAs($this->admin)->get(route('storefront-promos.index'))->assertOk();

        // Too-small image is rejected by dimension validation (min is 360x180)
        $tooSmall = UploadedFile::fake()->image('tiny.jpg', 100, 100);
        $this->actingAs($this->admin)
            ->put(route('storefront-promos.update', $promo), [
                'badge_text' => 'GIFT BOX',
                'title' => 'New Gift Box Offer',
                'button_text' => 'Shop Now',
                'link_url' => '/search',
                'is_active' => 1,
                'image' => $tooSmall,
            ])
            ->assertSessionHasErrors('image');

        // Valid-size image (600x320) succeeds
        $validImg = UploadedFile::fake()->image('promo.jpg', 600, 320);
        $this->actingAs($this->admin)
            ->put(route('storefront-promos.update', $promo), [
                'badge_text' => 'SPECIAL',
                'title' => 'Celoura Gift Box Offer',
                'button_text' => 'Shop Now',
                'link_url' => '/search',
                'is_active' => 1,
                'image' => $validImg,
            ])
            ->assertRedirect(route('storefront-promos.index'));

        $promo->refresh();
        $this->assertSame('Celoura Gift Box Offer', $promo->title);
        $this->assertNotNull($promo->image);
        Storage::disk('public')->assertExists('promos/' . $promo->image);
    }

    public function test_seo_meta_json_ld_sitemap_and_robots(): void
    {
        $category = Category::forceCreate([
            'name' => 'Gift Boxes',
            'slug' => 'gift-boxes',
            'icon_class' => 'fa-solid fa-gift',
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        $product = Product::forceCreate([
            'name' => 'Rose Gold Pendant Gift Box',
            'description' => 'Elegant rose gold pendant in luxury velvet gift box.',
            'price' => 4500,
            'is_active' => true,
            'category_id' => $category->id,
            'created_by' => $this->admin->id,
            'is_stock_available' => true,
            'available_qty' => 15,
        ]);

        // Homepage SEO
        $this->get('/')
            ->assertOk()
            ->assertSee('CelouraOnline', false)
            ->assertSee('"@type":"OnlineStore"', false)
            ->assertSee('"@type":"WebSite"', false);

        // Product SEO + Product JSON-LD
        $this->get(route('product.show', $product->id))
            ->assertOk()
            ->assertSee('Buy Rose Gold Pendant Gift Box Online', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);

        // Sitemap XML
        $this->get(route('seo.sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('category.filter', 'gift-boxes'), false)
            ->assertSee(route('product.show', $product->id), false);

        // Robots.txt
        $this->get(route('seo.robots'))
            ->assertOk()
            ->assertSee('Sitemap:', false)
            ->assertSee('/sitemap.xml', false);
    }
}
