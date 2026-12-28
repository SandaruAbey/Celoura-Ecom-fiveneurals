<?php

namespace Tests\Feature;

use App\Models\CustomerInfo;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        $this->admin = $this->staff('admin', ['customer_management', 'view_customer_management', 'block_customer_management', 'view_order_management']);
        $this->actingAs($this->admin);
    }

    private function staff(string $role, array $permissions): User
    {
        $role = Role::findOrCreate($role);
        foreach ($permissions as $name) {
            $role->givePermissionTo(Permission::findOrCreate($name));
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function customer(array $extra = []): User
    {
        $user = User::factory()->create($extra);
        $user->assignRole('user');

        return $user;
    }

    private function order(User $user, float $total, array $extra = []): Order
    {
        return Order::forceCreate($extra + [
            'customer_info_id' => CustomerInfo::forceCreate(['user_id' => $user->id, 'is_order_copy' => true])->id,
            'user_id' => $user->id, 'total_amount' => $total, 'order_status' => 'pending',
            'payment_status' => 'paid', 'payment_option' => 'stripe',
        ]);
    }

    public function test_spending_counts_only_real_sales(): void
    {
        $ann = $this->customer(['name' => 'Ann Buyer']);
        $this->order($ann, 100);
        $this->order($ann, 50, ['payment_status' => 'unpaid', 'payment_option' => 'cash_on_delivery']);
        $this->order($ann, 900, ['order_status' => 'cancelled']);
        $this->order($ann, 700, ['payment_status' => 'unpaid']);

        $customers = $this->get('/customers')->assertOk()->viewData('customers');
        $row = $customers->firstWhere('id', $ann->id);

        // Paid and cash on delivery count. The cancelled order is placed but not a sale. The unfinished card payment is neither.
        $this->assertSame(3, (int) $row->placed_orders_count);
        $this->assertEquals(150, $row->spent);

        $this->get("/customers/show/{$ann->id}")->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['orders'] === 3 && $stats['spent'] === 150.0 && $stats['average'] === 75.0 && $stats['cancelled'] === 1)
            ->assertSee('Unfinished payment');
    }

    public function test_list_leaves_out_staff_and_searches_filters_and_sorts(): void
    {
        $ann = $this->customer(['name' => 'Ann Buyer', 'email' => 'ann@example.com']);
        $bob = $this->customer(['name' => 'Bob Shopper', 'is_blocked' => true]);
        CustomerInfo::forceCreate(['user_id' => $bob->id, 'phone' => '+61 400 111 222']);
        $this->order($bob, 300);
        $this->order($ann, 20);

        $this->get('/customers')->assertOk()->assertSee('Ann Buyer')->assertDontSee($this->admin->email);
        $this->get('/customers?search=ann@ex')->assertSee('Ann Buyer')->assertDontSee('Bob Shopper');
        $this->get('/customers?search=400 111')->assertSee('Bob Shopper')->assertDontSee('Ann Buyer');
        $this->get('/customers?status=blocked')->assertSee('Bob Shopper')->assertDontSee('Ann Buyer');
        $this->get('/customers?sort=spent')->assertSeeInOrder(['Bob Shopper', 'Ann Buyer']);
        $this->get('/customers?sort=nonsense')->assertOk();
    }

    public function test_staff_accounts_are_not_shown_as_customers(): void
    {
        $this->get("/customers/show/{$this->admin->id}")->assertNotFound();
        $this->get('/customers/show/99999')->assertNotFound();
    }

    public function test_address_falls_back_to_the_latest_order_and_shows_the_postcode(): void
    {
        $ann = $this->customer();
        $copy = CustomerInfo::forceCreate(['user_id' => $ann->id, 'is_order_copy' => true, 'address' => '1 Spice Lane', 'city' => 'Melbourne', 'zip' => '3000', 'country' => 'AU']);
        $this->order($ann, 20, ['customer_info_id' => $copy->id]);

        $this->get("/customers/show/{$ann->id}")->assertOk()
            ->assertSee('From their latest order')
            ->assertSee('1 Spice Lane')
            ->assertSee('Melbourne, 3000');
    }

    public function test_blocking_needs_post_and_its_permission_and_is_logged(): void
    {
        $ann = $this->customer();

        $this->get("/customers/block/{$ann->id}")->assertNotFound();
        $this->post("/customers/block/{$ann->id}")->assertRedirect();
        $this->assertTrue((bool) $ann->fresh()->is_blocked);
        $this->assertDatabaseHas('activity_logs', ['action' => 'blocked', 'model_type' => 'User', 'model_id' => $ann->id]);

        $this->post("/customers/block/{$ann->id}");
        $this->assertFalse((bool) $ann->fresh()->is_blocked);

        $this->post("/customers/block/{$this->admin->id}")->assertNotFound();

        $this->actingAs($this->staff('viewer', ['customer_management', 'view_customer_management']));
        $this->get("/customers/show/{$ann->id}")->assertOk()->assertDontSee('Block customer');
        $this->post("/customers/block/{$ann->id}")->assertForbidden();
    }

    public function test_a_blocked_customer_who_is_signed_in_is_signed_out(): void
    {
        $ann = $this->customer(['email_verified_at' => now()]);
        $this->actingAs($ann)->get('/')->assertOk();

        $ann->forceFill(['is_blocked' => true])->save();

        $this->actingAs($ann->fresh())->get('/cart')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
