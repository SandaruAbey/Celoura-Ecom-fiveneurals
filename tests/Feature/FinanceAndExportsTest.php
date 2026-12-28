<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\CustomerInfo;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductList;
use App\Models\User;
use App\Models\Variation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class FinanceAndExportsTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private User $admin;

    private User $limitedStaff;

    private Category $category;

    private Product $product;

    private CustomerInfo $customerInfo;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        $adminRole = Role::findOrCreate('admin');
        $limitedRole = Role::findOrCreate('packer');

        $allPermissions = [
            'order_management', 'view_order_management',
            'product_management', 'view_product_management', 'create_product_management', 'update_product_management',
            'category_management', 'view_category_management',
            'product_list_management', 'view_product_list_management',
            'variation_management', 'view_variation_management',
            'customer_management', 'view_customer_management',
            'user_management', 'view_user_management',
            'activity_management',
            'notification_management', 'view_notification_management', 'logs_notification_management',
            'setting_management',
            'finance_management', 'view_finance_management', 'export_finance_management',
        ];

        foreach ($allPermissions as $perm) {
            $adminRole->givePermissionTo(Permission::findOrCreate($perm));
        }

        $limitedRole->givePermissionTo(Permission::findOrCreate('product_management'));
        $limitedRole->givePermissionTo(Permission::findOrCreate('view_product_management'));

        $this->admin = User::factory()->create(['name' => 'Admin Manager', 'email' => 'admin@example.com']);
        $this->admin->assignRole($adminRole);

        $this->limitedStaff = User::factory()->create(['name' => 'Warehouse Packer', 'email' => 'packer@example.com']);
        $this->limitedStaff->assignRole($limitedRole);

        $customer = User::factory()->create(['name' => 'Nimal Silva', 'email' => 'nimal@example.com']);
        $customer->assignRole('user');
        $this->customerInfo = CustomerInfo::forceCreate([
            'user_id' => $customer->id,
            'first_name' => 'Nimal',
            'last_name' => 'Silva',
            'phone' => '0771234567',
        ]);

        $this->category = Category::forceCreate([
            'name' => 'Ceylon Pepper',
            'slug' => 'ceylon-pepper',
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        $this->product = Product::forceCreate([
            'name' => 'Black Pepper 250g',
            'description' => 'Fresh peppercorns',
            'price' => 1000,
            'purchase_price' => 600,
            'category_id' => $this->category->id,
            'created_by' => $this->admin->id,
            'is_active' => true,
            'is_stock_available' => true,
            'available_qty' => 20,
            'is_sell_as_a_single_item' => true,
        ]);
    }

    public function test_sidebar_has_single_settings_button_and_finance_section(): void
    {
        $response = $this->actingAs($this->admin)->get('/dashboard');
        $response->assertOk();

        $html = $response->getContent();

        // Only one Settings button exists in the sidebar (inside .adm-sidebar-user-actions, not inside ul.menu-inner).
        preg_match('/<ul class="menu-inner[^>]*>(.*?)<\/ul>/s', $html, $menuMatch);
        $this->assertNotEmpty($menuMatch);
        $this->assertStringNotContainsString('href="/settings"', $menuMatch[1]);
        $this->assertStringContainsString('FINANCE', $menuMatch[1]);
        $this->assertStringContainsString(route('finance.index'), $menuMatch[1]);

        // Bottom profile card links to profile, Settings button links to /settings.
        $this->assertStringContainsString('href="' . url('/settings') . '"', $html);
        $this->assertStringContainsString('href="' . route('profile.edit') . '" class="adm-sidebar-user-card"', $html);
    }

    public function test_settings_dashboard_and_profile_share_the_same_notifications(): void
    {
        $this->actingAs($this->admin);
        foreach (['/settings', '/dashboard', '/finance'] as $path) {
            $page = $this->withSession(['success' => 'Changes saved.'])->get($path)->assertOk()
                ->assertSee('adm-toast is-ok')->assertDontSee('toast-header');
            $this->assertSame(1, substr_count($page->getContent(), 'Changes saved.'));
        }
        $this->withSession(['status' => 'profile-updated'])->get('/profile')
            ->assertOk()->assertSee('adm-toast is-ok')->assertSee('Profile saved.');
    }

    public function test_navbar_search_is_only_rendered_on_dashboard(): void
    {
        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('id="adGlobalSearchInput"', false);

        foreach (['/orders', '/products', '/categories', '/collections', '/finance', '/settings'] as $path) {
            $this->actingAs($this->admin)
                ->get($path)
                ->assertOk()
                ->assertDontSee('id="adGlobalSearchInput"', false);
        }
    }

    public function test_order_documents_can_be_found_by_number_and_receipts_require_payment(): void
    {
        $order = Order::forceCreate([
            'user_id' => $this->customerInfo->user_id,
            'customer_info_id' => $this->customerInfo->id,
            'total_amount' => 2000, 'sub_total_amount' => 2000, 'delivery_fee' => 0,
            'payment_status' => 'pending', 'payment_option' => 'direct_payment', 'order_status' => 'pending',
        ]);
        $uuids = [$order->order_uuid, $order->invoice_uuid, $order->receipt_uuid];
        $this->assertCount(3, array_unique($uuids));
        foreach ($uuids as $uuid) {
            $this->assertMatchesRegularExpression('/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/', $uuid);
        }
        $this->actingAs($this->admin)->get(route('orders.show', $order->id))->assertNotFound();
        $this->get(route('finance.document', [$order->order_uuid, 'invoice']))->assertNotFound();
        $this->get(route('my.orders.receipt', $order->receipt_uuid))->assertNotFound();
        $this->get(route('my.orders.receipt', $order->invoice_uuid))->assertOk()->assertSee($order->invoiceNumber());
        $invoice = route('finance.document', [$order->invoice_uuid, 'invoice']);
        $receipt = route('finance.document', [$order->receipt_uuid, 'receipt']);
        $this->actingAs($this->limitedStaff)->get($invoice)->assertForbidden();
        $this->getJson(route('dashboard.search', ['q' => $order->orderNumber()]))->assertOk()->assertJsonMissing(['url' => $invoice]);
        $this->actingAs($this->admin)->get($receipt)->assertNotFound();
        $this->getJson(route('dashboard.search', ['q' => $order->orderNumber()]))->assertOk()
            ->assertJsonFragment(['url' => $invoice])->assertJsonMissing(['url' => $receipt]);
        $this->get($invoice)->assertOk()->assertSee($order->invoiceNumber())->assertDontSee($order->receiptNumber());
        $this->get(route('finance.invoices', ['number' => $order->receiptNumber()]))->assertSee('No document matches');

        $order->update(['payment_status' => 'paid']);
        $this->getJson(route('dashboard.search', ['q' => $order->orderNumber()]))->assertOk()
            ->assertJsonFragment(['url' => $invoice])->assertJsonFragment(['url' => $receipt]);
        $this->getJson(route('dashboard.search', ['q' => strtolower($order->receiptNumber())]))->assertOk()
            ->assertJsonFragment(['url' => $receipt])->assertJsonMissing(['url' => $invoice]);
        foreach ([$order->order_uuid, $order->invoice_uuid, $order->receipt_uuid, $order->orderNumber(), $order->invoiceNumber(), strtolower($order->receiptNumber())] as $number) {
            $this->get(route('finance.invoices', compact('number')))->assertOk()->assertSee($invoice)->assertSee($receipt);
        }
        $this->get($receipt)->assertOk()->assertSee('PAID RECEIPT')->assertSee($order->receiptNumber())->assertSee($order->invoiceNumber());
        $this->get($invoice)->assertOk()->assertSee('INVOICE (PAID)')->assertDontSee('PAID RECEIPT');
    }

    public function test_dashboard_live_search_returns_permission_scoped_results(): void
    {
        $order = Order::forceCreate([
            'user_id' => $this->customerInfo->user_id,
            'customer_info_id' => $this->customerInfo->id,
            'total_amount' => 2000,
            'sub_total_amount' => 2000,
            'delivery_fee' => 0,
            'payment_status' => 'paid',
            'payment_option' => 'stripe',
            'order_status' => 'delivered',
        ]);

        // Admin sees products, categories, customers, orders.
        $this->actingAs($this->admin)
            ->getJson('/dashboard/search?q=Pepper')
            ->assertOk()
            ->assertJsonFragment(['label' => 'Products'])
            ->assertJsonFragment(['title' => 'Black Pepper 250g'])
            ->assertJsonFragment(['label' => 'Categories'])
            ->assertJsonFragment(['title' => 'Ceylon Pepper']);

        $this->actingAs($this->admin)
            ->getJson('/dashboard/search?q=' . $order->orderNumber())
            ->assertOk()
            ->assertJsonFragment(['label' => 'Orders'])
            ->assertJsonFragment(['title' => 'Order ' . $order->orderNumber()]);

        // Limited staff without order/customer permissions only gets Products.
        $res = $this->actingAs($this->limitedStaff)
            ->getJson('/dashboard/search?q=Nimal')
            ->assertOk();
        $res->assertJsonMissing(['label' => 'Customers']);
        $res->assertJsonMissing(['label' => 'Orders']);
    }

    public function test_product_purchase_price_persists_and_finance_and_dashboard_calculate_profit(): void
    {
        // Create product with purchase_price via form POST.
        $this->actingAs($this->admin)
            ->post(route('products.store'), [
                'name' => 'Cinnamon Quills 100g',
                'description' => 'Alba grade',
                'price' => 1500,
                'purchase_price' => 900,
                'category_id' => $this->category->id,
                'available_qty' => 10,
                'is_active' => 1,
            ])
            ->assertRedirect(route('products'));

        $created = Product::where('name', 'Cinnamon Quills 100g')->firstOrFail();
        $this->assertEquals(900.0, (float) $created->purchase_price);

        // Place a sale order for Black Pepper (2 units x 1000 = 2000 income; 2 x 600 = 1200 spend; profit = 800).
        $order = Order::forceCreate([
            'user_id' => $this->customerInfo->user_id,
            'customer_info_id' => $this->customerInfo->id,
            'total_amount' => 2000,
            'sub_total_amount' => 2000,
            'delivery_fee' => 0,
            'payment_status' => 'paid',
            'payment_option' => 'stripe',
            'order_status' => 'delivered',
        ]);
        OrderItem::forceCreate([
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'price' => 1000,
            'unit_cost' => 600,
            'quantity' => 2,
            'total' => 2000,
        ]);

        // Dashboard shows Net profit & dot-matrix Revenue Forecast with 30 days / 6 months / 12 months filters and no divider line.
        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('period', '30')
            ->assertSee('Net profit')
            ->assertSee('Rs 800.00')
            ->assertSee('Revenue Forecast')
            ->assertSee('30 days')
            ->assertSee('6 months')
            ->assertSee('12 months')
            ->assertSee('adm-kpi-dotbar')
            ->assertSee('adSalesChart')
            ->assertDontSee('adm-dotchart-divider')
            ->assertDontSee('growth projected');

        $this->actingAs($this->admin)
            ->get('/dashboard?period=6m')
            ->assertOk()
            ->assertViewHas('period', '6m');

        $this->actingAs($this->admin)
            ->get(route('finance.index', ['period' => '6m']))
            ->assertOk()
            ->assertViewHas('period', '6m');

        // Finance page shows accurate totals: Income 2000, Spend 1200, Net Profit 800, Inventory Spend = 20*600 + 10*900 = 21,000.
        $financeRes = $this->actingAs($this->admin)
            ->get(route('finance.index'))
            ->assertOk()
            ->assertSee('Rs 2,000.00')
            ->assertSee('Rs 1,200.00')
            ->assertSee('Rs 800.00')
            ->assertSee('Rs 21,000.00')
            ->assertSee('Black Pepper 250g');

        $summary = $financeRes->viewData('summary');
        $this->assertEquals(2000.0, $summary['total_income']);
        $this->assertEquals(1200.0, $summary['total_spend']);
        $this->assertEquals(800.0, $summary['net_profit']);
        $this->assertEquals(21000.0, $summary['inventory_value']);

        // Limited staff without finance permissions gets 403.
        $this->actingAs($this->limitedStaff)->get(route('finance.index'))->assertForbidden();
        $this->actingAs($this->limitedStaff)->get(route('finance.export'))->assertForbidden();
    }

    public function test_collections_are_paginated_and_all_admin_tables_export_csv(): void
    {
        ProductList::forceCreate([
            'name' => 'Best Sellers',
            'is_active' => true,
            'position' => 1,
            'created_by' => $this->admin->id,
        ]);
        Variation::forceCreate(['name' => 'Weight', 'is_active' => true]);
        ActivityLog::forceCreate([
            'user_id' => $this->admin->id,
            'action' => 'created',
            'model' => 'Product',
            'model_id' => $this->product->id,
            'description' => 'Created test product',
        ]);
        NotificationLog::create([
            'sender_id' => $this->admin->id,
            'recipient_id' => $this->admin->id,
            'recipient_email' => $this->admin->email,
            'channel' => NotificationLog::CHANNEL_EMAIL,
            'status' => NotificationLog::STATUS_SENT,
            'category' => 'promotion',
            'title' => 'Promo Test',
            'message' => 'Special offer',
            'attempts' => 1,
        ]);

        // Collections index is paginated.
        $colRes = $this->actingAs($this->admin)->get(route('collections'))->assertOk();
        $this->assertInstanceOf(LengthAwarePaginator::class, $colRes->viewData('collections'));

        $exportUrls = [
            route('orders.export'),
            route('products.export'),
            route('categories.export'),
            route('collections.export'),
            route('variations.export'),
            route('customers.export'),
            route('users.export'),
            route('activity.logs.export'),
            route('notifications.export', ['scope' => 'inbox']),
            route('notifications.export', ['scope' => 'logs']),
            route('finance.export'),
        ];

        foreach ($exportUrls as $url) {
            $res = $this->actingAs($this->admin)->get($url);
            $res->assertOk();
            $this->assertStringContainsString('text/csv', (string) $res->headers->get('content-type'), "CSV header for {$url}");
            $csv = $res->streamedContent();
            $this->assertNotEmpty(trim($csv), "Non-empty CSV for {$url}");
        }

        // Permission check: limited staff can export products, cannot export orders or customers.
        $this->actingAs($this->limitedStaff)->get(route('products.export'))->assertOk();
        $this->actingAs($this->limitedStaff)->get(route('orders.export'))->assertForbidden();
        $this->actingAs($this->limitedStaff)->get(route('customers.export'))->assertForbidden();
    }
}
