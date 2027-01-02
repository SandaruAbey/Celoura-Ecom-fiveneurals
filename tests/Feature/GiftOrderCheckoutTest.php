<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Configuration;
use App\Models\Currency;
use App\Models\CustomerInfo;
use App\Models\DeliveryOption;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GiftOrderCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Product $product;

    private Configuration $config;

    private DeliveryOption $deliveryOption;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $userRole = Role::firstOrCreate(['name' => 'user']);

        foreach (['configuration_management', 'update_configuration_management', 'order_management', 'view_order_management'] as $perm) {
            $p = Permission::firstOrCreate(['name' => $perm]);
            $adminRole->givePermissionTo($p);
        }

        Setting::firstOrCreate([], ['site_name' => 'CelouraOnline']);
        Currency::firstOrCreate(
            ['code' => 'LKR'],
            ['name' => 'Sri Lankan Rupee', 'symbol' => 'Rs', 'base_per_unit' => 1, 'is_base' => true, 'is_active' => true]
        );

        $this->config = Configuration::first() ?? Configuration::create(['currancy' => 'LKR']);
        $this->config->update([
            'enable_gift_order' => true,
            'enable_self_order' => true,
            'enable_store_pickup' => false,
        ]);

        PaymentOption::updateOrCreate(['slug' => 'cash_on_delivery'], ['name' => 'Cash on Delivery', 'is_active' => true]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole($adminRole);

        $this->customer = User::factory()->create(['name' => 'Nimali Perera', 'email' => 'nimali@example.com']);
        $this->customer->assignRole($userRole);

        $zone = DeliveryZone::forCountry('LK') ?? DeliveryZone::create(['name' => 'Sri Lanka', 'countries' => ['LK'], 'position' => 1, 'is_rest_of_world' => false]);
        $this->deliveryOption = $zone->options()->create(['name' => 'Standard Delivery', 'price' => 450, 'is_active' => true]);

        $category = Category::create(['name' => 'Gifts', 'slug' => 'gifts', 'is_active' => true]);
        $this->product = Product::create([
            'name' => 'Rose Gift Box',
            'category_id' => $category->id,
            'price' => 3500,
            'qty' => 10,
            'is_active' => true,
            'is_stock_available' => true,
            'created_by' => $this->admin->id,
            'updated_by' => $this->admin->id,
        ]);

        CustomerInfo::create([
            'user_id' => $this->customer->id,
            'first_name' => 'Nimali',
            'last_name' => 'Perera',
            'address' => '12 Flower Road',
            'city' => 'Colombo',
            'state' => 'Western',
            'zip' => '00700',
            'country' => 'LK',
            'phone' => '+94771111111',
            'is_order_copy' => false,
        ]);
    }

    private function addCartItem(): void
    {
        Cart::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'price' => 3500,
            'total' => 3500,
            'status' => 'pending',
        ]);
    }

    private function baseCheckoutPayload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Kasuni',
            'last_name' => 'Silva',
            'address' => '88 Lake Drive',
            'city' => 'Kandy',
            'state' => 'Central',
            'zip' => '20000',
            'country' => 'LK',
            'phone' => '+94772222222',
            'delivery_fee' => $this->deliveryOption->id,
            'payment_method' => 'cash_on_delivery',
        ], $overrides);
    }

    public function test_admin_can_toggle_checkout_order_options_and_must_keep_at_least_one_enabled(): void
    {
        $this->actingAs($this->admin)
            ->from(route('configurations', ['section' => 'orders']))
            ->put(route('configurations.threshold.update'), [
                'enable_gift_order' => '0',
                'enable_self_order' => '0',
                'enable_store_pickup' => '0',
            ])
            ->assertSessionHasErrors('order_types');

        $this->actingAs($this->admin)
            ->put(route('configurations.threshold.update'), [
                'enable_gift_order' => '1',
                'enable_self_order' => '1',
                'enable_store_pickup' => '1',
            ])
            ->assertRedirect(route('configurations', ['section' => 'orders']));

        $this->config->refresh();
        $this->assertTrue($this->config->enable_gift_order);
        $this->assertTrue($this->config->enable_self_order);
        $this->assertTrue($this->config->enable_store_pickup);
        // Without an active pickup store, pickup is hidden from enabledOrderTypes()
        $this->assertSame(['gift', 'self'], $this->config->enabledOrderTypes());

        $store = \App\Models\PickupStore::create([
            'name' => 'Colombo Store',
            'address' => 'Colombo 03',
            'is_active' => true,
        ]);
        $this->assertSame(['gift', 'self', 'pickup'], $this->config->enabledOrderTypes());

        // Editing the pickup store updates its details cleanly
        $this->actingAs($this->admin)
            ->put(route('configurations.pickup-stores.update', $store->id), [
                'name' => 'Celoura Kurunegala',
                'address' => 'No. 12, Colombo Road, Kurunegala',
                'phone' => '+94775551234',
                'hours' => 'Mon–Sat, 9:00 AM – 8:00 PM',
                'map_url' => 'https://maps.google.com/?q=Kurunegala',
            ])
            ->assertRedirect(route('configurations', ['section' => 'orders']));

        $store->refresh();
        $this->assertSame('Celoura Kurunegala', $store->name);
        $this->assertSame('No. 12, Colombo Road, Kurunegala', $store->address);
        $this->assertSame('+94775551234', $store->phone);
        $this->assertSame('Mon–Sat, 9:00 AM – 8:00 PM', $store->hours);
        $this->assertSame('https://maps.google.com/?q=Kurunegala', $store->map_url);

        // Hiding the store via admin toggle hides pickup from website again
        $this->actingAs($this->admin)
            ->patch(route('configurations.pickup-stores.toggle', $store->id))
            ->assertRedirect(route('configurations', ['section' => 'orders']));
        $this->assertFalse($store->fresh()->is_active);
        $this->assertSame(['gift', 'self'], $this->config->enabledOrderTypes());
    }

    public function test_checkout_only_displays_enabled_order_options(): void
    {
        $this->addCartItem();

        $this->actingAs($this->customer)
            ->get(route('cart.checkout'))
            ->assertOk()
            ->assertSee('Send as a Gift')
            ->assertSee('Buy for Myself')
            ->assertDontSee('Store Pickup');

        $this->config->update(['enable_store_pickup' => true]);

        // Still hidden until at least one active pickup store exists
        $this->actingAs($this->customer)
            ->get(route('cart.checkout'))
            ->assertOk()
            ->assertDontSee('Store Pickup');

        \App\Models\PickupStore::create([
            'name' => 'Main Boutique',
            'address' => 'Colombo 03',
            'is_active' => true,
        ]);

        $this->actingAs($this->customer)
            ->get(route('cart.checkout'))
            ->assertOk()
            ->assertSee('Store Pickup');
    }

    public function test_gift_order_requires_sender_details_preserves_customer_address_and_respects_anonymous_on_sticker(): void
    {
        $this->addCartItem();

        // Missing sender details fails validation
        $this->actingAs($this->customer)
            ->from(route('cart.checkout'))
            ->post(route('cart.checkout.process'), $this->baseCheckoutPayload([
                'order_type' => 'gift',
            ]))
            ->assertRedirect(route('cart.checkout'))
            ->assertSessionHasErrors(['gift_sender_first_name', 'gift_sender_last_name', 'gift_sender_phone', 'gift_sender_email']);

        // Valid anonymous gift order succeeds
        $this->actingAs($this->customer)
            ->post(route('cart.checkout.process'), $this->baseCheckoutPayload([
                'order_type' => 'gift',
                'gift_sender_first_name' => 'Nimali',
                'gift_sender_last_name' => 'Perera',
                'gift_sender_phone' => '+94771111111',
                'gift_sender_email' => 'nimali@example.com',
                'gift_anonymous' => '1',
                'gift_message' => 'Happy Birthday Kasuni!',
            ]))
            ->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('gift', $order->order_type);
        $this->assertSame('Nimali', $order->gift_sender_first_name);
        $this->assertSame('Perera', $order->gift_sender_last_name);
        $this->assertSame('+94771111111', $order->gift_sender_phone);
        $this->assertSame('nimali@example.com', $order->gift_sender_email);
        $this->assertTrue($order->gift_anonymous);
        $this->assertSame('Happy Birthday Kasuni!', $order->gift_message);

        // Recipient address is on the order, while customer's own saved profile address stayed intact
        $this->assertSame('Kasuni', $order->customerInfo->first_name);
        $saved = CustomerInfo::where('user_id', $this->customer->id)->where('is_order_copy', false)->firstOrFail();
        $this->assertSame('Nimali', $saved->first_name);
        $this->assertSame('12 Flower Road', $saved->address);

        // Admin order view shows full sender details + anonymous warning
        $this->actingAs($this->admin)
            ->get(route('orders.show', $order->order_uuid))
            ->assertOk()
            ->assertSee('Gift Order')
            ->assertSee('Anonymous Sender')
            ->assertSee('Nimali Perera')
            ->assertSee('Happy Birthday Kasuni!');

        // Shipping sticker marks anonymous gift and does NOT leak sender name
        $this->actingAs($this->admin)
            ->get(route('orders.sticker', $order->order_uuid))
            ->assertOk()
            ->assertSee('ANONYMOUS')
            ->assertDontSee('Gift From :');

        // Receipt renders gift details cleanly
        $this->actingAs($this->customer)
            ->get(route('my.orders.receipt', $order->invoice_uuid))
            ->assertOk()
            ->assertSee('Send as a Gift')
            ->assertSee('Nimali Perera');
    }

    public function test_store_pickup_waives_delivery_fee_and_rejects_disabled_order_types(): void
    {
        $this->addCartItem();

        // Store pickup is currently disabled
        $this->actingAs($this->customer)
            ->from(route('cart.checkout'))
            ->post(route('cart.checkout.process'), $this->baseCheckoutPayload([
                'order_type' => 'pickup',
                'delivery_fee' => null,
            ]))
            ->assertSessionHasErrors('order_type');

        // Enable store pickup + active store and place pickup order with zero delivery fee
        $this->config->update(['enable_store_pickup' => true]);
        $store = \App\Models\PickupStore::create([
            'name' => 'Main Boutique',
            'address' => 'Colombo 03',
            'is_active' => true,
        ]);

        $this->actingAs($this->customer)
            ->post(route('cart.checkout.process'), $this->baseCheckoutPayload([
                'order_type' => 'pickup',
                'pickup_store_id' => $store->id,
                'delivery_fee' => null,
            ]))
            ->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('pickup', $order->order_type);
        $this->assertSame('Store Pickup — Main Boutique', $order->delivery_option_name);
        $this->assertSame(0.0, (float) $order->delivery_fee);
        $this->assertSame(3500.0, (float) $order->total_amount);
    }

    public function test_admin_can_manage_pickup_stores_customer_selects_store_and_pickup_uses_ready_and_picked_up_statuses(): void
    {
        $this->config->update(['enable_store_pickup' => true]);

        // Admin adds a pickup store with address and Google Maps URL
        $this->actingAs($this->admin)
            ->post(route('configurations.pickup-stores.store'), [
                'name' => 'Celoura Colombo Flagship',
                'address' => 'No. 45, Galle Road, Colombo 03',
                'phone' => '+94770001122',
                'hours' => 'Mon-Sat 9 AM - 7 PM',
                'map_url' => 'https://maps.google.com/?q=Colombo+03',
            ])
            ->assertRedirect(route('configurations', ['section' => 'orders']));

        $store = \App\Models\PickupStore::firstOrFail();
        $this->assertSame('Celoura Colombo Flagship', $store->name);

        // Checkout shows store selector with map link
        $this->addCartItem();
        $this->actingAs($this->customer)
            ->get(route('cart.checkout'))
            ->assertOk()
            ->assertSee('Celoura Colombo Flagship')
            ->assertSee('https://maps.google.com/?q=Colombo+03');

        // Submitting pickup without selecting a store fails validation when active stores exist
        $this->actingAs($this->customer)
            ->from(route('cart.checkout'))
            ->post(route('cart.checkout.process'), $this->baseCheckoutPayload([
                'order_type' => 'pickup',
                'delivery_fee' => null,
            ]))
            ->assertSessionHasErrors('pickup_store_id');

        // Selecting the store succeeds and snapshots store details
        $this->actingAs($this->customer)
            ->post(route('cart.checkout.process'), $this->baseCheckoutPayload([
                'order_type' => 'pickup',
                'pickup_store_id' => $store->id,
                'delivery_fee' => null,
            ]))
            ->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame($store->id, $order->pickup_store_id);
        $this->assertSame('Celoura Colombo Flagship', $order->pickup_store_name);
        $this->assertSame('https://maps.google.com/?q=Colombo+03', $order->pickup_store_map_url);

        // Pickup order uses "Ready for Pickup" and "Picked Up" instead of "Shipped" and "Delivered"
        $order->update(['order_status' => 'shipped']);
        $this->assertSame('Ready for Pickup', $order->fresh()->statusLabel());
        $stepLabels = collect($order->fresh()->steps())->pluck('label')->all();
        $this->assertSame(['Order placed', 'Ready for Pickup', 'Picked Up'], $stepLabels);

        $order->update(['order_status' => 'delivered']);
        $this->assertSame('Picked Up', $order->fresh()->statusLabel());

        // Admin order detail shows Pickup Store card and pickup status label
        $this->actingAs($this->admin)
            ->get(route('orders.show', $order->order_uuid))
            ->assertOk()
            ->assertSee('Pickup Store Location')
            ->assertSee('Celoura Colombo Flagship')
            ->assertSee('Picked Up');

        // Client-side order search finds order by order number
        $this->actingAs($this->customer)
            ->get(route('my.orders', ['q' => $order->orderNumber()]))
            ->assertOk()
            ->assertSee($order->orderNumber())
            ->assertSee('Picked Up');
    }
}
