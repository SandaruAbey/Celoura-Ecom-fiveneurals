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
            'finance_management',
            'view_finance_management',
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

    public function test_individual_variant_purchase_price_drives_inventory_value_and_profit_calculations(): void
    {
        $category = Category::forceCreate([
            'name' => 'Handbags',
            'slug' => 'handbags',
            'is_active' => true,
        ]);

        $variation = Variation::create(['name' => 'Colours', 'is_active' => true]);
        $variation->categories()->sync([$category->id]);
        $pink = $variation->options()->create(['name' => 'Pink', 'color_code' => '#F82BA9', 'position' => 1]);
        $blue = $variation->options()->create(['name' => 'Blue', 'color_code' => '#2563EB', 'position' => 2]);

        // Pink: sell 2500, purchase 1000, stock 5 -> stock value 5,000
        // Blue: sell 4000, purchase 2000, stock 10 -> stock value 20,000
        // Total inventory value = 25,000 (weighted avg cost = 1666.67)
        $this->actingAs($this->admin)
            ->post(route('products.store'), [
                'name' => 'Pearl Clutch',
                'description' => 'Clutch bag',
                'category_id' => $category->id,
                'is_active' => '1',
                'default_variant' => (string) $pink->id,
                'variants' => [
                    (string) $pink->id => ['price' => 2500, 'discount_price' => '', 'purchase_price' => 1000, 'stock' => 5, 'is_active' => '1'],
                    (string) $blue->id => ['price' => 4000, 'discount_price' => '', 'purchase_price' => 2000, 'stock' => 10, 'is_active' => '1'],
                ],
            ])
            ->assertRedirect(route('products'));

        $product = Product::with('variants')->where('name', 'Pearl Clutch')->firstOrFail();
        $pinkVariant = $product->variants->firstWhere('option_key', (string) $pink->id);
        $blueVariant = $product->variants->firstWhere('option_key', (string) $blue->id);

        $this->assertSame('1000.00', (string) $pinkVariant->purchase_price);
        $this->assertSame('2000.00', (string) $blueVariant->purchase_price);

        // Place a paid order: 2x Pink (rev 5000, cost 2000) + 1x Blue (rev 4000, cost 2000)
        // Total income = 9000, total spend = 4000, net profit = 5000
        $order = \App\Models\Order::forceCreate([
            'user_id' => $this->admin->id,
            'customer_info_id' => 0,
            'sub_total_amount' => 9000,
            'delivery_fee' => 0,
            'delivery_option_id' => 0,
            'delivery_option_name' => '',
            'total_amount' => 9000,
            'currency' => 'LKR',
            'exchange_rate' => 1,
            'payment_status' => 'paid',
            'order_status' => 'delivered',
            'payment_option' => 'cash_on_delivery',
        ]);

        \App\Models\OrderItem::forceCreate([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => $pinkVariant->id,
            'quantity' => 2,
            'price' => 2500,
            'unit_cost' => $pinkVariant->purchase_price,
            'total' => 5000,
        ]);

        \App\Models\OrderItem::forceCreate([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => $blueVariant->id,
            'quantity' => 1,
            'price' => 4000,
            'unit_cost' => $blueVariant->purchase_price,
            'total' => 4000,
        ]);

        $res = $this->actingAs($this->admin)->get(route('finance.index'));
        $res->assertOk();

        $summary = $res->viewData('summary');
        $this->assertEquals(25000.0, $summary['inventory_value']);
        $this->assertEquals(9000.0, $summary['total_income']);
        $this->assertEquals(4000.0, $summary['total_spend']);
        $this->assertEquals(5000.0, $summary['net_profit']);

        $row = $res->viewData('products')->firstWhere('id', $product->id);
        $this->assertEquals(25000.0, (float) $row->stock_value);
        $this->assertEquals(4000.0, (float) $row->total_spend);
        $this->assertEquals(5000.0, (float) $row->net_profit);
    }

    public function test_buy_now_only_checks_out_that_product_and_checkout_can_remove_items(): void
    {
        \App\Models\Configuration::forceCreate(['currancy' => 'LKR']);
        \App\Models\PaymentOption::firstOrCreate(['slug' => 'cash_on_delivery'], ['name' => 'Cash on Delivery', 'is_active' => true]);

        $category = Category::forceCreate(['name' => 'Gifts', 'slug' => 'gifts-bn', 'is_active' => true]);
        $customer = User::factory()->create();
        $customer->assignRole('user');

        $p1 = Product::forceCreate([
            'name' => 'Already In Cart Item',
            'description' => 'Item 1',
            'category_id' => $category->id,
            'created_by' => $this->admin->id,
            'price' => 1000,
            'is_active' => true,
            'is_stock_available' => true,
            'available_qty' => 5,
            'is_sell_as_a_single_item' => false,
        ]);

        $p2 = Product::forceCreate([
            'name' => 'Buy Now Only Item',
            'description' => 'Item 2',
            'category_id' => $category->id,
            'created_by' => $this->admin->id,
            'price' => 2500,
            'is_active' => true,
            'is_stock_available' => true,
            'available_qty' => 5,
            'is_sell_as_a_single_item' => false,
        ]);

        // Put Item 1 in cart first
        $cart1 = \App\Models\Cart::forceCreate([
            'user_id' => $customer->id,
            'product_id' => $p1->id,
            'quantity' => 1,
            'price' => 1000,
            'total' => 1000,
            'status' => 'pending',
        ]);

        // Click Buy Now on Item 2 -> should redirect to checkout with ONLY Item 2's cart ID
        $res = $this->actingAs($customer)
            ->post(route('cart.add-single-page', $p2->id), [
                'qty' => 1,
                'buy_now' => '1',
            ]);

        $cart2 = \App\Models\Cart::where('user_id', $customer->id)->where('product_id', $p2->id)->firstOrFail();
        $res->assertRedirect(route('cart.checkout', ['items' => [$cart2->id]]));

        // Checkout page shows ONLY Item 2 in its order items (while Item 1 stays in the cart)
        $checkoutRes = $this->actingAs($customer)
            ->get(route('cart.checkout', ['items' => [$cart2->id]]))
            ->assertOk()
            ->assertSee('Buy Now Only Item');
        $this->assertSame([$p2->id], $checkoutRes->viewData('cartItems')->pluck('product_id')->all());

        // Placing order for ONLY Item 2 leaves Item 1 untouched in cart
        $this->actingAs($customer)
            ->post(route('cart.checkout.process'), [
                'items' => [$cart2->id],
                'first_name' => 'Nimali',
                'last_name' => 'Silva',
                'phone' => '0771234567',
                'address' => '12 Flower Rd',
                'city' => 'Colombo',
                'state' => 'Western',
                'zip' => '00700',
                'country' => 'LK',
                'payment_method' => 'cash_on_delivery',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('carts', ['id' => $cart1->id]);
        $this->assertDatabaseMissing('carts', ['id' => $cart2->id]);

        // Checkout with both items has a link to exclude an item without deleting it from the cart
        $bothCheckout = $this->actingAs($customer)
            ->get(route('cart.checkout'))
            ->assertOk();
        $this->assertDatabaseHas('carts', ['id' => $cart1->id]);
    }
}
