<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Configuration;
use App\Models\Order;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Models\SystemPlan;
use App\Models\SystemPlanPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class SuperAdminControlTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private User $superAdmin;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        $adminRole = Role::findOrCreate('admin');
        $superRole = Role::findOrCreate('superadmin');

        $adminPerms = [
            'dashboard', 'view_dashboard',
            'user_management', 'view_user_management', 'create_user_management', 'update_user_management', 'delete_user_management', 'restore_user_management',
            'role_management', 'view_role_management', 'create_role_management', 'update_role_management',
            'product_management', 'view_product_management', 'create_product_management', 'update_product_management',
            'order_management', 'view_order_management', 'update_order_management',
            'finance_management', 'view_finance_management', 'export_finance_management',
            'activity_management',
            'configuration_management', 'view_configuration_management', 'update_configuration_management',
            'setting_management',
        ];

        foreach (\App\Models\Permissions::$modules as $module => $actions) {
            Permission::findOrCreate($module);
            foreach ($actions as $action) {
                Permission::findOrCreate("{$action}_{$module}");
            }
        }

        foreach ($adminPerms as $perm) {
            $adminRole->givePermissionTo(Permission::findOrCreate($perm));
        }

        $superRole->syncPermissions(Permission::where('guard_name', 'web')->get());

        $this->superAdmin = User::factory()->create([
            'name' => 'FiveNeurals Super Admin',
            'email' => 'superadmin@fiveneurals.test',
        ]);
        $this->superAdmin->assignRole($superRole);

        $this->admin = User::factory()->create([
            'name' => 'Store Owner Admin',
            'email' => 'owner@store.test',
        ]);
        $this->admin->assignRole($adminRole);

        $this->category = Category::forceCreate([
            'name' => 'Spices',
            'slug' => 'spices',
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_only_superadmin_can_access_platform_control_console(): void
    {
        $this->actingAs($this->admin)->get(route('superadmin.index'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('superadmin.plan.update'), [])->assertForbidden();
        $this->actingAs($this->admin)->post(route('superadmin.features.update'), [])->assertForbidden();
        $this->actingAs($this->admin)->post(route('superadmin.payments.store'), [])->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->get(route('superadmin.index'))
            ->assertOk()
            ->assertSee('Platform Control')
            ->assertSee('Plan &amp; Quotas', false)
            ->assertSee('System Features')
            ->assertSee('Client Payments');
    }

    public function test_superadmin_account_and_role_are_hidden_from_regular_admins_but_visible_to_superadmin(): void
    {
        // Regular admin cannot see superadmin in Users list, CSV export, edit page, or Roles page.
        $this->actingAs($this->admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('owner@store.test')
            ->assertDontSee('superadmin@fiveneurals.test');

        $csv = $this->actingAs($this->admin)->get(route('users.export'))->assertOk()->streamedContent();
        $this->assertStringNotContainsString('superadmin@fiveneurals.test', $csv);

        $this->actingAs($this->admin)
            ->get(route('users.edit', $this->superAdmin->id))
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertDontSee('superadmin');

        // Super Admin sees ALL staff accounts including superadmin & store owner admin, and ALL roles.
        $this->actingAs($this->superAdmin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('superadmin@fiveneurals.test')
            ->assertSee('owner@store.test');

        $this->actingAs($this->superAdmin)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertSee('superadmin');
    }

    public function test_superadmin_can_enable_and_disable_system_features(): void
    {
        // Disable finance and csv_exports (keep all others enabled).
        $flags = systemControl()->defaultFeatureFlags();
        $flags['finance'] = false;
        $flags['csv_exports'] = false;

        $payload = ['features' => array_filter($flags)];

        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.features.update'), $payload)
            ->assertRedirect(route('superadmin.index', ['tab' => 'features']));

        systemControl()->refresh();

        // Regular admin is blocked from disabled features and does not see Finance in sidebar.
        $this->actingAs($this->admin)->get(route('finance.index'))->assertForbidden()->assertSee('Finance (Spend &amp; Income) is disabled', false);
        $this->actingAs($this->admin)->get(route('orders.export'))->assertForbidden();
        $this->actingAs($this->admin)->get('/dashboard')->assertOk()->assertDontSee(route('finance.index'));

        // Super Admin still has full access to disabled features.
        $this->actingAs($this->superAdmin)->get(route('finance.index'))->assertOk();
        $this->actingAs($this->superAdmin)->get(route('orders.export'))->assertOk();
    }

    public function test_feature_toggles_page_names_each_switch_by_its_feature_key(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('superadmin.index', ['tab' => 'features']))
            ->assertOk();

        foreach (array_keys(\App\Support\SystemControl::FEATURES) as $key) {
            $response->assertSee('name="features['.$key.']"', false);
            $response->assertSee('id="feat_'.$key.'"', false);
        }

        $response->assertDontSee('name="features[0]"', false);
    }

    public function test_plan_quotas_enforce_monthly_and_total_product_and_user_limits(): void
    {
        $start = now()->startOfMonth()->format('Y-m-d');
        $end = now()->endOfMonth()->format('Y-m-d');

        // Configure Starter Plan: max 1 product/month, max 1 product total, max 1 user/month (admin already counts as 1).
        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.plan.update'), [
                'plan_name' => 'Starter Plan',
                'plan_price' => 4500,
                'billing_cycle' => 'monthly',
                'cycle_start_date' => $start,
                'cycle_end_date' => $end,
                'max_users_monthly' => 1,
                'max_users_total' => 5,
                'max_products_monthly' => 1,
                'max_products_total' => 2,
            ])
            ->assertRedirect(route('superadmin.index', ['tab' => 'plan']));

        systemControl()->refresh();

        // First product by admin succeeds.
        $this->actingAs($this->admin)
            ->post(route('products.store'), [
                'name' => 'First Spice',
                'description' => 'Within limit',
                'price' => 500,
                'purchase_price' => 300,
                'category_id' => $this->category->id,
                'available_qty' => 5,
                'is_active' => 1,
            ])
            ->assertRedirect(route('products'));

        // Second product in same cycle by regular admin is blocked by monthly quota.
        $this->actingAs($this->admin)
            ->post(route('products.store'), [
                'name' => 'Second Spice Blocked',
                'description' => 'Over monthly limit',
                'price' => 500,
                'purchase_price' => 300,
                'category_id' => $this->category->id,
                'available_qty' => 5,
                'is_active' => 1,
            ])
            ->assertSessionHas('error');

        $this->assertNull(Product::where('name', 'Second Spice Blocked')->first());

        // Customer signup is blocked because 1 non-superadmin user ($this->admin) was already created this cycle.
        auth()->logout();
        $this->post('/register', [
            'name' => 'Blocked Customer',
            'email' => 'blocked.customer@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertSessionHasErrors('email');

        $this->assertNull(User::where('email', 'blocked.customer@example.com')->first());
    }

    public function test_client_payment_recording_and_system_suspension(): void
    {
        // Record a paid client payment and sync cycle dates.
        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.payments.store'), [
                'amount' => 15000,
                'paid_at' => '2026-11-24',
                'period_start' => '2026-12-01',
                'period_end' => '2026-12-31',
                'status' => 'paid',
                'payment_method' => 'Bank Transfer',
                'reference' => 'FN-INV-101',
                'notes' => 'December subscription',
                'sync_plan_cycle' => 1,
            ])
            ->assertRedirect(route('superadmin.index', ['tab' => 'payments']));

        $plan = SystemPlan::firstOrFail();
        $this->assertSame('paid', $plan->payment_status);
        $this->assertSame('2026-12-01', $plan->cycle_start_date->format('Y-m-d'));
        $this->assertSame('2026-12-31', $plan->cycle_end_date->format('Y-m-d'));
        $this->assertSame(1, SystemPlanPayment::where('reference', 'FN-INV-101')->count());

        // Export payments CSV works.
        $csv = $this->actingAs($this->superAdmin)
            ->get(route('superadmin.payments.export'))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('FN-INV-101', $csv);

        // Suspend the client system.
        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.payment-status.update'), [
                'payment_status' => 'suspended',
                'is_suspended' => 1,
                'suspension_message' => 'Please settle invoice FN-INV-102.',
            ])
            ->assertRedirect(route('superadmin.index', ['tab' => 'payments']));

        systemControl()->refresh();

        // Regular admin receives 503 Suspended page; Super Admin retains full access.
        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertStatus(503)
            ->assertSee('Please settle invoice FN-INV-102.');

        $this->actingAs($this->superAdmin)
            ->get(route('superadmin.index'))
            ->assertOk();
    }

    public function test_role_permissions_save_reliably_and_auto_enable_parent_module(): void
    {
        $managerRole = Role::findOrCreate('manager');

        // Assign only a child permission — controller should auto-include parent module permission & sync cleanly.
        $this->actingAs($this->admin)
            ->post(route('role.updatePermissions', $managerRole->id), [
                'permission_names' => ['view_finance_management', 'export_finance_management', 'view_order_management'],
            ])
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('success');

        $managerRole->refresh();
        $this->assertTrue($managerRole->hasPermissionTo('finance_management'));
        $this->assertTrue($managerRole->hasPermissionTo('view_finance_management'));
        $this->assertTrue($managerRole->hasPermissionTo('export_finance_management'));
        $this->assertTrue($managerRole->hasPermissionTo('order_management'));
        $this->assertTrue($managerRole->hasPermissionTo('view_order_management'));

        // Super Admin can also update the admin role's permissions directly.
        $adminRole = Role::findByName('admin');
        $this->actingAs($this->superAdmin)
            ->post(route('role.updatePermissions', $adminRole->id), [
                'permission_names' => ['view_product_management'],
            ])
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('success');

        $adminRole->refresh();
        $this->assertTrue($adminRole->hasPermissionTo('product_management'));
        $this->assertTrue($adminRole->hasPermissionTo('view_product_management'));

        // Invite staff form renders balanced card footer + guide panel.
        $this->actingAs($this->superAdmin)
            ->get(route('users.create'))
            ->assertOk()
            ->assertSee('adm-form-card-footer')
            ->assertSee('How invitations work');
    }

    public function test_non_superadmin_roles_cannot_see_superadmin_activity_logs_or_user_filter(): void
    {
        ActivityLog::forceCreate([
            'user_id' => $this->superAdmin->id,
            'action' => 'login',
            'model' => 'User',
            'model_id' => $this->superAdmin->id,
            'description' => 'Super Admin signed in secretly.',
        ]);

        ActivityLog::forceCreate([
            'user_id' => $this->admin->id,
            'action' => 'updated',
            'model' => 'Product',
            'model_id' => 1,
            'description' => 'Admin updated spice price.',
        ]);

        // Regular admin does not see superadmin logs or superadmin user in filter dropdown or CSV export.
        $adminRes = $this->actingAs($this->admin)
            ->get(route('activity-log.index'))
            ->assertOk()
            ->assertSee('Admin updated spice price.')
            ->assertDontSee('Super Admin signed in secretly.')
            ->assertDontSee('FiveNeurals Super Admin');

        $this->assertFalse($adminRes->viewData('users')->contains('id', $this->superAdmin->id));

        $csv = $this->actingAs($this->admin)->get(route('activity.logs.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Admin updated spice price.', $csv);
        $this->assertStringNotContainsString('Super Admin signed in secretly.', $csv);

        // Super Admin sees all logs and all users in the filter dropdown.
        $superRes = $this->actingAs($this->superAdmin)
            ->get(route('activity-log.index'))
            ->assertOk()
            ->assertSee('Super Admin signed in secretly.')
            ->assertSee('Admin updated spice price.')
            ->assertSee('FiveNeurals Super Admin');

        $this->assertTrue($superRes->viewData('users')->contains('id', $this->superAdmin->id));
    }

    public function test_direct_payment_checkout_slip_upload_and_admin_confirmation_with_remarks(): void
    {
        Storage::fake('public');
        Mail::fake();

        $config = Configuration::first() ?? Configuration::forceCreate(['currancy' => 'LKR']);
        $directOption = PaymentOption::firstOrCreate(
            ['slug' => 'direct_payment'],
            ['name' => 'Direct Bank Transfer', 'is_active' => true]
        );

        // Admin configures Direct Payment bank instructions.
        $this->actingAs($this->admin)
            ->put(route('configurations.payments'), [
                'payments' => [
                    $directOption->id => ['name' => 'Direct Bank Transfer', 'is_active' => '1'],
                ],
                'direct_payment_instructions' => 'Commercial Bank · Acc 1234567890 · Colombo',
            ])
            ->assertRedirect();

        $this->assertSame('Commercial Bank · Acc 1234567890 · Colombo', $config->fresh()->direct_payment_instructions);

        $customer = User::factory()->create(['name' => 'Kavi Perera', 'email' => 'kavi@example.com']);
        $customer->assignRole('user');

        $product = Product::forceCreate([
            'name' => 'Ceylon Cloves 100g',
            'description' => 'Organic cloves',
            'price' => 1200,
            'purchase_price' => 700,
            'category_id' => $this->category->id,
            'created_by' => $this->admin->id,
            'is_active' => true,
            'is_stock_available' => true,
            'available_qty' => 10,
            'is_sell_as_a_single_item' => true,
        ]);

        Cart::forceCreate([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 1200,
            'total' => 2400,
            'status' => 'pending',
        ]);

        // Checkout page displays direct payment fields and bank instructions.
        $this->actingAs($customer)
            ->get(route('cart.checkout'))
            ->assertOk()
            ->assertSee('Direct Bank Transfer Details')
            ->assertSee('Commercial Bank · Acc 1234567890 · Colombo');

        // Submitting direct payment without required details fails validation.
        $this->actingAs($customer)
            ->post(route('cart.checkout.process'), [
                'first_name' => 'Kavi',
                'last_name' => 'Perera',
                'phone' => '+94 77 555 1234',
                'address' => '10 Galle Road',
                'city' => 'Colombo',
                'state' => 'Western',
                'zip' => '00300',
                'country' => 'LK',
                'payment_method' => 'direct_payment',
            ])
            ->assertSessionHasErrors([
                'direct_payment_bank',
                'direct_payment_date',
                'direct_payment_amount',
                'direct_payment_reference',
                'direct_payment_slip',
            ]);

        // Submitting with full direct payment details and slip succeeds.
        $slip = UploadedFile::fake()->create('bank-slip.pdf', 120, 'application/pdf');

        $this->actingAs($customer)
            ->post(route('cart.checkout.process'), [
                'first_name' => 'Kavi',
                'last_name' => 'Perera',
                'phone' => '+94 77 555 1234',
                'address' => '10 Galle Road',
                'city' => 'Colombo',
                'state' => 'Western',
                'zip' => '00300',
                'country' => 'LK',
                'payment_method' => 'direct_payment',
                'direct_payment_bank' => 'Sampath Bank',
                'direct_payment_date' => '2026-11-24',
                'direct_payment_amount' => '2400.00',
                'direct_payment_reference' => 'SMP-998877',
                'direct_payment_slip' => $slip,
            ])
            ->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('direct_payment', $order->payment_option);
        $this->assertSame('pending', $order->payment_status);
        $this->assertTrue($order->isPlaced());
        $this->assertSame('Sampath Bank', $order->direct_payment_bank);
        $this->assertSame('SMP-998877', $order->direct_payment_reference);
        $this->assertNotNull($order->direct_payment_slip);
        Storage::disk('public')->assertExists($order->direct_payment_slip);

        // Admin sees direct payment details & slip inside order page and confirms with remarks.
        $this->actingAs($this->admin)
            ->get(route('orders.show', $order->order_uuid))
            ->assertOk()
            ->assertSee('Direct Bank Transfer')
            ->assertSee('Sampath Bank')
            ->assertSee('SMP-998877')
            ->assertSee('Confirm payment');

        $this->actingAs($this->admin)
            ->post(route('orders.payment', $order->order_uuid), [
                'payment_status' => 'paid',
                'payment_remarks' => 'Verified on Sampath Bank statement.',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame($this->admin->id, (int) $order->payment_confirmed_by);
        $this->assertSame('Verified on Sampath Bank statement.', $order->payment_remarks);
    }
}
