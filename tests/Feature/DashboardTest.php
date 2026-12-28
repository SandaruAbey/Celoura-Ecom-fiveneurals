<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomerInfo;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\DashboardReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private User $admin;

    private Product $product;

    private CustomerInfo $customerInfo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 12:00:00');

        Role::findOrCreate('user');
        $role = Role::findOrCreate('admin');
        foreach (['view_order_management', 'view_product_management', 'view_customer_management', 'create_product_management', 'update_product_management', 'order_management', 'product_management'] as $name) {
            $role->givePermissionTo(Permission::findOrCreate($name));
        }

        $this->admin = User::factory()->create(['name' => 'Asha Perera']);
        $this->admin->assignRole('admin');

        $this->customerInfo = CustomerInfo::forceCreate(['user_id' => $this->admin->id, 'first_name' => 'Sam', 'last_name' => 'Lee']);

        $category = Category::forceCreate(['name' => 'Cinnamon', 'slug' => 'cinnamon', 'is_active' => true, 'created_by' => $this->admin->id]);
        $this->product = $this->product(['name' => 'Alba Cinnamon', 'category_id' => $category->id]);
    }

    private function product(array $extra = []): Product
    {
        return Product::forceCreate($extra + [
            'name' => 'Spice',
            'description' => 'A spice',
            'price' => 10,
            'category_id' => $this->product->category_id ?? null,
            'created_by' => $this->admin->id,
            'is_active' => true,
            'is_stock_available' => true,
            'available_qty' => 50,
            'is_sell_as_a_single_item' => true,
        ]);
    }

    private function order(float $total, string $createdAt, array $extra = []): Order
    {
        $order = Order::forceCreate($extra + [
            'user_id' => $this->admin->id,
            'customer_info_id' => $this->customerInfo->id,
            'total_amount' => $total,
            'sub_total_amount' => $total,
            'delivery_fee' => 0,
            'payment_status' => 'paid',
            'payment_option' => 'stripe',
            'order_status' => 'delivered',
        ]);
        $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        return $order;
    }

    private function item(Order $order, Product $product, int $quantity, float $total): void
    {
        OrderItem::forceCreate(['order_id' => $order->id, 'product_id' => $product->id, 'price' => $total / $quantity, 'quantity' => $quantity, 'total' => $total]);
    }

    public function test_only_staff_can_open_the_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        $customer = User::factory()->create();
        $customer->assignRole('user');
        $this->actingAs($customer)->get('/dashboard')->assertRedirect('/');

        $this->actingAs($this->admin)->get('/dashboard')->assertOk()->assertSee('Asha');
    }

    public function test_the_open_analytics_address_is_gone(): void
    {
        $this->get('/dashboard/analytics')->assertNotFound();
    }

    public function test_sales_leave_out_cancelled_and_abandoned_orders_but_count_unpaid_cash_orders(): void
    {
        $this->order(100, '2026-06-10 10:00:00');
        $this->order(40, '2026-06-11 10:00:00', ['payment_status' => 'pending', 'payment_option' => 'cash_on_delivery', 'order_status' => 'pending']);
        $this->order(500, '2026-06-12 10:00:00', ['payment_status' => 'pending', 'order_status' => 'pending']);
        $this->order(70, '2026-06-13 10:00:00', ['order_status' => 'cancelled']);
        $this->order(80, '2026-06-13 10:00:00', ['order_status' => 'canceled']);

        $metrics = (new DashboardReport('30'))->metrics();

        $this->assertSame(140.0, $metrics['sales']['value']);
        $this->assertSame(2.0, $metrics['orders']['value']);
        $this->assertSame(70.0, $metrics['average']['value']);
    }

    public function test_figures_compare_with_the_previous_period_of_the_same_length(): void
    {
        $this->order(150, '2026-06-14 10:00:00');
        $this->order(100, '2026-06-05 10:00:00');
        $this->order(999, '2026-06-01 10:00:00');

        $metrics = (new DashboardReport('7'))->metrics();

        $this->assertSame(150.0, $metrics['sales']['value']);
        $this->assertSame(100.0, $metrics['sales']['previous']);
        $this->assertSame(50, $metrics['sales']['change']);
    }

    public function test_no_earlier_sales_gives_no_percentage(): void
    {
        $this->order(150, '2026-06-14 10:00:00');

        $this->assertNull((new DashboardReport('7'))->metrics()['sales']['change']);
    }

    public function test_every_period_fills_its_chart_and_loses_no_sales(): void
    {
        $this->order(10, '2026-06-15 09:00:00');
        $this->order(20, '2026-06-09 09:00:00');

        foreach (['7' => 7, '30' => 30, '90' => 13, '12m' => 12] as $period => $count) {
            $trend = (new DashboardReport((string) $period))->trend();

            $this->assertCount($count, $trend['labels'], "labels for $period");
            $this->assertCount($count, $trend['sales'], "sales for $period");
            $this->assertCount($count, $trend['previous'], "previous for $period");
            $this->assertSame(30.0, (float) array_sum($trend['sales']), "total for $period");
        }
    }

    public function test_the_oldest_day_of_a_90_day_period_and_a_year_old_month_stay_in_range(): void
    {
        $this->order(5, '2026-03-18 00:00:00');
        $this->order(7, '2025-07-01 00:00:00');

        $this->assertSame(5.0, (float) array_sum((new DashboardReport('90'))->trend()['sales']));
        $this->assertSame(12.0, (float) array_sum((new DashboardReport('12m'))->trend()['sales']));
    }

    public function test_a_wrong_period_falls_back_and_never_breaks_the_page(): void
    {
        $this->actingAs($this->admin);

        $this->assertSame('30', (new DashboardReport('nonsense'))->period);
        $this->get('/dashboard?period=nonsense')->assertOk()->assertViewHas('period', '30');
        $this->get('/dashboard?period[]=7')->assertOk()->assertViewHas('period', '30');
        $this->get('/dashboard?period=12m')->assertOk()->assertViewHas('period', '12m');
    }

    public function test_top_products_and_categories_leave_out_cancelled_orders(): void
    {
        $sold = $this->order(30, '2026-06-14 10:00:00');
        $this->item($sold, $this->product, 3, 30);
        $cancelled = $this->order(90, '2026-06-14 10:00:00', ['order_status' => 'cancelled']);
        $this->item($cancelled, $this->product, 9, 90);

        $report = new DashboardReport('30');
        $top = $report->topProducts()->first();

        $this->assertSame(3, (int) $top->units);
        $this->assertSame(30.0, (float) $top->sales);
        $this->assertSame(30.0, $report->categories()[0]['sales']);
        $this->assertSame('Cinnamon', $report->categories()[0]['name']);
    }

    public function test_statuses_join_both_spellings_of_cancelled_and_leave_out_abandoned_orders(): void
    {
        $this->order(10, '2026-06-14 10:00:00', ['order_status' => 'cancelled']);
        $this->order(10, '2026-06-14 10:00:00', ['order_status' => 'canceled']);
        $this->order(10, '2026-06-14 10:00:00', ['order_status' => 'shipped']);
        $this->order(10, '2026-06-14 10:00:00', ['order_status' => 'pending', 'payment_status' => 'pending']);

        $statuses = (new DashboardReport('30'))->statuses();
        $rows = collect($statuses['rows'])->keyBy('key');

        $this->assertSame(3, $statuses['total']);
        $this->assertSame(2, $rows['cancelled']['count']);
        $this->assertSame(1, $rows['shipped']['count']);
        $this->assertSame(0, $rows['pending']['count']);
    }

    public function test_attention_counts_match_the_lists_they_link_to(): void
    {
        $this->actingAs($this->admin);

        $this->order(10, '2026-06-14 10:00:00', ['order_status' => 'pending']);
        $this->order(10, '2026-06-14 10:00:00', ['order_status' => 'pending', 'payment_status' => 'pending', 'payment_option' => 'cash_on_delivery']);
        $abandoned = $this->order(10, '2026-06-14 10:00:00', ['order_status' => 'pending', 'payment_status' => 'pending']);
        $cash = $this->order(10, '2026-06-14 10:00:00', ['order_status' => 'delivered', 'payment_status' => 'pending', 'payment_option' => 'cash_on_delivery']);

        $low = $this->product(['name' => 'Low one', 'available_qty' => 10]);
        $this->product(['name' => 'Enough', 'available_qty' => 11]);
        $out = $this->product(['name' => 'Out one', 'available_qty' => 0]);
        $this->product(['name' => 'Hidden one', 'available_qty' => 0, 'is_active' => false]);

        $tasks = collect((new DashboardReport('30'))->attention())->keyBy('label');

        $this->assertSame(2, $tasks['Orders to ship']['count']);
        $this->assertSame(1, $tasks['Cash to collect']['count']);
        $this->assertSame(1, $tasks['Low stock']['count']);
        $this->assertSame(1, $tasks['Out of stock']['count']);

        $toShip = $this->get($tasks['Orders to ship']['url'])->assertOk()->viewData('orders');
        $this->assertCount(2, $toShip);
        $this->assertFalse($toShip->contains('id', $abandoned->id));

        $this->assertSame([$cash->id], $this->get($tasks['Cash to collect']['url'])->viewData('orders')->pluck('id')->all());
        $this->assertSame([$low->id], $this->get($tasks['Low stock']['url'])->viewData('products')->pluck('id')->all());
        $this->assertSame([$out->id], $this->get($tasks['Out of stock']['url'])->viewData('products')->pluck('id')->all());
    }

    public function test_the_order_list_finds_both_spellings_of_cancelled(): void
    {
        $this->actingAs($this->admin);
        $this->order(10, '2026-06-14 10:00:00', ['order_status' => 'cancelled']);
        $this->order(10, '2026-06-14 10:00:00', ['order_status' => 'canceled']);

        $this->assertCount(2, $this->get('/orders?order_status=cancelled')->viewData('orders'));
    }

    public function test_an_empty_store_shows_friendly_messages(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('No sales in this period yet.')
            ->assertSee('Orders will appear here')
            ->assertSee('All caught up')
            ->assertDontSee('adSalesChart');
    }

    public function test_figures_and_the_chart_show_when_there_are_sales(): void
    {
        $order = $this->order(1234.5, '2026-06-14 10:00:00');
        $this->item($order, $this->product, 2, 1234.5);

        $this->actingAs($this->admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Rs 1,234.50')
            ->assertSee('adSalesChart')
            ->assertSee('Alba Cinnamon')
            ->assertSee($order->orderNumber());
    }

    public function test_a_role_without_order_rights_does_not_see_sales(): void
    {
        $this->order(1234.5, '2026-06-14 10:00:00');
        $staff = User::factory()->create(['name' => 'Packer']);
        $staff->assignRole(Role::findOrCreate('packer'));

        $this->actingAs($staff)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('1,234.50')
            ->assertDontSee('Recent orders')
            ->assertSee('Use the menu');
    }

    public function test_html_in_a_product_name_is_not_run(): void
    {
        $product = $this->product(['name' => '<script>alert(1)</script>']);
        $order = $this->order(10, '2026-06-14 10:00:00');
        $this->item($order, $product, 1, 10);

        $this->actingAs($this->admin)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
