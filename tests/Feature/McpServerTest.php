<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomerInfo;
use App\Models\McpAuditLog;
use App\Models\McpToken;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Permissions;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class McpServerTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private User $superAdmin;

    private User $admin;

    private Order $order;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        $adminRole = Role::findOrCreate('admin');
        $superRole = Role::findOrCreate('superadmin');

        foreach (Permissions::$modules as $module => $actions) {
            Permission::findOrCreate($module);
            foreach ($actions as $action) {
                Permission::findOrCreate("{$action}_{$module}");
            }
        }

        $adminRole->syncPermissions(Permission::where('name', 'not like', '%superadmin%')->get());
        $superRole->syncPermissions(Permission::all());

        $this->superAdmin = User::factory()->create(['name' => 'Super Owner', 'email' => 'super@fiveneurals.test']);
        $this->superAdmin->assignRole($superRole);

        $this->admin = User::factory()->create(['name' => 'Store Admin', 'email' => 'admin@store.test']);
        $this->admin->assignRole($adminRole);

        $customer = User::factory()->create(['name' => 'Amal Perera', 'email' => 'amal@example.com']);
        $customer->assignRole('user');
        $info = CustomerInfo::forceCreate([
            'user_id' => $customer->id,
            'first_name' => 'Amal',
            'last_name' => 'Perera',
            'city' => 'Colombo',
            'country' => 'LK',
        ]);

        $cat = Category::forceCreate([
            'name' => 'Spices',
            'slug' => 'spices',
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        $this->product = Product::forceCreate([
            'name' => 'Alba Cinnamon 100g',
            'description' => 'Pure cinnamon',
            'price' => 1500,
            'purchase_price' => 900,
            'category_id' => $cat->id,
            'created_by' => $this->admin->id,
            'is_active' => true,
            'is_stock_available' => true,
            'available_qty' => 5, // Low stock!
            'is_sell_as_a_single_item' => true,
        ]);

        $this->order = Order::forceCreate([
            'user_id' => $customer->id,
            'customer_info_id' => $info->id,
            'sub_total_amount' => 3000,
            'delivery_fee' => 0,
            'total_amount' => 3000,
            'payment_status' => 'paid',
            'payment_option' => 'direct_payment',
            'direct_payment_bank' => 'Commercial Bank',
            'direct_payment_reference' => 'CB-442211',
            'order_status' => 'pending',
        ]);

        OrderItem::forceCreate([
            'order_id' => $this->order->id,
            'product_id' => $this->product->id,
            'price' => 1500,
            'unit_cost' => 900,
            'quantity' => 2,
            'total' => 3000,
        ]);
    }

    public function test_mcp_starts_disabled_and_blocks_until_superadmin_enables_it(): void
    {
        $this->actingAs($this->admin)->get(route('mcp.index'))->assertForbidden();

        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
        ])->assertForbidden();

        // Super Admin enables MCP and allows all 3 scopes.
        $flags = array_fill_keys(array_keys(\App\Support\SystemControl::FEATURES), '1');
        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.features.update'), [
                'features' => $flags,
                'mcp_allowed_scopes' => ['orders' => '1', 'finance' => '1', 'inventory' => '1'],
            ])
            ->assertRedirect();

        systemControl()->refresh();

        $this->actingAs($this->admin)->get(route('mcp.index'))->assertOk()->assertSee('AI / MCP Access');

        // Without valid Bearer token, MCP returns 401.
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
        ])->assertUnauthorized();
    }

    public function test_two_tier_governance_and_read_only_mcp_tools_work_with_bearer_security(): void
    {
        // Enable MCP + all 3 scopes on Super Admin side.
        $flags = array_fill_keys(array_keys(\App\Support\SystemControl::FEATURES), '1');
        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.features.update'), [
                'features' => $flags,
                'mcp_allowed_scopes' => ['orders' => '1', 'finance' => '1', 'inventory' => '1'],
            ]);
        systemControl()->refresh();

        // Client Admin issues a Bearer token for all 3 scopes.
        $tokenRes = $this->actingAs($this->admin)
            ->post(route('mcp.tokens.store'), [
                'name' => 'Claude Analytics',
                'scopes' => ['orders', 'finance', 'inventory'],
                'rate_limit_per_minute' => 60,
            ])
            ->assertRedirect(route('mcp.index'))
            ->assertSessionHas('new_mcp_token');

        $plaintext = session('new_mcp_token');
        $this->assertStringStartsWith(McpToken::PREFIX, $plaintext);
        $tokenModel = McpToken::firstOrFail();
        // Plaintext is never stored in DB (only SHA-256 hash).
        $this->assertNotSame($plaintext, $tokenModel->token_hash);
        $this->assertSame(hash('sha256', $plaintext), $tokenModel->token_hash);

        $headers = ['Authorization' => 'Bearer ' . $plaintext];

        // 1. Initialize handshake.
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('result.serverInfo.readOnly', true);

        // 2. tools/list exposes all 7 read-only tools.
        $listRes = $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/list',
        ], $headers)->assertOk();

        $toolNames = collect($listRes->json('result.tools'))->pluck('name')->all();
        $this->assertContains('list_orders', $toolNames);
        $this->assertContains('get_finance_summary', $toolNames);
        $this->assertContains('list_products_stock', $toolNames);
        $this->assertContains('get_stock_alerts', $toolNames);

        // 3. Call Finance tool: Income 3000, Spend 1800, Profit 1200, Inventory Value 5*900 = 4500.
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 3,
            'method' => 'tools/call',
            'params' => ['name' => 'get_finance_summary', 'arguments' => ['period' => '30']],
        ], $headers)
            ->assertOk()
            ->assertJsonPath('result.structuredContent.total_income', 3000)
            ->assertJsonPath('result.structuredContent.total_spend_cogs', 1800)
            ->assertJsonPath('result.structuredContent.net_profit', 1200)
            ->assertJsonPath('result.structuredContent.inventory_spend_value', 4500);

        // 4. Call Order details tool.
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 4,
            'method' => 'tools/call',
            'params' => ['name' => 'get_order_details', 'arguments' => ['order_id' => $this->order->id]],
        ], $headers)
            ->assertOk()
            ->assertJsonPath('result.structuredContent.found', true)
            ->assertJsonPath('result.structuredContent.direct_payment.bank_name', 'Commercial Bank')
            ->assertJsonPath('result.structuredContent.direct_payment.reference_number', 'CB-442211');

        // 5. Call Stock alerts tool (Alba Cinnamon has qty 5 -> low stock).
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 5,
            'method' => 'tools/call',
            'params' => ['name' => 'get_stock_alerts', 'arguments' => []],
        ], $headers)
            ->assertOk()
            ->assertJsonPath('result.structuredContent.low_stock_count', 1);

        // 6. Client Admin disables 'finance' scope -> finance tools vanish and return 403.
        $this->actingAs($this->admin)
            ->post(route('mcp.scopes.update'), [
                'scopes' => ['orders' => '1', 'inventory' => '1'],
            ])
            ->assertRedirect(route('mcp.index'));
        systemControl()->refresh();

        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 6,
            'method' => 'tools/call',
            'params' => ['name' => 'get_finance_summary', 'arguments' => []],
        ], $headers)->assertForbidden();

        // 7. Super Admin disables 'orders' at plan ceiling -> orders also blocked even though client left it on!
        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.features.update'), [
                'features' => $flags,
                'mcp_allowed_scopes' => ['inventory' => '1'],
            ]);
        systemControl()->refresh();

        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 7,
            'method' => 'tools/call',
            'params' => ['name' => 'list_orders', 'arguments' => []],
        ], $headers)->assertForbidden();

        // Inventory still works!
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 8,
            'method' => 'tools/call',
            'params' => ['name' => 'list_products_stock', 'arguments' => []],
        ], $headers)
            ->assertOk()
            ->assertJsonPath('result.structuredContent.count', 1);

        // 8. Audit logs recorded & CSV export works.
        $this->assertGreaterThanOrEqual(7, McpAuditLog::count());
        $csv = $this->actingAs($this->admin)->get(route('mcp.audit.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('get_finance_summary', $csv);

        // 9. Revoking token immediately returns 401.
        $this->actingAs($this->admin)->post(route('mcp.tokens.revoke', $tokenModel->id))->assertRedirect();
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 9,
            'method' => 'tools/list',
        ], $headers)->assertUnauthorized();
    }
}
