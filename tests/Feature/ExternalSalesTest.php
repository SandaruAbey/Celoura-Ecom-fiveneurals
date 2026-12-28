<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomerInfo;
use App\Models\ExternalSale;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SalesPlatform;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class ExternalSalesTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private User $admin;

    private User $salesClerk;

    private User $noAccessStaff;

    private Product $product;

    private CustomerInfo $customerInfo;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        $adminRole = Role::findOrCreate('admin');
        $clerkRole = Role::findOrCreate('external_clerk');
        $noAccessRole = Role::findOrCreate('viewer_only');

        $adminPerms = [
            'finance_management', 'view_finance_management', 'export_finance_management',
            'sales_platform_management',
            'view_sales_platform_management',
            'create_sales_platform_management',
            'update_sales_platform_management',
            'delete_sales_platform_management',
            'external_sale_management',
            'view_external_sale_management',
            'create_external_sale_management',
            'update_external_sale_management',
            'delete_external_sale_management',
            'report_external_sale_management',
            'export_external_sale_management',
        ];

        foreach ($adminPerms as $perm) {
            $adminRole->givePermissionTo(Permission::findOrCreate($perm));
        }

        // Clerk can only view & record external sales (no platform config, no delete, no report)
        foreach (['external_sale_management', 'view_external_sale_management', 'create_external_sale_management'] as $perm) {
            $clerkRole->givePermissionTo(Permission::findOrCreate($perm));
        }

        $this->admin = User::factory()->create(['email' => 'admin@celoura.test']);
        $this->admin->assignRole($adminRole);

        $this->salesClerk = User::factory()->create(['email' => 'clerk@celoura.test']);
        $this->salesClerk->assignRole($clerkRole);

        $this->noAccessStaff = User::factory()->create(['email' => 'none@celoura.test']);
        $this->noAccessStaff->assignRole($noAccessRole);

        $customer = User::factory()->create(['email' => 'buyer@celoura.test']);
        $customer->assignRole('user');
        $this->customerInfo = CustomerInfo::forceCreate([
            'user_id' => $customer->id,
            'first_name' => 'Asha',
            'last_name' => 'Perera',
            'phone' => '0771112223',
        ]);

        $category = Category::forceCreate([
            'name' => 'Spices',
            'slug' => 'spices',
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        $this->product = Product::forceCreate([
            'name' => 'Ceylon Cinnamon 100g',
            'description' => 'True Alba cinnamon',
            'price' => 2500,
            'purchase_price' => 1200,
            'is_active' => true,
            'category_id' => $category->id,
            'created_by' => $this->admin->id,
            'is_stock_available' => true,
            'available_qty' => 50,
            'has_variants' => false,
        ]);
    }

    public function test_permissions_are_strictly_enforced(): void
    {
        $platform = SalesPlatform::firstOrFail();

        // User without permissions is blocked everywhere
        $this->actingAs($this->noAccessStaff)->get(route('sales-platforms.index'))->assertForbidden();
        $this->actingAs($this->noAccessStaff)->get(route('external-sales.index'))->assertForbidden();
        $this->actingAs($this->noAccessStaff)->get(route('external-sales.report'))->assertForbidden();

        // Clerk can view & create external sales, but cannot configure platforms or view report
        $this->actingAs($this->salesClerk)->get(route('external-sales.index'))->assertOk();
        $this->actingAs($this->salesClerk)->get(route('external-sales.create'))->assertOk();
        $this->actingAs($this->salesClerk)->get(route('sales-platforms.index'))->assertForbidden();
        $this->actingAs($this->salesClerk)->post(route('sales-platforms.store'), ['name' => 'eBay'])->assertForbidden();
        $this->actingAs($this->salesClerk)->get(route('external-sales.report'))->assertForbidden();
        $this->actingAs($this->salesClerk)->get(route('external-sales.report.export'))->assertForbidden();

        // Clerk can record a sale
        $this->actingAs($this->salesClerk)->post(route('external-sales.store'), [
            'sales_platform_id' => $platform->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
            'sold_at' => now()->format('Y-m-d'),
        ])->assertRedirect(route('external-sales.index'));

        $sale = ExternalSale::firstOrFail();
        // Clerk cannot delete or edit
        $this->actingAs($this->salesClerk)->delete(route('external-sales.destroy', $sale))->assertForbidden();
    }

    public function test_admin_can_configure_sales_platforms(): void
    {
        $this->actingAs($this->admin)
            ->post(route('sales-platforms.store'), [
                'name' => 'Shopee',
                'color' => '#EE4D2D',
                'description' => 'Shopee store',
                'is_active' => 1,
            ])
            ->assertRedirect(route('sales-platforms.index'));

        $shopee = SalesPlatform::where('name', 'Shopee')->firstOrFail();
        $this->assertTrue($shopee->is_active);

        $this->actingAs($this->admin)
            ->post(route('sales-platforms.status-update', $shopee))
            ->assertRedirect();

        $this->assertFalse($shopee->fresh()->is_active);

        $this->actingAs($this->admin)
            ->put(route('sales-platforms.update', $shopee), [
                'name' => 'Shopee LK',
                'color' => '#FF5722',
                'description' => 'Updated',
                'is_active' => 1,
            ])
            ->assertRedirect(route('sales-platforms.index'));

        $this->assertSame('Shopee LK', $shopee->fresh()->name);

        // Delete works when no sales are attached
        $this->actingAs($this->admin)
            ->delete(route('sales-platforms.destroy', $shopee))
            ->assertRedirect(route('sales-platforms.index'));

        $this->assertDatabaseMissing('sales_platforms', ['id' => $shopee->id]);
    }

    public function test_external_sale_deducts_updates_and_restores_stock(): void
    {
        $amazon = SalesPlatform::where('slug', 'amazon')->firstOrFail();

        // Overselling is rejected
        $this->actingAs($this->admin)
            ->post(route('external-sales.store'), [
                'sales_platform_id' => $amazon->id,
                'product_id' => $this->product->id,
                'quantity' => 999,
                'sold_at' => now()->format('Y-m-d'),
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(50, (int) $this->product->fresh()->available_qty);

        // Create sale of 8 units
        $this->actingAs($this->admin)
            ->post(route('external-sales.store'), [
                'sales_platform_id' => $amazon->id,
                'product_id' => $this->product->id,
                'quantity' => 8,
                'unit_price' => 2800,
                'sold_at' => now()->format('Y-m-d'),
                'external_order_ref' => 'AMZ-1001',
            ])
            ->assertRedirect(route('external-sales.index'));

        $this->assertSame(42, (int) $this->product->fresh()->available_qty);

        $sale = ExternalSale::firstOrFail();
        $this->assertEquals(22400.00, (float) $sale->total_amount);
        $this->assertEquals(1200, $sale->unit_cost);
        $this->product->update(['purchase_price' => 1500]);

        // Platform with sales cannot be deleted
        $this->actingAs($this->admin)
            ->delete(route('sales-platforms.destroy', $amazon))
            ->assertRedirect(route('sales-platforms.index'))
            ->assertSessionHas('danger');
        $this->assertDatabaseHas('sales_platforms', ['id' => $amazon->id]);

        // Update sale quantity from 8 -> 12 (net -4 more stock => 38 left)
        $this->actingAs($this->admin)
            ->put(route('external-sales.update', $sale), [
                'sales_platform_id' => $amazon->id,
                'product_id' => $this->product->id,
                'quantity' => 12,
                'unit_price' => 2800,
                'sold_at' => now()->format('Y-m-d'),
                'external_order_ref' => 'AMZ-1001',
            ])
            ->assertRedirect(route('external-sales.index'));

        $this->assertSame(38, (int) $this->product->fresh()->available_qty);
        $summary = $this->get(route('finance.index'))->assertOk()->viewData('summary');
        $this->assertEquals(33600, $summary['total_income']);
        $this->assertEquals(14400, $summary['total_spend']);
        $this->assertSame(12, $summary['units_sold']);

        // Delete sale restores 12 units => back to 50
        $this->actingAs($this->admin)
            ->delete(route('external-sales.destroy', $sale))
            ->assertRedirect(route('external-sales.index'));

        $this->assertSame(50, (int) $this->product->fresh()->available_qty);
        $this->assertSame(0, $this->get(route('finance.index'))->viewData('summary')['units_sold']);
    }

    public function test_external_sale_syncs_variant_stock(): void
    {
        $daraz = SalesPlatform::where('slug', 'daraz')->firstOrFail();

        $this->product->forceFill(['has_variants' => true])->save();
        $variant = ProductVariant::create([
            'product_id' => $this->product->id,
            'option_key' => '1',
            'price' => 3000,
            'purchase_price' => 1600,
            'stock' => 20,
            'is_active' => true,
            'is_default' => true,
        ]);
        $this->product->syncFromVariants();
        $this->assertSame(20, (int) $this->product->fresh()->available_qty);

        $this->actingAs($this->admin)
            ->post(route('external-sales.store'), [
                'sales_platform_id' => $daraz->id,
                'product_id' => $this->product->id,
                'product_variant_id' => $variant->id,
                'quantity' => 5,
                'sold_at' => now()->format('Y-m-d'),
            ])
            ->assertRedirect(route('external-sales.index'));

        $this->assertSame(15, (int) $variant->fresh()->stock);
        $this->assertSame(15, (int) $this->product->fresh()->available_qty);
        $this->assertEquals(1600, ExternalSale::sole()->unit_cost);
        $this->assertEquals(8000, $this->get(route('finance.index'))->viewData('summary')['total_spend']);
    }

    public function test_platform_comparison_report_and_csv_export(): void
    {
        $amazon = SalesPlatform::where('slug', 'amazon')->firstOrFail();
        $daraz = SalesPlatform::where('slug', 'daraz')->firstOrFail();

        // Own store order: 6 units @ 2500 = 15,000
        $order = Order::forceCreate([
            'customer_info_id' => $this->customerInfo->id,
            'user_id' => $this->customerInfo->user_id,
            'order_status' => 'delivered',
            'payment_status' => 'paid',
            'payment_option' => 'cash_on_delivery',
            'total_amount' => 15000,
            'sub_total_amount' => 15000,
            'delivery_fee' => 0,
            'currency' => 'LKR',
            'exchange_rate' => 1,
        ]);
        OrderItem::forceCreate([
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'quantity' => 6,
            'price' => 2500,
            'total' => 15000,
        ]);

        // External sales: Amazon 10 units, Daraz 4 units
        ExternalSale::create([
            'sales_platform_id' => $amazon->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
            'unit_price' => 2600,
            'total_amount' => 26000,
            'sold_at' => now()->format('Y-m-d'),
            'stock_deducted' => true,
            'created_by' => $this->admin->id,
        ]);
        ExternalSale::create([
            'sales_platform_id' => $daraz->id,
            'product_id' => $this->product->id,
            'quantity' => 4,
            'unit_price' => 2500,
            'total_amount' => 10000,
            'sold_at' => now()->format('Y-m-d'),
            'stock_deducted' => true,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('external-sales.report', ['period' => '30']));
        $response->assertOk();
        $summary = $response->viewData('channelSummary');

        $this->assertSame(6, $summary['own_units']);
        $this->assertSame(14, $summary['external_units']);
        $this->assertSame(20, $summary['total_units']);
        $this->assertEquals(15000.0, $summary['own_revenue']);
        $this->assertEquals(36000.0, $summary['external_revenue']);
        $this->assertEquals(51000.0, $summary['total_revenue']);
        $this->assertSame('Amazon', $summary['top_external']['name']);

        // Export CSV works
        $csv = $this->actingAs($this->admin)->get(route('external-sales.report.export', ['period' => '30']));
        $csv->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Ceylon Cinnamon 100g', $content);
        $this->assertStringContainsString('Amazon (Units)', $content);
        $this->assertStringContainsString('Daraz (Units)', $content);

        // Entered today but sold before this period.
        ExternalSale::create([
            'sales_platform_id' => $amazon->id,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'unit_price' => 2500,
            'total_amount' => 2500,
            'sold_at' => now()->subDays(30)->toDateString(),
        ]);

        $finance = $this->get(route('finance.index', ['search' => 'Cinnamon']))->assertOk();
        $totals = $finance->viewData('summary');
        $this->assertSame(1, $totals['orders_count']);
        $this->assertSame(2, $totals['external_count']);
        $this->assertSame(20, $totals['units_sold']);
        $this->assertEquals(51000, $totals['total_income']);
        $this->assertEquals(24000, $totals['total_spend']);
        $this->assertEquals(27000, $totals['net_profit']);
        $row = $finance->viewData('products')->first();
        $this->assertEquals(20, $row->units_sold);
        $this->assertEquals(14, $row->external_units);
        $finance->assertSee('14 external');
        $this->assertEquals(27000, $row->net_profit);
        $csv = $this->get(route('finance.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString(',20,24000.00,51000.00,27000.00,', $csv);
        $all = $this->get(route('finance.index', ['period' => 'all']))->viewData('summary');
        $this->assertEquals(53500, $all['total_income']);
    }
}
