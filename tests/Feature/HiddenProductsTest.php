<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

/**
 * Hiding a category or a product takes it off the whole store.
 */
class HiddenProductsTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private User $customer;

    private Category $open;

    private Category $closed;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        Role::findOrCreate('admin');
        $this->customer = User::factory()->create();
        $this->customer->assignRole('user');

        $this->open = Category::forceCreate(['name' => 'Open Shelf', 'slug' => 'open-shelf', 'is_active' => true, 'created_by' => 1]);
        $this->closed = Category::forceCreate(['name' => 'Closed Shelf', 'slug' => 'closed-shelf', 'is_active' => false, 'created_by' => 1]);
    }

    private function product(string $name, Category $category, array $extra = []): Product
    {
        return Product::forceCreate($extra + [
            'name' => $name,
            'description' => 'A spice',
            'price' => 100,
            'category_id' => $category->id,
            'created_by' => 1,
            'is_active' => true,
            'is_stock_available' => true,
            'available_qty' => 20,
            'is_sell_as_a_single_item' => false,
        ]);
    }

    public function test_the_rule_needs_both_the_product_and_its_category_on(): void
    {
        $shown = $this->product('Shown', $this->open);
        $inClosed = $this->product('In closed', $this->closed);
        $off = $this->product('Off', $this->open, ['is_active' => false]);

        $this->assertSame([$shown->id], Product::onStore()->pluck('id')->all());
        $this->assertTrue($shown->isOnStore());
        $this->assertFalse($inClosed->isOnStore());
        $this->assertFalse($off->isOnStore());
    }

    public function test_home_and_shop_leave_out_hidden_products(): void
    {
        $this->product('Shown Pepper', $this->open);
        $this->product('Secret Pepper', $this->closed);
        $this->product('Switched Off Pepper', $this->open, ['is_active' => false]);

        foreach (['/', '/search', '/search?q=Pepper'] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('Shown Pepper')
                ->assertDontSee('Secret Pepper')
                ->assertDontSee('Switched Off Pepper');
        }
    }

    public function test_shop_counts_and_top_price_leave_out_hidden_products(): void
    {
        $this->product('Shown', $this->open, ['price' => 50]);
        $this->product('Secret', $this->closed, ['price' => 9000]);

        $response = $this->get('/search')->assertOk();

        $this->assertSame(50, $response->viewData('maxPrice'));
        $this->assertSame(1, $response->viewData('stockCounts')['instock']);
    }

    public function test_search_suggestions_leave_out_hidden_products_and_categories(): void
    {
        $this->product('Shown Pepper', $this->open);
        $this->product('Secret Pepper', $this->closed);

        $reply = $this->getJson(route('search.suggestions', ['q' => 'Pepper']));
        $reply->assertOk()->assertSee('Shown Pepper')->assertDontSee('Secret Pepper');

        $this->getJson(route('search.suggestions', ['q' => 'Closed']))->assertOk()->assertDontSee('Closed Shelf');
    }

    public function test_deals_leave_out_hidden_products(): void
    {
        $this->product('Secret Deal', $this->closed, ['discount_price' => 50, 'deal_ends_at' => now()->addDay()]);

        $this->get('/')->assertOk()->assertDontSee('Secret Deal')->assertDontSee('deals=1', false);
    }

    public function test_customers_cannot_open_a_hidden_product_and_staff_can(): void
    {
        $inClosed = $this->product('In closed', $this->closed);
        $off = $this->product('Off', $this->open, ['is_active' => false]);
        $shown = $this->product('Shown', $this->open);

        $this->get("/product/{$inClosed->id}")->assertNotFound();
        $this->get("/product/{$off->id}")->assertNotFound();
        $this->get("/product/{$shown->id}")->assertOk()->assertDontSee('This product is hidden');
        $this->actingAs($this->customer)->get("/product/{$inClosed->id}")->assertNotFound();

        $staff = User::factory()->create();
        $staff->assignRole('admin');
        $this->actingAs($staff)->get("/product/{$inClosed->id}")->assertOk()->assertSee('This product is hidden');
    }

    public function test_related_items_leave_out_hidden_products(): void
    {
        $shown = $this->product('Main', $this->open);
        $this->product('Same Shelf', $this->open);
        $this->product('Same Shelf Off', $this->open, ['is_active' => false]);

        $this->get("/product/{$shown->id}")->assertOk()->assertSee('Same Shelf')->assertDontSee('Same Shelf Off');
    }

    public function test_a_hidden_product_cannot_be_added_to_the_cart(): void
    {
        $product = $this->product('Secret', $this->closed);

        $this->actingAs($this->customer)->post("/cart/add/{$product->id}");

        $this->assertSame(0, Cart::where('user_id', $this->customer->id)->count());
    }

    public function test_a_cart_line_stops_being_buyable_when_its_category_is_hidden(): void
    {
        $product = $this->product('Was open', $this->open);
        $line = Cart::forceCreate(['user_id' => $this->customer->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 100, 'total' => 100, 'status' => 'pending']);

        $this->assertNull($line->problem());

        $this->open->forceFill(['is_active' => false])->save();

        $this->assertSame('No longer available', $line->fresh()->problem());
    }
}
