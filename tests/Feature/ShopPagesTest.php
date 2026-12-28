<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Configuration;
use App\Models\Product;
use App\Models\SearchTracking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopPagesTest extends TestCase
{
    use RefreshDatabase;

    private Category $spices;

    private Category $teas;

    protected function setUp(): void
    {
        parent::setUp();

        Configuration::query()->delete();
        Configuration::forceCreate(['currancy' => 'LKR']);

        $this->spices = $this->category('Spices');
        $this->teas = $this->category('Teas');

        $this->product('Cinnamon Stick', $this->spices, 100);
        $this->product('Cardamom Pod', $this->spices, 300, ['discount_price' => 50]);
        $this->product('Green Tea', $this->teas, 200);
        $this->product('Black Tea', $this->teas, 400, ['is_stock_available' => false, 'available_qty' => 0]);
        $this->product('Hidden Pepper', $this->spices, 150, ['is_active' => false]);
    }

    private function category(string $name): Category
    {
        return Category::forceCreate([
            'name' => $name,
            'slug' => strtolower($name),
            'is_active' => true,
            'created_by' => $this->admin()->id,
        ]);
    }

    private function admin(): User
    {
        return User::first() ?? User::factory()->create();
    }

    private function product(string $name, Category $category, float $price, array $extra = []): Product
    {
        return Product::forceCreate($extra + [
            'name' => $name,
            'description' => 'Sample',
            'price' => $price,
            'is_active' => true,
            'category_id' => $category->id,
            'created_by' => $this->admin()->id,
            'is_stock_available' => true,
            'available_qty' => 10,
            'is_sell_as_a_single_item' => false,
        ]);
    }

    /** @return string[] product names on the page, in display order */
    private function namesAt(string $url): array
    {
        $response = $this->get($url)->assertOk();

        return $response->viewData('products')->pluck('name')->all();
    }

    public function test_all_products_lists_active_products_only(): void
    {
        $names = $this->namesAt('/search');

        $this->assertCount(4, $names);
        $this->assertNotContains('Hidden Pepper', $names);
    }

    public function test_text_search_also_records_the_search_term(): void
    {
        $this->assertSame(['Cinnamon Stick'], $this->namesAt('/search?q=Cinnamon'));
        $this->assertSame(1, SearchTracking::where('search_term', 'Cinnamon')->count());
    }

    public function test_mobile_search_field_still_searches(): void
    {
        $this->assertSame(['Cardamom Pod'], $this->namesAt('/search?qmobile=Cardamom'));
    }

    public function test_category_filter_accepts_several_categories(): void
    {
        $this->assertEqualsCanonicalizing(['Cinnamon Stick', 'Cardamom Pod'], $this->namesAt('/search?categories[]=Spices'));
        $this->assertCount(4, $this->namesAt('/search?categories[]=Spices&categories[]=Teas'));
    }

    public function test_stock_filter(): void
    {
        $this->assertSame(['Black Tea'], $this->namesAt('/search?stock_filter=outofstock'));
        $this->assertNotContains('Black Tea', $this->namesAt('/search?stock_filter=instock'));
        $this->assertCount(4, $this->namesAt('/search?stock_filter='));
    }

    public function test_price_filter_uses_the_price_customers_pay(): void
    {
        // Cardamom Pod is listed at 300 but sells for 50.
        $this->assertEqualsCanonicalizing(['Cinnamon Stick', 'Cardamom Pod'], $this->namesAt('/search?min_price=0&max_price=120'));
        $this->assertNotContains('Cardamom Pod', $this->namesAt('/search?min_price=120&max_price=500'));
    }

    public function test_price_slider_range_covers_the_most_expensive_product(): void
    {
        $this->product('Saffron', $this->spices, 999.5);

        $response = $this->get('/search')->assertOk();

        $this->assertSame(1000, $response->viewData('maxPrice'));
        $this->assertContains('Saffron', $this->namesAt('/search?min_price=0&max_price=' . $response->viewData('maxPrice')));
    }

    public function test_deals_view_only_shows_running_deals_and_filters_keep_it(): void
    {
        $this->product('Clove Deal', $this->spices, 90, ['discount_price' => 45, 'deal_ends_at' => now()->addDay()]);
        $this->product('Old Deal', $this->spices, 90, ['discount_price' => 45, 'deal_ends_at' => now()->subDay()]);

        $this->assertSame(['Clove Deal'], $this->namesAt('/search?deals=1'));

        $this->get('/search?deals=1')->assertSee('<input type="hidden" name="deals" value="1">', false);
        $this->assertSame(['Clove Deal'], $this->namesAt('/search?deals=1&stock_filter=instock&min_price=0&max_price=400'));
    }

    public function test_every_filter_form_value_is_carried_forward(): void
    {
        $response = $this->get('/search?q=Tea&sort=price_asc&show=50')->assertOk();

        $response->assertSee('<input type="hidden" name="q" value="Tea">', false);
        $response->assertSee('<input type="hidden" name="sort" value="price_asc">', false);
        $response->assertSee('<input type="hidden" name="show" value="50">', false);
    }

    public function test_sort_options(): void
    {
        $this->assertSame(['Cardamom Pod', 'Cinnamon Stick', 'Green Tea', 'Black Tea'], $this->namesAt('/search?sort=price_asc'));
        $this->assertSame(['Black Tea', 'Green Tea', 'Cinnamon Stick', 'Cardamom Pod'], $this->namesAt('/search?sort=price_desc'));
        $this->assertSame(['Black Tea', 'Green Tea', 'Cardamom Pod', 'Cinnamon Stick'], $this->namesAt('/search?sort=newest'));
        $this->assertSame('Cardamom Pod', $this->namesAt('/search')[0], 'Featured puts discounted products first');
    }

    public function test_show_option_controls_page_size(): void
    {
        for ($i = 0; $i < 31; $i++) {
            $this->product("Bulk {$i}", $this->teas, 10);
        }

        $this->assertCount(30, $this->namesAt('/search'));
        $this->assertCount(35, $this->namesAt('/search?show=all'));
        $this->assertCount(35, $this->namesAt('/search?show=50'));
        $this->assertCount(30, $this->namesAt('/search?show=7'), 'Unknown sizes fall back to the default');
    }

    public function test_category_page_lists_its_products_and_supports_sorting(): void
    {
        $response = $this->get('/category/spices?sort=price_desc')->assertOk();

        $response->assertViewIs('search-results');
        $this->assertSame(['Cinnamon Stick', 'Cardamom Pod'], $response->viewData('products')->pluck('name')->all());
        $this->assertSame('Spices', $response->viewData('searchTitle'));
    }

    public function test_unknown_or_inactive_category_page_is_not_found(): void
    {
        $this->get('/category/nope')->assertNotFound();

        $this->teas->update(['is_active' => false]);
        $this->get('/category/teas')->assertNotFound();
    }

    public function test_category_list_counts_active_products_only(): void
    {
        $response = $this->get('/categories/list')->assertOk();

        $this->assertSame(2, $response->viewData('categories')->firstWhere('name', 'Spices')->products_count);
    }

    public function test_unexpected_query_values_do_not_break_the_page(): void
    {
        $this->assertCount(2, $this->namesAt('/search?categories=Spices'));
        $this->assertCount(4, $this->namesAt('/search?categories[]='));
        $this->assertCount(4, $this->namesAt('/search?sort[]=x&show[]=y&min_price=abc&max_price=def'));
        $this->assertCount(4, $this->namesAt('/search?show=30.0'));
    }
}
