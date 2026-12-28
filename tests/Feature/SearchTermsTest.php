<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Configuration;
use App\Models\Product;
use App\Models\SearchTracking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class SearchTermsTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('user');

        Configuration::query()->delete();
        Configuration::forceCreate(['currancy' => 'LKR']);

        $owner = User::factory()->create();
        $category = Category::forceCreate(['name' => 'Spices', 'slug' => 'spices', 'is_active' => true, 'created_by' => $owner->id]);
        Product::forceCreate([
            'name' => 'Cinnamon Stick', 'description' => 'Sweet bark', 'price' => 100, 'is_active' => true,
            'category_id' => $category->id, 'created_by' => $owner->id, 'is_stock_available' => true,
            'available_qty' => 10, 'is_sell_as_a_single_item' => false,
        ]);
    }

    private function staff(array $permissions = ['search_tracking_management']): User
    {
        $role = Role::findOrCreate('admin');
        foreach ($permissions as $name) {
            $role->givePermissionTo(Permission::findOrCreate($name));
        }
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function customer(): User
    {
        $user = User::factory()->create();
        $user->assignRole('user');

        return $user;
    }

    private function search(array $data, string $ago = 'now'): SearchTracking
    {
        $row = SearchTracking::forceCreate($data + ['term' => SearchTracking::normalise($data['search_term'])]);
        $row->forceFill(['created_at' => now()->modify($ago)])->save();

        return $row;
    }

    public function test_a_search_is_saved_once_with_its_result_count(): void
    {
        $this->get('/search?q=Cinnamon')->assertOk();
        $this->get('/search?q=Cinnamon&page=2')->assertOk();
        $this->get('/search?q=cinnamon%20&sort=price_asc')->assertOk();

        $this->assertSame(1, SearchTracking::count());
        $row = SearchTracking::first();
        $this->assertSame('cinnamon', $row->term);
        $this->assertSame(1, $row->results_count);
    }

    public function test_the_phone_search_box_is_saved_and_misses_record_zero(): void
    {
        $this->get('/search?qmobile=saffron')->assertOk();

        $this->assertSame(0, SearchTracking::where('term', 'saffron')->value('results_count'));
    }

    public function test_odd_input_does_not_break_the_search_page(): void
    {
        $this->get('/search?q='.str_repeat('a', 400))->assertOk();
        $this->get('/search?q[]=x')->assertOk();
        $this->get('/search?q=%20%20%20')->assertOk();

        $this->assertSame(SearchTracking::MAX_LENGTH, mb_strlen(SearchTracking::first()->search_term));
        $this->assertSame(1, SearchTracking::count());
    }

    public function test_staff_and_robots_are_not_counted_but_customers_are(): void
    {
        $this->actingAs($this->staff())->get('/search?q=pepper')->assertOk();
        auth()->logout();
        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1)')->get('/search?q=clove')->assertOk();
        $this->assertSame(0, SearchTracking::count());

        $customer = $this->customer();
        $this->withHeader('User-Agent', 'Mozilla/5.0')->actingAs($customer)->get('/search?q=pepper')->assertOk();
        $this->assertSame($customer->id, SearchTracking::first()->user_id);
    }

    public function test_old_searches_are_pruned(): void
    {
        $this->search(['search_term' => 'old'], '-13 months');
        $this->search(['search_term' => 'new'], '-11 months');

        $this->artisan('model:prune', ['--model' => [SearchTracking::class]]);

        $this->assertSame(['new'], SearchTracking::pluck('term')->all());
    }

    public function test_report_groups_terms_counts_and_compares(): void
    {
        $this->search(['search_term' => 'Cinnamon', 'results_count' => 1], '-1 day');
        $this->search(['search_term' => 'cinnamon', 'results_count' => 1], '-2 days');
        $this->search(['search_term' => 'Saffron', 'results_count' => 0], '-3 days');
        $this->search(['search_term' => 'Saffron', 'results_count' => 0], '-40 days');

        $response = $this->actingAs($this->staff())->get('/search-trackings')->assertOk();

        $rows = $response->viewData('rows');
        $this->assertSame(['cinnamon', 'saffron'], $rows->pluck('term')->all());
        $this->assertSame([2, 1], $rows->pluck('searches')->map(fn ($v) => (int) $v)->all());
        $metrics = $response->viewData('metrics');
        $this->assertSame(3, $metrics['searches']['value']);
        $this->assertSame(2, $metrics['terms']['value']);
        $this->assertEquals(33.3, $metrics['none']['value']);
        $this->assertEquals(100, $metrics['none']['previous']);
        $this->assertSame(200, $metrics['searches']['change']);
    }

    public function test_no_results_tab_says_whether_the_store_finds_it_now(): void
    {
        $this->search(['search_term' => 'cinnamon', 'results_count' => 0]);
        $this->search(['search_term' => 'saffron', 'results_count' => 0]);
        $this->search(['search_term' => 'tea', 'results_count' => 4]);

        $response = $this->actingAs($this->staff())->get('/search-trackings?tab=none')->assertOk();

        $rows = $response->viewData('rows')->keyBy('term');
        $this->assertSame(['cinnamon', 'saffron'], $rows->keys()->sort()->values()->all());
        $this->assertSame(1, $rows['cinnamon']->finds_now);
        $this->assertSame(0, $rows['saffron']->finds_now);
        $response->assertSee('Still none');
    }

    public function test_recent_tab_filter_and_period(): void
    {
        $customer = $this->customer();
        $this->search(['search_term' => 'Pepper', 'results_count' => 2, 'user_id' => $customer->id]);
        $this->search(['search_term' => 'Clove', 'results_count' => 1], '-20 days');

        $this->actingAs($this->staff())->get('/search-trackings?tab=recent&period=7')
            ->assertOk()->assertSee('Pepper')->assertDontSee('Clove')->assertSee(route('customers.show', $customer->id));

        $this->get('/search-trackings?tab=recent&search=clo')->assertSee('Clove')->assertDontSee('Pepper');
        $this->get('/search-trackings?search=50%25')->assertOk()->assertSee('No search terms match');
        $this->get('/search-trackings?period[]=x&tab[]=y&search[]=z')->assertOk();
    }

    public function test_export_gives_a_safe_csv(): void
    {
        $this->search(['search_term' => '=HYPERLINK("x")', 'results_count' => 0]);

        $csv = $this->actingAs($this->staff())->get('/search-trackings/export?tab=none')->assertOk()->streamedContent();

        $this->assertStringContainsString('"Search term",Searches', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_needs_permission(): void
    {
        $this->actingAs($this->staff([]))->get('/search-trackings')->assertForbidden();
        $this->get('/search-trackings/export')->assertForbidden();
    }
}
