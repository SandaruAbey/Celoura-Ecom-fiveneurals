<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\CustomerInfo;
use App\Models\DeliveryOption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderLog;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Support\GuestCart;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class AccountPagesTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private User $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        $this->customer = $this->customer();

        $category = Category::forceCreate(['name' => 'Spices', 'slug' => 'spices', 'is_active' => true, 'created_by' => $this->customer->id]);
        $this->product = Product::forceCreate([
            'name' => 'Cinnamon',
            'description' => 'A spice',
            'price' => 10,
            'is_active' => true,
            'category_id' => $category->id,
            'created_by' => $this->customer->id,
            'is_stock_available' => true,
            'available_qty' => 5,
            'is_sell_as_a_single_item' => false,
        ]);

        PaymentOption::query()->delete();
        PaymentOption::forceCreate(['name' => 'Cash on Delivery', 'slug' => 'cash_on_delivery', 'is_active' => true]);
        // Orders to Australia are paid by card. Cash on delivery is for Sri Lankan addresses.
        PaymentOption::forceCreate(['name' => 'Card', 'slug' => 'payhere', 'is_active' => true]);
        DeliveryOption::query()->delete();
    }

    private function customer(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole('user');

        return $user;
    }

    private function address(User $user, array $attributes = []): CustomerInfo
    {
        return CustomerInfo::create($attributes + [
            'user_id' => $user->id,
            'first_name' => 'Charlotte',
            'last_name' => 'Nguyen',
            'phone' => '+61 400 123 456',
            'address' => '12 Harbour Street',
            'city' => 'Surry Hills',
            'state' => 'NSW',
            'zip' => '2010',
            'country' => 'AU',
        ]);
    }

    private function order(User $user, array $attributes = []): Order
    {
        $info = CustomerInfo::where('user_id', $user->id)->first() ?? $this->address($user);

        $order = Order::create($attributes + [
            'user_id' => $user->id,
            'customer_info_id' => $info->id,
            'order_status' => 'pending',
            'payment_status' => 'pending',
            'payment_option' => 'cash_on_delivery',
            'sub_total_amount' => 20,
            'delivery_fee' => 5,
            'total_amount' => 25,
        ]);

        OrderItem::forceCreate(['order_id' => $order->id, 'product_id' => $this->product->id, 'price' => 10, 'quantity' => 2, 'total' => 20]);

        return $order;
    }

    private function guestLine(string $token = 'guest-token'): Cart
    {
        return Cart::create([
            'guest_token' => $token,
            'product_id' => $this->product->id,
            'quantity' => 2,
            'price' => 10,
            'total' => 20,
            'status' => 'pending',
        ]);
    }

    private function validAddress(array $changes = []): array
    {
        return $changes + [
            'first_name' => 'Charlotte',
            'last_name' => 'Nguyen',
            'phone' => '+61 400 123 456',
            'address' => '12 Harbour Street',
            'address_line2' => 'Unit 4',
            'city' => 'Surry Hills',
            'state' => 'NSW',
            'zip' => '2010',
            'country' => 'AU',
        ];
    }

    private function signedVerifyUrl(User $user, int $minutes = 60): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutes), ['id' => $user->id, 'hash' => sha1($user->email)]);
    }

    // ---- Login and register ----

    public function test_auth_pages_use_the_store_layout_without_the_old_template_files(): void
    {
        foreach (['/login', '/register', '/forgot-password', '/reset-password/token?email=a@b.c'] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee('celoura-auth-card', false)
                ->assertSee('celouraMainNav', false)
                ->assertDontSee('ic_logo.png', false)
                ->assertDontSee('assets/vendor', false)
                ->assertDontSee('recaptcha/api.js', false);
        }
    }

    public function test_recaptcha_and_google_appear_only_when_switched_on(): void
    {
        $this->get('/login')->assertDontSee('auth/google', false);
        $this->get('/register')->assertDontSee('auth/google', false);

        Setting::query()->update(['enable_recaptcha' => true, 'recaptcha_site_key' => 'site-key', 'google_signin_enable' => true]);

        foreach (['/login', '/register'] as $page) {
            $this->get($page)
                ->assertSee('data-sitekey="site-key"', false)
                ->assertSee('recaptcha/api.js', false)
                ->assertSee('auth/google', false);
        }
    }

    public function test_remember_me_is_sent_by_the_login_form(): void
    {
        $this->get('/login')->assertSee('name="remember"', false);

        $this->post('/login', ['email' => $this->customer->email, 'password' => 'password', 'remember' => '1']);

        $this->assertAuthenticatedAs($this->customer);
        $this->assertNotNull($this->customer->fresh()->remember_token);
    }

    public function test_a_guest_at_checkout_logs_in_returns_to_checkout_and_keeps_the_cart(): void
    {
        $this->guestLine();

        $this->withCookie(GuestCart::COOKIE, 'guest-token')->get(route('cart.checkout'))->assertRedirect(route('login'));

        $this->get('/login')->assertSee('Your cart is saved');
        $this->get('/register')->assertSee('Your cart is saved');

        $this->withCookie(GuestCart::COOKIE, 'guest-token')
            ->post('/login', ['email' => $this->customer->email, 'password' => 'password'])
            ->assertRedirect(route('cart.checkout'));

        $this->assertSame(1, Cart::where('user_id', $this->customer->id)->count());
        $this->assertSame(0, Cart::where('guest_token', 'guest-token')->count());
    }

    public function test_registering_moves_the_guest_cart_into_the_account_at_once(): void
    {
        Notification::fake();
        $this->guestLine();

        $response = $this->withCookie(GuestCart::COOKIE, 'guest-token')->post('/register', [
            'name' => 'New Customer',
            'email' => 'New.Customer@Example.com',
            'password' => 'Sup3r-Secret-Pass!',
            'password_confirmation' => 'Sup3r-Secret-Pass!',
        ]);

        $user = User::where('email', 'new.customer@example.com')->firstOrFail();
        $response->assertRedirect('/send-verify-email/new.customer@example.com');
        $response->assertSessionHas('cart_saved', true);
        $response->assertCookieExpired(GuestCart::COOKIE);

        $this->assertGuest();
        $this->assertSame(1, Cart::where('user_id', $user->id)->count());
        $this->assertSame(0, Cart::where('guest_token', 'guest-token')->count());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verifying_on_another_device_then_logging_in_goes_to_checkout_with_the_cart(): void
    {
        Notification::fake();
        $this->guestLine();
        $this->withCookie(GuestCart::COOKIE, 'guest-token')->post('/register', [
            'name' => 'New Customer',
            'email' => 'new@example.com',
            'password' => 'Sup3r-Secret-Pass!',
            'password_confirmation' => 'Sup3r-Secret-Pass!',
        ]);
        $user = User::where('email', 'new@example.com')->firstOrFail();

        // A different browser: no guest cookie and no session.
        $this->flushSession();
        $this->disableCookieEncryption();
        $this->withUnencryptedCookies([]);
        $this->withCookies([]);

        $this->get($this->signedVerifyUrl($user))->assertRedirect(route('login'));
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->post('/login', ['email' => 'new@example.com', 'password' => 'Sup3r-Secret-Pass!'])
            ->assertRedirect(route('cart.checkout'));

        $this->get(route('cart.checkout'))->assertOk()->assertSee('Cinnamon');
    }

    public function test_a_failed_registration_keeps_the_guest_cart(): void
    {
        Notification::shouldReceive('send')->andThrow(new \RuntimeException('Mail server down'));
        $this->guestLine();

        $response = $this->withCookie(GuestCart::COOKIE, 'guest-token')->from('/register')->post('/register', [
            'name' => 'New Customer',
            'email' => 'new@example.com',
            'password' => 'Sup3r-Secret-Pass!',
            'password_confirmation' => 'Sup3r-Secret-Pass!',
        ]);

        $response->assertRedirect('/register')->assertSessionHas('error');
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
        $this->assertSame(1, Cart::where('guest_token', 'guest-token')->count());
        $this->assertFalse(collect($response->headers->getCookies())->contains(fn ($cookie) => $cookie->getName() === GuestCart::COOKIE));
    }

    public function test_a_customer_who_has_not_verified_is_offered_a_new_link_at_login(): void
    {
        $user = $this->customer(['email_verified_at' => null]);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHas('unverified_email', $user->email);

        $this->assertGuest();
        $this->get('/login')->assertSee('Send a new verification link');
    }

    public function test_a_logged_out_customer_can_ask_for_another_verification_link_once_a_minute(): void
    {
        Notification::fake();
        $user = $this->customer(['email_verified_at' => null]);

        $this->post(route('verification.resend'), ['email' => $user->email])->assertSessionHas('status', 'verification-link-sent');
        $this->post(route('verification.resend'), ['email' => $user->email])->assertSessionHas('status', 'verification-link-sent');
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);

        $this->travel(61)->seconds();
        $this->post(route('verification.resend'), ['email' => $user->email]);
        Notification::assertSentToTimes($user, VerifyEmail::class, 2);
    }

    public function test_the_resend_reply_does_not_reveal_who_has_an_account(): void
    {
        Notification::fake();

        $this->post(route('verification.resend'), ['email' => 'nobody@example.com'])->assertSessionHas('status', 'verification-link-sent');
        $this->post(route('verification.resend'), ['email' => $this->customer->email])->assertSessionHas('status', 'verification-link-sent');

        Notification::assertNothingSent();
    }

    public function test_an_expired_verification_link_offers_a_new_one(): void
    {
        $user = $this->customer(['email_verified_at' => null]);

        $this->get($this->signedVerifyUrl($user, -1))
            ->assertRedirect('/send-verify-email/' . $user->email)
            ->assertSessionHas('danger');

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_a_made_up_verification_link_does_not_reveal_the_email_address(): void
    {
        $user = $this->customer(['email_verified_at' => null]);

        $this->get(route('verification.verify', ['id' => $user->id, 'hash' => 'wrong']))->assertForbidden();

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_a_blocked_customer_cannot_get_in_with_google(): void
    {
        $blocked = $this->customer(['is_blocked' => true, 'google_id' => 'google-1']);
        Socialite::shouldReceive('driver->user')->andReturn(new class
        {
            public function getId() { return 'google-1'; }

            public function getEmail() { return 'someone@example.com'; }

            public function getName() { return 'Someone'; }

            public function getAvatar() { return null; }
        });

        $this->get(route('auth.google.callback'))->assertRedirect(route('login'))->assertSessionHas('danger');

        $this->assertGuest();
        $this->assertNull($blocked->fresh()->last_login_at ?? null);
    }

    // ---- Logout ----

    public function test_logging_out_needs_a_post_request(): void
    {
        $this->actingAs($this->customer)->get('/logout')->assertRedirect('/');
        $this->assertAuthenticatedAs($this->customer);

        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_an_expired_form_returns_the_customer_with_a_message_and_their_typing_but_no_password(): void
    {
        Route::post('/test-expired', fn () => throw new TokenMismatchException)->middleware('web');

        $this->from('/login')->post('/test-expired', ['email' => 'a@b.c', 'password' => 'secret'])
            ->assertRedirect('/login')
            ->assertSessionHas('warning')
            ->assertSessionHasInput('email', 'a@b.c')
            ->assertSessionMissing('_old_input.password');

        $this->postJson('/test-expired')->assertStatus(419);
    }

    // ---- 404 ----

    public function test_an_unknown_address_shows_the_404_page_with_the_customer_still_logged_in(): void
    {
        Cart::create(['user_id' => $this->customer->id, 'product_id' => $this->product->id, 'quantity' => 1, 'price' => 10, 'total' => 10, 'status' => 'pending']);

        $this->actingAs($this->customer)->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('Page Not Found')
            ->assertSee($this->customer->name)
            ->assertSee(route('search'), false);
    }

    public function test_a_missing_product_shows_the_same_404_page(): void
    {
        $this->get('/product/999999')->assertNotFound()->assertSee('Page Not Found');
    }

    public function test_a_missing_image_does_not_start_a_session(): void
    {
        $this->get('/assets/img/nothing-here.png')->assertNotFound()->assertCookieMissing(config('session.cookie'));
    }

    // ---- Account ----

    public function test_account_pages_need_a_customer_account(): void
    {
        $this->get('/my-profile')->assertRedirect(route('login'));
        $this->get('/my-orders')->assertRedirect(route('login'));

        Role::findOrCreate('admin');
        $staff = User::factory()->create();
        $staff->assignRole('admin');

        $this->actingAs($staff)->get('/my-profile')->assertForbidden();
        $this->actingAs($staff)->get('/my-orders')->assertForbidden();
    }

    public function test_each_address_opens_the_right_pane(): void
    {
        $this->actingAs($this->customer);

        $active = fn (string $tab) => 'is-active" href="' . match ($tab) {
            'dashboard' => route('my.profile'),
            'orders' => route('my.orders'),
            default => route('my.profile', ['tab' => $tab]),
        };

        $this->get('/my-profile')->assertSee($active('dashboard'), false);
        $this->get('/my-orders')->assertSee($active('orders'), false);
        $this->get('/my-profile?tab=address')->assertSee($active('address'), false);
        $this->get('/my-profile?tab=details')->assertSee($active('details'), false);
        $this->get('/my-profile?tab=nonsense')->assertOk()->assertSee($active('dashboard'), false);
    }

    public function test_orders_list_real_orders_of_this_customer_only(): void
    {
        $mine = $this->order($this->customer, ['total_amount' => 111]);
        $paid = $this->order($this->customer, ['payment_option' => 'stripe', 'payment_status' => 'paid', 'total_amount' => 222]);
        $abandoned = $this->order($this->customer, ['payment_option' => 'stripe', 'payment_status' => 'pending', 'total_amount' => 333]);
        $other = $this->order($this->customer(), ['total_amount' => 444]);

        $page = $this->actingAs($this->customer)->get('/my-orders')->assertOk();

        $page->assertSee('sfOrder' . $mine->order_uuid, false)
            ->assertSee('sfOrder' . $paid->order_uuid, false)
            ->assertDontSee('sfOrder' . $abandoned->order_uuid, false)
            ->assertDontSee('sfOrder' . $other->order_uuid, false);
    }

    public function test_orders_filter_by_status_including_processing_and_both_spellings_of_cancelled(): void
    {
        $pending = $this->order($this->customer, ['order_status' => 'pending']);
        $shipped = $this->order($this->customer, ['order_status' => 'shipped']);
        $cancelled = $this->order($this->customer, ['order_status' => 'cancelled']);
        $canceled = $this->order($this->customer, ['order_status' => 'canceled']);

        $this->actingAs($this->customer);

        $this->get('/my-orders?status=pending')->assertSee('sfOrder' . $pending->order_uuid, false)->assertDontSee('sfOrder' . $shipped->order_uuid, false);
        $this->get('/my-orders?status=shipped')->assertSee('sfOrder' . $shipped->order_uuid, false)->assertDontSee('sfOrder' . $pending->order_uuid, false);
        $this->get('/my-orders?status=cancelled')->assertSee('sfOrder' . $cancelled->order_uuid, false)->assertSee('sfOrder' . $canceled->order_uuid, false);
        $this->get('/my-orders?status=delivered')->assertSee('No orders here')->assertDontSee('No orders yet');
        $this->get('/my-orders?status=nonsense')->assertSee('sfOrder' . $pending->order_uuid, false)->assertSee('sfOrder' . $shipped->order_uuid, false);
    }

    public function test_order_paging_keeps_the_filter_and_the_orders_pane(): void
    {
        foreach (range(1, 12) as $index) {
            $this->order($this->customer, ['order_status' => 'shipped']);
        }

        $this->actingAs($this->customer)->get('/my-orders?status=shipped')
            ->assertSee(route('my.orders', ['status' => 'shipped', 'page' => 2]));

        $this->get('/my-orders?status=shipped&page=2')->assertOk()->assertSee('is-active" href="' . e(route('my.orders', ['status' => 'shipped', 'page' => 2])), false);
    }

    public function test_a_customer_with_no_orders_sees_an_empty_state(): void
    {
        $this->actingAs($this->customer)->get('/my-orders')->assertSee('No orders yet')->assertDontSee('sf-order-filter', false);
    }

    public function test_a_deleted_product_does_not_break_the_orders_page(): void
    {
        $order = $this->order($this->customer);
        OrderItem::where('order_id', $order->id)->update(['product_id' => 999999]);

        $this->actingAs($this->customer)->get('/my-orders')->assertOk()->assertSee('Product no longer available');
        $this->get(route('order.success', $order->order_uuid))->assertOk()->assertSee('Product no longer available');
    }

    public function test_the_order_count_includes_card_orders_and_the_total_leaves_out_cancelled(): void
    {
        $this->order($this->customer, ['total_amount' => 100]);
        $this->order($this->customer, ['payment_option' => 'stripe', 'payment_status' => 'paid', 'total_amount' => 50]);
        $this->order($this->customer, ['order_status' => 'cancelled', 'total_amount' => 1000]);

        $this->actingAs($this->customer)->get('/my-profile')->assertSee('Rs 150.00');

        // The admin customer page reads the same relations.
        $this->assertSame(3, $this->customer->filteredOrders()->count());
    }

    // ---- Address ----

    public function test_an_australian_can_save_an_address_and_checkout_uses_it(): void
    {
        $this->actingAs($this->customer)
            ->post(route('my.profile.address'), $this->validAddress())
            ->assertRedirect(route('my.profile', ['tab' => 'address']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('customer_infos', ['user_id' => $this->customer->id, 'state' => 'NSW', 'country' => 'AU', 'zip' => '2010', 'address' => '12 Harbour Street, Unit 4']);

        $this->get('/my-profile?tab=address')->assertSee('12 Harbour Street, Unit 4')->assertSee('Australia');

        Cart::create(['user_id' => $this->customer->id, 'product_id' => $this->product->id, 'quantity' => 1, 'price' => 10, 'total' => 10, 'status' => 'pending']);
        $this->get(route('cart.checkout'))->assertOk()->assertSee('value="12 Harbour Street, Unit 4"', false)->assertSee('value="2010"', false);
    }

    public function test_the_address_form_has_the_same_countries_and_states_as_checkout_and_none_of_the_old_ones(): void
    {
        $this->actingAs($this->customer)->get('/my-profile?tab=address')
            ->assertSee('New South Wales')
            ->assertSee('New Zealand')
            ->assertSee('<option value="AU" selected>', false)
            ->assertDontSee('Abu Dhabi')
            ->assertDontSee('Umm Al Quwain');
    }

    public function test_a_phone_number_can_be_as_long_as_at_checkout(): void
    {
        $this->actingAs($this->customer);

        $this->post(route('my.profile.address'), $this->validAddress(['phone' => str_repeat('1', 30)]))->assertSessionHasNoErrors();
        $this->post(route('my.profile.address'), $this->validAddress(['phone' => str_repeat('1', 31)]))->assertSessionHasErrors('phone');
    }

    public function test_postcode_rules_follow_the_country_and_mistakes_keep_what_was_typed(): void
    {
        $this->actingAs($this->customer);

        $this->post(route('my.profile.address'), $this->validAddress(['zip' => '', 'city' => 'Typed Suburb']))
            ->assertRedirect(route('my.profile', ['tab' => 'address']))
            ->assertSessionHasErrors('zip')
            ->assertSessionHasInput('city', 'Typed Suburb');

        $this->get('/my-profile?tab=address')->assertSee('Please enter your postcode')->assertSee('value="Typed Suburb"', false);

        $this->post(route('my.profile.address'), $this->validAddress(['country' => 'AE', 'zip' => '', 'state' => 'Dubai']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customer_infos', ['user_id' => $this->customer->id, 'country' => 'AE', 'state' => 'Dubai']);

        $this->post(route('my.profile.address'), $this->validAddress(['country' => 'Narnia']))->assertSessionHasErrors('country');
    }

    public function test_a_new_customer_is_invited_to_add_an_address(): void
    {
        $this->actingAs($this->customer)->get('/my-profile?tab=address')->assertSee('Add address');
    }

    // ---- Account details ----

    public function test_a_customer_can_change_their_name_but_not_their_email(): void
    {
        $email = $this->customer->email;

        $this->actingAs($this->customer)
            ->post(route('my.profile.update'), ['name' => 'New Name', 'email' => 'hacked@example.com'])
            ->assertRedirect(route('my.profile', ['tab' => 'details']));

        $this->assertSame('New Name', $this->customer->fresh()->name);
        $this->assertSame($email, $this->customer->fresh()->email);

        $this->post(route('my.profile.update'), ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_password_can_be_changed_with_the_current_one(): void
    {
        $this->actingAs($this->customer);

        $this->post(route('my.profile.password.update'), ['current_password' => 'wrong', 'password' => 'Another-Pass-1', 'password_confirmation' => 'Another-Pass-1'])
            ->assertRedirect(route('my.profile', ['tab' => 'details']))
            ->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $this->customer->fresh()->password));

        $this->post(route('my.profile.password.update'), ['current_password' => 'password', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');

        $this->post(route('my.profile.password.update'), ['current_password' => 'password', 'password' => 'Another-Pass-1', 'password_confirmation' => 'Another-Pass-1'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
        $this->assertTrue(Hash::check('Another-Pass-1', $this->customer->fresh()->password));
    }

    public function test_a_google_only_customer_can_set_a_first_password(): void
    {
        $user = $this->customer(['password' => null, 'google_id' => 'google-2']);

        $this->actingAs($user)->get('/my-profile?tab=details')->assertSee('Set a Password')->assertDontSee('name="current_password"', false);

        $this->post(route('my.profile.password.update'), ['password' => 'Another-Pass-1', 'password_confirmation' => 'Another-Pass-1'])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Another-Pass-1', $user->fresh()->password));
    }

    public function test_changing_a_photo_replaces_a_custom_one_and_never_deletes_a_shared_default(): void
    {
        $folder = public_path('assets/img/avatars');
        $this->assertFileExists($folder . '/avt3.png');
        $this->customer->update(['profile_picture' => 'avt3.png']);

        $this->actingAs($this->customer)
            ->post(route('my.profile.avatar'), ['profile_picture' => UploadedFile::fake()->image('me.png', 40, 40)])
            ->assertRedirect(route('my.profile', ['tab' => 'details']))
            ->assertSessionHasNoErrors();

        $first = $this->customer->fresh()->profile_picture;
        $this->assertNotSame('avt3.png', $first);
        $this->assertFileExists($folder . '/avt3.png');
        $this->assertFileExists($folder . '/' . $first);

        $this->post(route('my.profile.avatar'), ['profile_picture' => UploadedFile::fake()->image('me2.jpg', 40, 40)])->assertSessionHasNoErrors();
        $second = $this->customer->fresh()->profile_picture;
        $this->assertFileDoesNotExist($folder . '/' . $first);

        unlink($folder . '/' . $second);
    }

    public function test_a_file_that_is_not_a_photo_is_refused_with_a_message(): void
    {
        $this->actingAs($this->customer)
            ->post(route('my.profile.avatar'), ['profile_picture' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertRedirect(route('my.profile', ['tab' => 'details']))
            ->assertSessionHasErrors('profile_picture');

        $this->post(route('my.profile.avatar'), [])->assertSessionHasErrors('profile_picture');
    }

    // ---- Order success ----

    public function test_only_the_owner_can_see_an_order(): void
    {
        $order = $this->order($this->customer());

        $this->actingAs($this->customer)->get(route('order.success', $order->order_uuid))->assertForbidden();
        $this->get(route('order.success', 999999))->assertNotFound();
    }

    public function test_the_order_page_shows_real_details_and_nothing_made_up(): void
    {
        $this->address($this->customer, ['city' => 'Surry Hills', 'zip' => '2010', 'state' => 'NSW']);
        $order = $this->order($this->customer, ['order_status' => 'shipped', 'delivery_option_name' => 'Express']);
        OrderLog::create(['order_id' => $order->id, 'status' => 'shipped', 'user_id' => $this->customer->id, 'created_at' => '2026-03-14 10:00:00']);

        $this->actingAs($this->customer)->get(route('order.success', $order->order_uuid))
            ->assertOk()
            ->assertSee($order->orderNumber())
            ->assertSee('12 Harbour Street')
            ->assertSee('Surry Hills, NSW 2010')
            ->assertSee('Australia')
            ->assertSee('Shipped')
            ->assertSee('14 March 2026')
            ->assertSee('Express')
            ->assertSee('Rs 25.00')
            ->assertSee('Thank you for your order')
            ->assertDontSee('123 Main Street')
            ->assertDontSee('New York')
            ->assertDontSee('NY 10001')
            ->assertDontSee('business days')
            ->assertDontSee('confetti');
    }

    public function test_an_unpaid_card_order_is_not_called_a_success(): void
    {
        $order = $this->order($this->customer, ['payment_option' => 'stripe', 'payment_status' => 'pending']);

        $this->actingAs($this->customer)->get(route('order.success', $order->order_uuid))
            ->assertSee('Your payment is not complete')
            ->assertDontSee('Thank you for your order');
    }

    public function test_placing_an_order_ends_on_the_order_page(): void
    {
        Cart::create(['user_id' => $this->customer->id, 'product_id' => $this->product->id, 'quantity' => 1, 'price' => 10, 'total' => 10, 'status' => 'pending']);

        $response = $this->actingAs($this->customer)->post(route('cart.checkout.process'), $this->validAddress([
            'payment_method' => 'cash_on_delivery', 'phone' => '+94 77 123 4567', 'address' => '12 Galle Road', 'address_line2' => '',
            'city' => 'Colombo', 'state' => 'Western', 'zip' => '00300', 'country' => 'LK',
        ]));

        $order = Order::where('user_id', $this->customer->id)->firstOrFail();
        $response->assertRedirect(route('order.success', $order->order_uuid));
        $this->get(route('order.success', $order->order_uuid))->assertOk()->assertSee('Thank you for your order');
    }

    // ---- Each order keeps its own address ----

    private function placeOrder(array $address = []): Order
    {
        Cart::create(['user_id' => $this->customer->id, 'product_id' => $this->product->id, 'quantity' => 1, 'price' => 10, 'total' => 10, 'status' => 'pending']);

        $this->actingAs($this->customer)->post(route('cart.checkout.process'), $this->validAddress($address + ['payment_method' => 'payhere']))
            ->assertSessionHasNoErrors();

        // Paid by card, so it counts as placed.
        $order = Order::where('user_id', $this->customer->id)->latest('id')->firstOrFail();
        $order->update(['payment_status' => 'paid']);

        return $order;
    }

    public function test_changing_the_saved_address_does_not_change_an_earlier_order(): void
    {
        $order = $this->placeOrder(['city' => 'Surry Hills']);

        $this->post(route('my.profile.address'), $this->validAddress(['city' => 'Melbourne', 'state' => 'VIC', 'zip' => '3000']))->assertSessionHasNoErrors();

        $this->assertSame('Surry Hills', $order->fresh()->customerInfo->city);
        $this->get(route('order.success', $order->order_uuid))->assertSee('Surry Hills')->assertDontSee('Melbourne');
        $this->get('/my-orders')->assertSee('Surry Hills');
        $this->get('/my-profile?tab=address')->assertSee('Melbourne');
    }

    public function test_a_new_order_to_another_address_does_not_change_an_earlier_order(): void
    {
        $first = $this->placeOrder(['city' => 'Surry Hills']);
        $second = $this->placeOrder(['city' => 'Melbourne', 'state' => 'VIC', 'zip' => '3000']);

        $this->assertSame('Surry Hills', $first->fresh()->customerInfo->city);
        $this->assertSame('Melbourne', $second->fresh()->customerInfo->city);
        $this->assertNotSame($first->customer_info_id, $second->customer_info_id);
    }

    public function test_checkout_keeps_one_saved_address_and_offers_the_latest_one_next_time(): void
    {
        $this->placeOrder(['city' => 'Surry Hills']);
        $this->placeOrder(['city' => 'Melbourne', 'state' => 'VIC', 'zip' => '3000']);

        $this->assertSame(1, CustomerInfo::where('user_id', $this->customer->id)->where('is_order_copy', false)->count());
        $this->assertSame(3, CustomerInfo::where('user_id', $this->customer->id)->count());
        $this->assertSame('Melbourne', $this->customer->fresh()->customerInfo->city);
        $this->assertFalse($this->customer->fresh()->customerInfo->is_order_copy);

        Cart::create(['user_id' => $this->customer->id, 'product_id' => $this->product->id, 'quantity' => 1, 'price' => 10, 'total' => 10, 'status' => 'pending']);
        $this->get(route('cart.checkout'))->assertSee('value="Melbourne"', false);
    }

    public function test_saving_an_address_never_edits_an_order_copy(): void
    {
        $order = $this->placeOrder(['city' => 'Surry Hills']);
        CustomerInfo::where('user_id', $this->customer->id)->where('is_order_copy', false)->delete();

        $this->post(route('my.profile.address'), $this->validAddress(['city' => 'Melbourne', 'state' => 'VIC', 'zip' => '3000']))->assertSessionHasNoErrors();

        $this->assertSame('Surry Hills', $order->fresh()->customerInfo->city);
        $this->assertSame('Melbourne', $this->customer->fresh()->customerInfo->city);
    }

    public function test_existing_orders_are_given_their_own_copy_by_the_migration(): void
    {
        $order = $this->order($this->customer);
        $savedId = $order->customer_info_id;

        $migration = require database_path('migrations/2026_11_05_150000_add_is_order_copy_to_customer_infos_table.php');
        $migration->copyExistingOrders();

        $copy = $order->fresh()->customerInfo;
        $this->assertNotSame($savedId, $copy->id);
        $this->assertTrue($copy->is_order_copy);
        $this->assertSame('12 Harbour Street', $copy->address);
        $this->assertSame($savedId, $this->customer->fresh()->customerInfo->id);

        // Running it again changes nothing.
        $migration->copyExistingOrders();
        $this->assertSame($copy->id, $order->fresh()->customer_info_id);
    }

    // ---- Small page checks ----

    public function test_the_pending_approval_page_is_found_on_case_sensitive_servers(): void
    {
        $this->assertContains('user', scandir(resource_path('views')));
        $this->assertContains('on-pending.blade.php', scandir(resource_path('views/user')));

        $this->get('/on-pending')->assertOk()->assertSee('Pending approval');
    }

    public function test_the_check_your_email_page_says_the_cart_is_saved_only_after_registering(): void
    {
        $this->get('/send-verify-email/a@example.com')->assertOk()->assertSee('a@example.com')->assertDontSee('Your cart is saved');

        $this->withSession(['cart_saved' => true])->get('/send-verify-email/a@example.com')->assertSee('Your cart is saved');
    }
}
