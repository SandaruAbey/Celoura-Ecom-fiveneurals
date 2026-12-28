<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Currency;
use App\Models\CustomerInfo;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

/**
 * What customers see: prices in their currency, chosen by them or guessed from their country.
 */
class StoreCurrencyTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private Product $product;

    private Currency $usd;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        $owner = User::factory()->create();
        $category = Category::forceCreate(['name' => 'Spices', 'slug' => 'spices', 'is_active' => true, 'created_by' => $owner->id]);
        // 1,250 at 300 to the dollar is 4.17, shown as 4.99.
        $this->product = Product::forceCreate([
            'name' => 'Cinnamon Quills', 'category_id' => $category->id, 'price' => 1250, 'available_qty' => '20',
            'is_active' => true, 'is_stock_available' => true, 'created_by' => $owner->id,
        ]);
        $this->usd = Currency::create(['code' => 'USD', 'name' => 'United States Dollar', 'symbol' => '$', 'base_per_unit' => 300, 'rounding' => 'ninety_nine', 'is_active' => true]);
    }

    private function productPage(array $headers = [], array $cookies = [])
    {
        $request = $this->withHeaders($headers);
        foreach ($cookies as $name => $value) {
            $request = $request->withCookie($name, $value);
        }

        return $request->get(route('product.show', $this->product->id))->assertOk();
    }

    public function test_the_country_decides_the_first_currency(): void
    {
        $this->productPage(['Accept-Language' => 'en-AU,en;q=0.9'])->assertSee('<small>$</small><span data-detail-now>4.99', false);
        $this->productPage(['Accept-Language' => 'si-LK'])->assertSee('<small>Rs</small><span data-detail-now>1,250.00', false);
        $this->productPage(['Accept-Language' => 'en'])->assertSee('<small>Rs</small>', false);
        $this->productPage(['CF-IPCountry' => 'US', 'Accept-Language' => 'si-LK'])->assertSee('<small>$</small>', false);
    }

    public function test_a_country_with_its_own_currency_gets_it_once_it_is_on(): void
    {
        $aud = Currency::create(['code' => 'AUD', 'name' => 'Australian Dollar', 'symbol' => 'A$', 'base_per_unit' => 200, 'rounding' => 'exact', 'is_active' => false]);

        $this->productPage(['Accept-Language' => 'en-AU'])->assertSee('<small>$</small>', false);

        $aud->update(['is_active' => true]);
        $this->productPage(['Accept-Language' => 'en-AU'])->assertSee('<small>A$</small><span data-detail-now>6.25', false);
    }

    public function test_a_saved_address_beats_the_browser_language(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('user');
        CustomerInfo::forceCreate(['user_id' => $customer->id, 'country' => 'AU']);

        $this->actingAs($customer);
        $this->productPage(['Accept-Language' => 'si-LK'])->assertSee('<small>$</small>', false);
    }

    public function test_the_switcher_choice_is_kept_and_wins(): void
    {
        $this->from('/')->post('/currency', ['code' => 'usd'])->assertRedirect('/')->assertCookie('currency', 'USD');
        $this->productPage(['Accept-Language' => 'si-LK'], ['currency' => 'USD'])->assertSee('<small>$</small>', false);

        // A code that is not offered clears the choice.
        $this->from('/')->post('/currency', ['code' => 'XYZ'])->assertCookieExpired('currency');

        // A choice of a currency since switched off falls back to the country's.
        $this->usd->update(['is_active' => false]);
        $this->productPage(['Accept-Language' => 'en-AU'], ['currency' => 'USD'])->assertSee('<small>Rs</small>', false);
    }

    public function test_the_switcher_shows_only_with_more_than_one_currency(): void
    {
        $this->get('/')->assertSee('name="code"', false)->assertSee('<option value="USD"', false);

        $this->usd->update(['is_active' => false]);
        $this->get('/')->assertDontSee('name="code"', false);
    }

    public function test_cards_suggestions_and_sizes_use_the_currency(): void
    {
        $this->withCookie('currency', 'USD')->get('/')->assertOk()->assertSee('$4.99');

        $this->withCookie('currency', 'USD')->getJson('/search/suggestions?q=Cinna')->assertOk()->assertSee('$4.99');
    }

    public function test_cart_totals_add_up_the_prices_shown(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('user');
        $line = Cart::create(['user_id' => $customer->id, 'product_id' => $this->product->id, 'quantity' => 3, 'price' => 1250, 'total' => 3750, 'status' => 'pending']);

        // Three at $4.99 is $14.97, not 3,750 / 300 = $12.50 rounded.
        $this->actingAs($customer)->withCookie('currency', 'USD')->get('/cart')->assertOk()
            ->assertSee('$4.99')->assertSee('$14.97');

        $this->actingAs($customer)->withCookie('currency', 'USD')
            ->postJson(route('cart.update', $line->id), ['quantity' => 2])
            ->assertOk()->assertJson(['total' => '$9.98', 'cartTotal' => '$9.98']);
    }

    public function test_the_price_filter_works_in_the_customer_currency(): void
    {
        Product::forceCreate([
            'name' => 'Saffron Threads', 'category_id' => $this->product->category_id, 'price' => 30000, 'available_qty' => '5',
            'is_active' => true, 'is_stock_available' => true, 'created_by' => $this->product->created_by,
        ]);

        // Up to $10 is up to 3,000 in the base: the cinnamon, not the saffron.
        $found = $this->withCookie('currency', 'USD')->get('/search?max_price=10')->assertOk()->viewData('products');
        $this->assertSame(['Cinnamon Quills'], collect($found->items())->pluck('name')->all());
    }

    public function test_reports_count_other_currencies_at_the_order_rate(): void
    {
        $buyer = User::factory()->create();
        $buyer->assignRole('user');
        Order::forceCreate([
            'customer_info_id' => CustomerInfo::forceCreate(['user_id' => $buyer->id, 'is_order_copy' => true])->id,
            'user_id' => $buyer->id, 'sub_total_amount' => 10, 'total_amount' => 10, 'currency' => 'USD', 'exchange_rate' => 300,
            'order_status' => 'pending', 'payment_status' => 'paid', 'payment_option' => 'payhere',
        ]);
        // The rate changes later. The order keeps its own.
        $this->usd->update(['base_per_unit' => 400]);

        $order = Order::firstOrFail();
        $this->assertSame('$10.00', $order->money($order->total_amount));
        $this->assertSame(3000.0, $order->inBase($order->total_amount));

        // The test client sends an American browser language by default, so ask for the base currency.
        $this->actingAs($buyer)->withCookie('currency', 'LKR')->get('/my-profile')->assertOk()->assertSee('Rs 3,000.00');
    }
}
