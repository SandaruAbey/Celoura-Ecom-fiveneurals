<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Configuration;
use App\Models\DeliveryOption;
use App\Models\Order;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Models\Variation;
use App\Models\VariationOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductVariantsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Category $category;

    private VariationOption $small;

    private VariationOption $large;

    private VariationOption $alba;

    private VariationOption $c5;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Configuration::query()->delete();
        Configuration::forceCreate(['currancy' => 'LKR']);
        Setting::query()->delete();
        Setting::forceCreate(['enable_recaptcha' => false]);
        PaymentOption::query()->delete();
        PaymentOption::forceCreate(['name' => 'Cash on Delivery', 'slug' => 'cash_on_delivery', 'is_active' => true]);
        DeliveryOption::query()->delete();

        $role = Role::findOrCreate('admin');
        foreach (['product_management', 'view_product_management', 'create_product_management', 'update_product_management', 'delete_product_management'] as $name) {
            $role->givePermissionTo(Permission::findOrCreate($name));
        }
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        Role::findOrCreate('user');
        $this->customer = User::factory()->create();
        $this->customer->assignRole('user');

        $this->category = Category::forceCreate(['name' => 'Cinnamon', 'slug' => 'cinnamon', 'is_active' => true, 'created_by' => $this->admin->id]);
        $size = Variation::create(['name' => 'Size', 'is_active' => true]);
        $grade = Variation::create(['name' => 'Grade', 'is_active' => true]);
        $this->category->variations()->attach([$size->id, $grade->id]);
        $this->small = VariationOption::create(['name' => '50g', 'variation_id' => $size->id]);
        $this->large = VariationOption::create(['name' => '1kg', 'variation_id' => $size->id]);
        $this->alba = VariationOption::create(['name' => 'Alba', 'variation_id' => $grade->id]);
        $this->c5 = VariationOption::create(['name' => 'C5', 'variation_id' => $grade->id]);
    }

    private function key(VariationOption ...$options): string
    {
        return ProductVariant::keyFor(array_map(fn ($option) => $option->id, $options));
    }

    private function form(array $variants, array $extra = []): array
    {
        return $extra + [
            'name' => 'Cinnamon Quills',
            'category_id' => $this->category->id,
            'price' => '',
            'available_qty' => '',
            'is_active' => 1,
            'variants' => $variants,
        ];
    }

    private function row($price, $stock, $sale = '', $active = 1): array
    {
        return ['price' => $price, 'discount_price' => $sale, 'stock' => $stock, 'is_active' => $active];
    }

    /** 50g and 1kg in Alba and C5, saved through the admin form. */
    private function productWithVariants(array $overrides = []): Product
    {
        $rows = $overrides + [
            $this->key($this->small, $this->alba) => $this->row(20, 10, 15),
            $this->key($this->small, $this->c5) => $this->row(12, 0),
            $this->key($this->large, $this->alba) => $this->row(300, 4),
            $this->key($this->large, $this->c5) => $this->row(220, 6),
        ];

        $this->actingAs($this->admin)->post('/products/store', $this->form($rows))->assertRedirect('/products');
        auth()->logout();

        return Product::with('variants')->firstOrFail();
    }

    public function test_admin_saves_combinations_and_the_product_summarises_them(): void
    {
        $product = $this->productWithVariants();

        $this->assertTrue($product->has_variants);
        $this->assertCount(4, $product->variants);
        $this->assertSame(['50g', 'Alba'], $product->variants->firstWhere('option_key', $this->key($this->small, $this->alba))->options->pluck('name')->all());
        // The cheapest that can be bought: 50g C5 is cheaper but sold out, so 50g Alba on sale at 15.
        $this->assertEquals(20, $product->price);
        $this->assertEquals(15, $product->discount_price);
        $this->assertSame(20, (int) $product->available_qty);
        $this->assertTrue((bool) $product->is_stock_available);
    }

    public function test_editing_removes_combinations_taken_off_the_form(): void
    {
        $product = $this->productWithVariants();

        $this->actingAs($this->admin)->post("/products/update/{$product->id}", $this->form([
            $this->key($this->large) => $this->row(250, 3),
            $this->key($this->small) => $this->row(18, 7),
        ]))->assertRedirect('/products');

        $product->refresh();
        $this->assertSame([$this->key($this->small), $this->key($this->large)], $product->variants->pluck('option_key')->sort()->values()->all());
        $this->assertEquals(18, $product->price);
        $this->assertSame(10, (int) $product->available_qty);
    }

    public function test_turning_options_off_makes_a_simple_product_with_its_own_stock(): void
    {
        $product = $this->productWithVariants();

        $this->actingAs($this->admin)->post("/products/update/{$product->id}", $this->form([], ['price' => '40', 'available_qty' => 9]))->assertRedirect('/products');

        $product->refresh();
        $this->assertFalse($product->has_variants);
        $this->assertSame(0, $product->variants()->count());
        $this->assertEquals(40, $product->price);
        $this->assertSame(9, (int) $product->available_qty);
    }

    public function test_options_must_belong_to_the_category_and_sales_must_be_lower(): void
    {
        $other = VariationOption::create(['name' => 'Not linked', 'variation_id' => Variation::create(['name' => 'Colour', 'is_active' => true])->id]);

        $this->actingAs($this->admin)->post('/products/store', $this->form([$other->id => $this->row(10, 1)]))->assertSessionHasErrors('variants');
        $this->actingAs($this->admin)->post('/products/store', $this->form([$this->key($this->small) => $this->row(10, 1, 12)]))->assertSessionHasErrors('variants.' . $this->key($this->small) . '.discount_price');
        $this->actingAs($this->admin)->post('/products/store', $this->form([
            $this->key($this->small) => $this->row(10, 1),
            $this->key($this->large, $this->alba) => $this->row(10, 1),
        ]))->assertSessionHasErrors('variants');

        $this->assertSame(0, Product::count());
    }

    public function test_product_page_opens_on_the_chosen_default_unless_it_is_sold_out(): void
    {
        $product = $this->productWithVariants();
        $large = $product->variants->firstWhere('option_key', $this->key($this->large, $this->c5));
        $large->update(['is_default' => true]);

        $this->get("/product/{$product->id}")->assertOk()
            ->assertSee('value="' . $large->id . '" id="sfVariantId"', false)
            ->assertSee('220.00');

        $large->update(['stock' => 0]);
        $first = $product->variants->firstWhere('option_key', $this->key($this->small, $this->alba));

        $this->get("/product/{$product->id}")->assertOk()
            ->assertSee('value="' . $first->id . '" id="sfVariantId"', false)
            ->assertSee('15.00');
    }

    public function test_cart_charges_the_combinations_price_and_keeps_its_stock(): void
    {
        $product = $this->productWithVariants();
        $large = $product->variants->firstWhere('option_key', $this->key($this->large, $this->alba));

        $this->postJson("/cart/add/{$product->id}")->assertStatus(422);
        $this->postJson("/cart/add-single-page/{$product->id}", ['qty' => 1])->assertStatus(422);
        $this->postJson("/cart/add-single-page/{$product->id}", ['qty' => 5, 'variant_id' => $large->id])->assertStatus(422);

        $this->actingAs($this->customer)->postJson("/cart/add-single-page/{$product->id}", ['qty' => 2, 'variant_id' => $large->id])->assertOk();

        $line = Cart::firstOrFail();
        $this->assertSame($large->id, $line->product_variant_id);
        $this->assertEquals(300, $line->price);
        $this->assertEquals(600, $line->total);
        $this->assertStringContainsString('1kg', $line->variation);
        $this->assertStringContainsString('Alba', $line->variation);
    }

    public function test_hidden_combination_cannot_be_added(): void
    {
        $product = $this->productWithVariants([$this->key($this->large, $this->c5) => $this->row(220, 6, '', 0)]);
        $hidden = $product->variants->firstWhere('option_key', $this->key($this->large, $this->c5));

        $this->actingAs($this->customer)->postJson("/cart/add-single-page/{$product->id}", ['qty' => 1, 'variant_id' => $hidden->id])->assertStatus(422);
        $this->assertSame(0, Cart::count());
    }

    public function test_an_order_takes_stock_from_the_combination_bought(): void
    {
        Mail::fake();
        Notification::fake();
        $product = $this->productWithVariants();
        $large = $product->variants->firstWhere('option_key', $this->key($this->large, $this->c5));

        $this->actingAs($this->customer)->postJson("/cart/add-single-page/{$product->id}", ['qty' => 2, 'variant_id' => $large->id])->assertOk();
        $this->actingAs($this->customer)->post('/cart/checkout', [
            'first_name' => 'Sam', 'last_name' => 'Perera', 'phone' => '+94 77 123 4567', 'address' => '12 Galle Road',
            'city' => 'Colombo', 'state' => 'Western', 'zip' => '00300', 'country' => 'LK', 'payment_method' => 'cash_on_delivery',
        ])->assertRedirect();

        $order = Order::with('orderItems')->firstOrFail();
        $this->assertEquals(440, $order->total_amount);
        $this->assertSame($large->id, $order->orderItems->first()->product_variant_id);
        $this->assertSame(4, $large->fresh()->stock);
        $this->assertSame(18, (int) $product->fresh()->available_qty);
    }

    public function test_deleting_an_option_removes_the_combinations_that_use_it(): void
    {
        $product = $this->productWithVariants();

        $this->c5->delete();

        $this->assertSame([$this->key($this->small, $this->alba), $this->key($this->large, $this->alba)], $product->variants()->pluck('option_key')->sort()->values()->all());
        $this->assertSame(14, (int) $product->fresh()->available_qty);
    }
}
