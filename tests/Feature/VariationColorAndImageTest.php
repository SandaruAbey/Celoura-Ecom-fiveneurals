<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Variation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VariationColorAndImageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);

        foreach ([
            'variation_management',
            'view_variation_management',
            'create_variation_management',
            'update_variation_management',
            'product_management',
            'view_product_management',
            'create_product_management',
            'update_product_management',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $role->syncPermissions(Permission::all());
        $this->admin = User::factory()->create();
        $this->admin->assignRole($role);

        Setting::create(['site_name' => 'CelouraOnline']);
    }

    public function test_variation_options_save_optional_color_code_and_product_variants_save_images_shown_on_storefront(): void
    {
        Storage::fake('public');

        $category = Category::forceCreate([
            'name' => 'Gift Boxes',
            'slug' => 'gift-boxes',
            'is_active' => true,
        ]);

        // 1. Create a Colour variation with optional hex color codes
        $this->actingAs($this->admin)
            ->post(route('variations.store'), [
                'name' => 'Colours',
                'is_active' => '1',
                'categories' => [$category->id],
                'options' => [
                    ['id' => '', 'name' => 'Pink', 'color_code' => '#f82ba9'],
                    ['id' => '', 'name' => 'Blue', 'color_code' => '#2563eb'],
                    ['id' => '', 'name' => 'Plain', 'color_code' => ''],
                ],
            ])
            ->assertRedirect(route('variations'));

        $variation = Variation::with('options')->where('name', 'Colours')->firstOrFail();
        $pink = $variation->options->firstWhere('name', 'Pink');
        $blue = $variation->options->firstWhere('name', 'Blue');
        $plain = $variation->options->firstWhere('name', 'Plain');

        $this->assertSame('#F82BA9', $pink->color_code);
        $this->assertSame('#2563EB', $blue->color_code);
        $this->assertNull($plain->color_code);

        // 2. Create a product with per-variant images
        $pinkImg = UploadedFile::fake()->image('pink-box.jpg', 400, 400);
        $blueImg = UploadedFile::fake()->image('blue-box.jpg', 400, 400);

        $this->actingAs($this->admin)
            ->post(route('products.store'), [
                'name' => 'Luxury Ribbon Box',
                'description' => 'Available in pink and blue.',
                'category_id' => $category->id,
                'is_active' => '1',
                'default_variant' => (string) $pink->id,
                'variants' => [
                    (string) $pink->id => ['price' => 3500, 'discount_price' => '', 'stock' => 5, 'is_active' => '1'],
                    (string) $blue->id => ['price' => 3600, 'discount_price' => '', 'stock' => 4, 'is_active' => '1'],
                ],
                'variant_images' => [
                    (string) $pink->id => $pinkImg,
                    (string) $blue->id => $blueImg,
                ],
            ])
            ->assertRedirect(route('products'));

        $product = Product::with('variants')->where('name', 'Luxury Ribbon Box')->firstOrFail();
        $pinkVariant = $product->variants->firstWhere('option_key', (string) $pink->id);
        $blueVariant = $product->variants->firstWhere('option_key', (string) $blue->id);

        $this->assertNotNull($pinkVariant->image);
        $this->assertNotNull($blueVariant->image);
        Storage::disk('public')->assertExists('products/variants/' . $pinkVariant->image);
        Storage::disk('public')->assertExists('products/variants/' . $blueVariant->image);

        // 3. Storefront renders color swatches and variant image URLs/indices
        $response = $this->get(route('product.show', $product->id));
        $response->assertOk()
            ->assertSee('background: #F82BA9', false)
            ->assertSee('background: #2563EB', false)
            ->assertSee('storage/products/variants/' . $pinkVariant->image, false)
            ->assertSee('storage/products/variants/' . $blueVariant->image, false)
            ->assertSee('"imageIndex":0', false)
            ->assertSee('"imageIndex":1', false);

        // 4. Updating product can remove a variant image cleanly
        $oldBlueFile = 'products/variants/' . $blueVariant->image;
        $this->actingAs($this->admin)
            ->post(route('products.update', $product->id), [
                'name' => 'Luxury Ribbon Box',
                'description' => 'Available in pink and blue.',
                'category_id' => $category->id,
                'is_active' => '1',
                'default_variant' => (string) $pink->id,
                'variants' => [
                    (string) $pink->id => ['price' => 3500, 'discount_price' => '', 'stock' => 5, 'is_active' => '1'],
                    (string) $blue->id => ['price' => 3600, 'discount_price' => '', 'stock' => 4, 'is_active' => '1'],
                ],
                'remove_variant_images' => [
                    (string) $blue->id => '1',
                ],
            ])
            ->assertRedirect(route('products'));

        $this->assertNull($blueVariant->fresh()->image);
        Storage::disk('public')->assertMissing($oldBlueFile);
        $this->assertNotNull($pinkVariant->fresh()->image);
    }
}
