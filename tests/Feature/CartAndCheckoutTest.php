<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Configuration;
use App\Models\DeliveryOption;
use App\Models\Order;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Variation;
use App\Models\VariationOption;
use App\Support\GuestCart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Product $product;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        Configuration::query()->delete();
        Configuration::forceCreate(['currancy' => 'AUD']);
        Setting::query()->delete();
        Setting::forceCreate(['enable_recaptcha' => false]);

        $this->customer = User::factory()->create();
        $this->customer->assignRole('user');

        $this->category = Category::forceCreate(['name' => 'Spices', 'slug' => 'spices', 'is_active' => true, 'created_by' => $this->customer->id]);
        $this->product = $this->product('Cinnamon');

        PaymentOption::query()->delete();
        PaymentOption::forceCreate(['name' => 'Cash on Delivery', 'slug' => 'cash_on_delivery', 'is_active' => true]);
        DeliveryOption::query()->delete();
    }

    private function product(string $name, array $extra = []): Product
    {
        return Product::forceCreate($extra + [
            'name' => $name,
            'description' => 'A spice',
            'price' => 10,
            'is_active' => true,
            'category_id' => $this->category->id,
            'created_by' => $this->customer->id,
            'is_stock_available' => true,
            'available_qty' => 5,
            'is_sell_as_a_single_item' => false,
        ]);
    }

    private function asGuest(string $token): static
    {
        // JSON test requests only send cookies when asked to.
        return $this->withCredentials()->withCookie(GuestCart::COOKIE, $token);
    }

    private function guestLine(string $token, Product $product, int $quantity = 1, ?string $variation = '[]'): Cart
    {
        return Cart::create(['guest_token' => $token, 'product_id' => $product->id, 'quantity' => $quantity, 'price' => $product->sellingPrice(), 'total' => $product->sellingPrice() * $quantity, 'variation' => $variation, 'status' => 'pending']);
    }

    private function checkoutData(array $overrides = []): array
    {
        return $overrides + [
            // Cash on delivery is for Sri Lankan addresses only.
            'first_name' => 'Sam',
            'last_name' => 'Perera',
            'phone' => '+94 77 123 4567',
            'address' => '12 Galle Road',
            'city' => 'Colombo',
            'state' => 'Western',
            'zip' => '00300',
            'country' => 'LK',
            'payment_method' => 'cash_on_delivery',
        ];
    }

    // Guest cart

    public function test_guest_add_creates_a_cart_line_and_a_lasting_cookie(): void
    {
        $response = $this->post('/cart/add/' . $this->product->id);

        $response->assertRedirect();
        $response->assertCookie(GuestCart::COOKIE);

        $cookie = $response->getCookie(GuestCart::COOKIE);
        $this->assertGreaterThan(now()->addDays(29)->timestamp, $cookie->getExpiresTime());

        $line = Cart::firstOrFail();
        $this->assertNull($line->user_id);
        $this->assertSame(1, (int) $line->quantity);
    }

    public function test_two_guests_never_see_each_others_cart(): void
    {
        $this->guestLine('guest-a', $this->product);
        $other = $this->product('Other Guest Secret Product');
        $this->guestLine('guest-b', $other);

        $this->asGuest('guest-a')->get('/cart')->assertOk()->assertSee('Cinnamon')->assertDontSee('Other Guest Secret Product');
    }

    public function test_visitor_with_no_cookie_has_an_empty_cart_even_when_guest_carts_exist(): void
    {
        $this->guestLine('someone-else', $this->product);

        $response = $this->get('/cart')->assertOk();
        $this->assertSame(0, $response->viewData('cartItemCount'));
        $response->assertSee('Your cart is empty');
    }

    public function test_guest_cannot_change_or_remove_another_guests_line(): void
    {
        $line = $this->guestLine('owner', $this->product, 2);

        $this->asGuest('intruder')->postJson('/cart/update/' . $line->id, ['quantity' => 5])->assertNotFound();
        $this->asGuest('intruder')->post('/cart/remove/' . $line->id)->assertNotFound();

        $this->assertSame(2, (int) $line->fresh()->quantity);
    }

    public function test_customer_cannot_change_another_customers_line(): void
    {
        $line = Cart::create(['user_id' => $this->customer->id, 'product_id' => $this->product->id, 'quantity' => 1, 'price' => 10, 'total' => 10, 'status' => 'pending']);
        $other = User::factory()->create();
        $other->assignRole('user');

        $this->actingAs($other)->postJson('/cart/update/' . $line->id, ['quantity' => 3])->assertNotFound();
        $this->assertSame(1, (int) $line->fresh()->quantity);
    }

    public function test_adding_with_a_get_request_changes_nothing(): void
    {
        $this->get('/cart/add/' . $this->product->id)->assertRedirect('/product/' . $this->product->id);

        $this->assertSame(0, Cart::count());
    }

    public function test_add_returns_the_new_count_for_pages_that_do_not_reload(): void
    {
        $response = $this->postJson('/cart/add/' . $this->product->id);

        $response->assertOk()->assertJson(['success' => true, 'count' => 1]);
        $this->assertStringContainsString('Cinnamon', $response->json('panel'));
    }

    public function test_adding_twice_adds_to_the_same_line_and_stops_at_the_stock(): void
    {
        $product = $this->product('Low Stock', ['available_qty' => 1]);

        $this->post('/cart/add/' . $product->id);
        $this->assertSame(1, Cart::count());

        $response = $this->asGuest(Cart::firstOrFail()->guest_token)->postJson('/cart/add/' . $product->id);

        $response->assertStatus(422)->assertJson(['success' => false]);
        $this->assertSame(1, Cart::count());
        $this->assertSame(1, (int) Cart::first()->quantity);
    }

    public function test_category_options_alone_do_not_stop_a_simple_product_being_added(): void
    {
        // Options only matter once the product is sold in combinations with their own prices (see ProductVariantsTest).
        $size = Variation::create(['name' => 'Size', 'is_active' => true]);
        VariationOption::create(['name' => '100g', 'variation_id' => $size->id]);
        $this->category->variations()->attach($size->id);

        $this->post('/cart/add/' . $this->product->id)->assertRedirect();
        $this->assertSame(1, Cart::count());
    }

    public function test_inactive_product_cannot_be_added(): void
    {
        $product = $this->product('Retired', ['is_active' => false]);

        $this->postJson('/cart/add/' . $product->id)->assertStatus(422);
        $this->assertSame(0, Cart::count());
    }

    public function test_staff_cannot_use_the_cart(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->get('/cart')->assertForbidden();
        $this->actingAs($staff)->post('/cart/add/' . $this->product->id)->assertForbidden();
    }

    public function test_clear_only_empties_your_own_cart(): void
    {
        $this->guestLine('mine', $this->product);
        $theirs = $this->guestLine('theirs', $this->product);

        $this->asGuest('mine')->post('/cart/clear')->assertRedirect();

        $this->assertSame(1, Cart::count());
        $this->assertTrue($theirs->fresh()->exists);
    }

    public function test_saved_cart_shows_todays_price(): void
    {
        $line = $this->guestLine('saved', $this->product, 2);
        $this->product->update(['discount_price' => 8]);

        $this->asGuest('saved')->get('/cart')->assertOk();

        $line->refresh();
        $this->assertEquals(8, $line->price);
        $this->assertEquals(16, $line->total);
    }

    public function test_abandoned_guest_carts_are_removed_but_customer_carts_are_not(): void
    {
        $old = $this->guestLine('old', $this->product);
        $recent = $this->guestLine('recent', $this->product);
        $customerLine = Cart::create(['user_id' => $this->customer->id, 'product_id' => $this->product->id, 'quantity' => 1, 'price' => 10, 'total' => 10, 'status' => 'pending']);
        Cart::whereIn('id', [$old->id, $customerLine->id])->update(['updated_at' => now()->subDays(31)]);

        $this->artisan('model:prune', ['--model' => [Cart::class]])->assertSuccessful();

        $this->assertNull(Cart::find($old->id));
        $this->assertNotNull(Cart::find($recent->id));
        $this->assertNotNull(Cart::find($customerLine->id));
    }

    // Moving the cart into the account at login

    public function test_logging_in_moves_the_guest_cart_into_the_account(): void
    {
        $line = $this->guestLine('mine', $this->product, 2);

        $this->asGuest('mine')->post('/login', ['email' => $this->customer->email, 'password' => 'password'])->assertRedirect('/');

        $line->refresh();
        $this->assertSame($this->customer->id, $line->user_id);
        $this->assertNull($line->guest_token);
    }

    public function test_login_combines_matching_lines_without_exceeding_stock(): void
    {
        Cart::create(['user_id' => $this->customer->id, 'product_id' => $this->product->id, 'quantity' => 3, 'price' => 10, 'total' => 30, 'variation' => null, 'status' => 'pending']);
        $this->guestLine('mine', $this->product, 4);

        $this->asGuest('mine')->post('/login', ['email' => $this->customer->email, 'password' => 'password']);

        $lines = Cart::where('user_id', $this->customer->id)->get();
        $this->assertCount(1, $lines);
        $this->assertSame(5, (int) $lines->first()->quantity);
        $this->assertEquals(50, $lines->first()->total);
        $this->assertSame(0, Cart::whereNotNull('guest_token')->count());
    }

    public function test_login_keeps_different_options_as_separate_lines(): void
    {
        $small = json_encode([['variation_id' => 1, 'variation_name' => 'Size', 'option_id' => 1, 'name' => '50g']]);
        $large = json_encode([['variation_id' => 1, 'variation_name' => 'Size', 'option_id' => 2, 'name' => '100g']]);
        Cart::create(['user_id' => $this->customer->id, 'product_id' => $this->product->id, 'quantity' => 1, 'price' => 10, 'total' => 10, 'variation' => $small, 'status' => 'pending']);
        $this->guestLine('mine', $this->product, 1, $large);

        $this->asGuest('mine')->post('/login', ['email' => $this->customer->email, 'password' => 'password']);

        $this->assertSame(2, Cart::where('user_id', $this->customer->id)->count());
    }

    public function test_staff_login_leaves_a_guest_cart_alone(): void
    {
        $staff = User::factory()->create();
        $line = $this->guestLine('mine', $this->product);

        $this->asGuest('mine')->post('/login', ['email' => $staff->email, 'password' => 'password']);

        $this->assertNull($line->fresh()->user_id);
        $this->assertSame('mine', $line->fresh()->guest_token);
    }

    public function test_guest_going_to_checkout_logs_in_and_returns_to_checkout(): void
    {
        $this->guestLine('mine', $this->product);

        $this->asGuest('mine')->get('/cart/checkout')->assertRedirect('/login');
        $this->asGuest('mine')->post('/login', ['email' => $this->customer->email, 'password' => 'password'])
            ->assertRedirect('/cart/checkout');
    }

    // Checkout

    private function customerWithCart(int $quantity = 1): void
    {
        Cart::create(['user_id' => $this->customer->id, 'product_id' => $this->product->id, 'quantity' => $quantity, 'price' => 10, 'total' => 10 * $quantity, 'status' => 'pending']);
    }

    public function test_checkout_offers_australia_first_with_its_states(): void
    {
        $this->customerWithCart();

        $response = $this->actingAs($this->customer)->get('/cart/checkout')->assertOk();

        $response->assertSee('<option value="AU" selected>Australia</option>', false);
        $response->assertSee('New South Wales');
        $response->assertSee('New Zealand');
    }

    private function australianOrder(array $overrides = []): array
    {
        return $this->checkoutData($overrides + [
            'first_name' => 'Sam', 'last_name' => 'Lee', 'phone' => '+61 412 345 678', 'address' => '1 George St',
            'city' => 'Sydney', 'state' => 'NSW', 'zip' => '2000', 'country' => 'AU', 'payment_method' => 'payhere',
        ]);
    }

    public function test_australian_customer_pays_by_card_in_their_currency(): void
    {
        Mail::fake();
        Notification::fake();
        PaymentOption::forceCreate(['name' => 'Card', 'slug' => 'payhere', 'is_active' => true]);
        \App\Models\Currency::create(['code' => 'USD', 'name' => 'United States Dollar', 'symbol' => '$', 'base_per_unit' => 4, 'rounding' => 'exact', 'is_active' => true]);
        $this->customerWithCart(2);

        $this->actingAs($this->customer)->withHeader('Accept-Language', 'en-AU')
            ->post('/cart/checkout', $this->australianOrder(['address_line2' => 'Unit 4']))
            ->assertOk()
            ->assertSee('"USD"', false);

        // Two at 10 in the base, at 4 to the dollar, is 5.00 USD. The order keeps the rate.
        $order = Order::firstOrFail();
        $this->assertSame('USD', $order->currency);
        $this->assertEquals(4, $order->exchange_rate);
        $this->assertEquals(5, $order->total_amount);
        $this->assertEquals(2.5, $order->orderItems->first()->price);
        $this->assertEquals(20, $order->inBase($order->total_amount));
        $this->assertSame('AU', $order->customerInfo->country);
        $this->assertSame('1 George St, Unit 4', $order->customerInfo->address);
        // A card payment takes stock only once it is paid.
        $this->assertSame(5, (int) $this->product->fresh()->available_qty);
    }

    public function test_cash_on_delivery_is_refused_outside_sri_lanka_and_charged_in_the_base_currency(): void
    {
        Mail::fake();
        Notification::fake();
        \App\Models\Currency::create(['code' => 'USD', 'name' => 'United States Dollar', 'symbol' => '$', 'base_per_unit' => 4, 'rounding' => 'exact', 'is_active' => true]);
        $this->customerWithCart(2);

        $this->actingAs($this->customer)->from('/cart/checkout')
            ->post('/cart/checkout', $this->australianOrder(['payment_method' => 'cash_on_delivery']))
            ->assertSessionHasErrors(['payment_method' => 'Cash on delivery is only for addresses in Sri Lanka. Please pay by card.']);
        $this->assertSame(0, Order::count());

        // A Sri Lankan browsing in USD still pays the courier in the base currency.
        $this->actingAs($this->customer)->withCookie('currency', 'USD')
            ->post('/cart/checkout', $this->checkoutData())->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame(\App\Models\Currency::base()->code, $order->currency);
        $this->assertEquals(20, $order->total_amount);
    }

    public function test_form_mistake_returns_with_field_messages_and_typed_values(): void
    {
        $this->customerWithCart();

        $response = $this->actingAs($this->customer)
            ->from('/cart/checkout')
            ->post('/cart/checkout', $this->checkoutData(['first_name' => '', 'city' => 'Sydney']));

        $response->assertRedirect('/cart/checkout');
        $response->assertSessionHasErrors('first_name');
        $response->assertSessionHasInput('city', 'Sydney');
        $this->assertSame(0, Order::count());
    }

    public function test_postcode_is_required_where_it_is_needed(): void
    {
        $this->customerWithCart();

        $this->actingAs($this->customer)->from('/cart/checkout')
            ->post('/cart/checkout', $this->checkoutData(['zip' => '', 'country' => 'AU', 'state' => 'NSW']))
            ->assertSessionHasErrors('zip');

        $this->actingAs($this->customer)->from('/cart/checkout')
            ->post('/cart/checkout', $this->checkoutData(['zip' => '', 'country' => 'AE', 'state' => 'Dubai']))
            ->assertSessionDoesntHaveErrors('zip');
    }

    public function test_unknown_country_or_payment_method_is_refused(): void
    {
        $this->customerWithCart();

        $this->actingAs($this->customer)->from('/cart/checkout')
            ->post('/cart/checkout', $this->checkoutData(['country' => 'XX', 'payment_method' => 'free_stuff']))
            ->assertSessionHasErrors(['country', 'payment_method']);
    }

    public function test_order_can_be_placed_when_no_delivery_options_exist(): void
    {
        Mail::fake();
        Notification::fake();
        $this->customerWithCart();
        $vendor = User::factory()->create();
        $vendor->assignRole(Role::findOrCreate('vendor'));

        $this->actingAs($this->customer)->post('/cart/checkout', $this->checkoutData())
            ->assertRedirect(route('order.success', Order::firstOrFail()));

        $this->assertSame(1, Order::count());
        $this->assertSame(0, Cart::count());
        $this->assertSame(4, (int) $this->product->fresh()->available_qty);
        Mail::assertQueued(\App\Mail\CustomerOrderConfirmation::class, fn ($mail) => $mail->hasTo($this->customer->email));
        Mail::assertQueued(\App\Mail\VendorOrderNotification::class, fn ($mail) => $mail->hasTo($vendor->email));
        Mail::assertNothingSent();
    }

    public function test_new_order_reaches_each_active_admin_in_the_dashboard(): void
    {
        Mail::fake();
        $this->customerWithCart();
        $adminRole = Role::findOrCreate('admin');
        $adminRole->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('notification_management'));
        $admin = User::factory()->create()->assignRole($adminRole);
        $superAdmin = User::factory()->create()->assignRole($adminRole, Role::findOrCreate('superadmin'));
        $blocked = User::factory()->create(['is_blocked' => true])->assignRole($adminRole);

        $this->actingAs($this->customer)->post('/cart/checkout', $this->checkoutData())->assertRedirect();
        $order = Order::sole();
        foreach ([$admin, $superAdmin] as $recipient) {
            $notice = $recipient->unreadNotifications()->sole();
            $this->assertSame(route('orders.show', $order), $notice->data['action_url']);
            $feed = $this->actingAs($recipient)->getJson(route('notifications.menu'))->assertOk()->assertJsonPath('count', 1);
            $this->assertStringContainsString('href="'.route('orders.show', $order).'"', $feed->json('html'));
            $this->assertStringContainsString($order->orderNumber(), $feed->json('html'));
            Mail::assertQueued(\App\Mail\VendorOrderNotification::class, fn ($mail) => $mail->hasTo($recipient->email));
        }
        $this->assertSame(0, $blocked->notifications()->count());
        $this->assertSame(0, $this->customer->notifications()->count());
        Mail::assertQueued(\App\Mail\VendorOrderNotification::class, 2);
    }

    public function test_repeated_payment_confirmation_announces_an_online_order_once(): void
    {
        Mail::fake();
        config(['services.payhere.merchant_secret' => 'test-secret']);
        $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
        PaymentOption::forceCreate(['name' => 'Card', 'slug' => 'payhere', 'is_active' => true]);
        $this->customerWithCart();

        $this->actingAs($this->customer)->post('/cart/checkout', $this->checkoutData(['payment_method' => 'payhere']))->assertOk();
        $order = Order::sole();
        $this->assertSame(0, $admin->notifications()->count());
        $amount = number_format($order->total_amount, 2, '.', '');
        $notice = [
            'merchant_id' => 'test', 'order_id' => $order->order_uuid, 'payhere_amount' => $amount,
            'payhere_currency' => $order->currency, 'status_code' => '2', 'payment_id' => 'test-payment',
            'md5sig' => strtoupper(md5('test'.$order->order_uuid.$amount.$order->currency.'2'.strtoupper(md5('test-secret')))),
        ];
        $this->post(route('payment.notify'), $notice)->assertOk();
        $this->post(route('payment.notify'), $notice)->assertOk();

        $this->assertTrue($order->fresh()->isPaid());
        $this->assertSame(route('orders.show', $order), $admin->unreadNotifications()->sole()->data['action_url']);
        Mail::assertQueued(\App\Mail\VendorOrderNotification::class, 1);
    }

    public function test_delivery_is_required_when_options_exist_and_priced_by_the_server(): void
    {
        Mail::fake();
        Notification::fake();
        $delivery = DeliveryOption::forceCreate(['delivery_zone_id' => \App\Models\DeliveryZone::forCountry('LK')->id, 'name' => 'Express', 'price' => 15, 'is_active' => true]);
        $this->customerWithCart();

        $this->actingAs($this->customer)->from('/cart/checkout')
            ->post('/cart/checkout', $this->checkoutData())
            ->assertSessionHasErrors('delivery_fee');

        $this->actingAs($this->customer)->post('/cart/checkout', $this->checkoutData(['delivery_fee' => $delivery->id]))->assertSessionHasNoErrors();

        $this->assertEquals(25, Order::firstOrFail()->total_amount);
    }

    public function test_checkout_charges_the_current_price_not_the_saved_one(): void
    {
        Mail::fake();
        Notification::fake();
        $this->customerWithCart(2);
        $this->product->update(['price' => 12]);

        $this->actingAs($this->customer)->post('/cart/checkout', $this->checkoutData());

        $this->assertEquals(24, Order::firstOrFail()->total_amount);
    }

    public function test_unavailable_item_sends_the_customer_back_to_the_cart(): void
    {
        $this->customerWithCart(2);
        $this->product->update(['available_qty' => 1]);

        $this->actingAs($this->customer)->get('/cart/checkout')->assertRedirect('/cart');
        $this->actingAs($this->customer)->post('/cart/checkout', $this->checkoutData())->assertRedirect('/cart');
        $this->assertSame(0, Order::count());

        $this->actingAs($this->customer)->get('/cart')->assertSee('Only 1 left in stock');
    }

    public function test_customers_cannot_start_payment_for_someone_elses_order(): void
    {
        $other = User::factory()->create();
        $other->assignRole('user');
        $order = Order::forceCreate(['user_id' => $other->id, 'customer_info_id' => 0, 'sub_total_amount' => 1, 'delivery_fee' => 0, 'delivery_option_id' => 0, 'delivery_option_name' => '', 'total_amount' => 1, 'payment_status' => 'pending', 'order_status' => 'pending', 'payment_option' => 'stripe']);

        $this->actingAs($this->customer)->post('/stripe/checkout', ['order_id' => $order->order_uuid])->assertNotFound();
    }

    public function test_delivery_follows_the_country_and_can_be_free_over_an_amount(): void
    {
        Mail::fake();
        Notification::fake();
        PaymentOption::forceCreate(['name' => 'Card', 'slug' => 'payhere', 'is_active' => true]);
        $home = \App\Models\DeliveryZone::forCountry('LK');
        $local = DeliveryOption::forceCreate(['delivery_zone_id' => $home->id, 'name' => 'Standard', 'price' => 3, 'free_over' => 15, 'is_active' => true]);
        $australia = \App\Models\DeliveryZone::create(['name' => 'Australia', 'countries' => ['AU', 'NZ']]);
        $air = DeliveryOption::forceCreate(['delivery_zone_id' => $australia->id, 'name' => 'Air mail', 'price' => 40, 'is_active' => true]);
        $this->customerWithCart();

        // A Sri Lankan option cannot be chosen for Australia.
        $aussie = ['first_name' => 'Sam', 'last_name' => 'Lee', 'phone' => '+61 412 345 678', 'address' => '1 George St', 'city' => 'Sydney', 'state' => 'NSW', 'zip' => '2000', 'country' => 'AU', 'payment_method' => 'payhere'];
        $this->actingAs($this->customer)->from('/cart/checkout')
            ->post('/cart/checkout', $this->checkoutData($aussie + ['delivery_fee' => $local->id]))->assertSessionHasErrors('delivery_fee');

        // Checkout shows Australia's options for an Australian address.
        $this->actingAs($this->customer)->post('/cart/checkout', $this->checkoutData($aussie + ['delivery_fee' => $air->id]))->assertOk();
        $this->assertEquals(50, Order::latest('id')->firstOrFail()->total_amount);

        // Sri Lanka: 3 under 15, free from 15.
        Cart::query()->delete();
        $this->customerWithCart(2);
        $this->actingAs($this->customer)->post('/cart/checkout', $this->checkoutData(['delivery_fee' => $local->id]))->assertSessionHasNoErrors();
        $this->assertEquals(20, Order::latest('id')->firstOrFail()->total_amount);
        $this->assertEquals(0, Order::latest('id')->firstOrFail()->delivery_fee);
    }

    public function test_a_country_without_delivery_options_cannot_check_out(): void
    {
        DeliveryOption::forceCreate(['delivery_zone_id' => \App\Models\DeliveryZone::forCountry('LK')->id, 'name' => 'Standard', 'price' => 3, 'is_active' => true]);
        PaymentOption::forceCreate(['name' => 'Card', 'slug' => 'payhere', 'is_active' => true]);
        $this->customerWithCart();

        // Rest of the world has no options, so the United States is refused instead of shipped for free.
        $this->actingAs($this->customer)->from('/cart/checkout')
            ->post('/cart/checkout', $this->checkoutData(['country' => 'US', 'state' => 'NY', 'zip' => '10001', 'payment_method' => 'payhere']))
            ->assertSessionHasErrors(['country' => 'Sorry, we do not deliver to United States yet. Please contact us.']);
        $this->assertSame(0, Order::count());
    }
}
