<?php

namespace Tests\Feature;

use App\Models\Configuration;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderNumberSequenceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        foreach ([
            'configuration_management',
            'view_configuration_management',
            'update_configuration_management',
            'order_management',
            'view_order_management',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        $role->syncPermissions(Permission::all());

        $this->admin = User::factory()->create();
        $this->admin->assignRole($role);

        Configuration::forceCreate(['currancy' => 'LKR']);
    }

    public function test_admin_can_configure_sequential_order_numbers_and_orders_auto_increment(): void
    {
        // Configure sequential numbering via Configurations -> Orders
        $this->actingAs($this->admin)
            ->put(route('configurations.threshold.update'), [
                'minimum_spent' => '1500',
                'order_number_mode' => 'sequential',
                'order_number_prefix' => 'cel',
                'order_number_next' => 1001,
                'order_number_padding' => 5,
            ])
            ->assertRedirect(route('configurations', ['section' => 'orders']));

        $config = Configuration::firstOrFail();
        $this->assertSame('sequential', $config->order_number_mode);
        $this->assertSame('CEL', $config->order_number_prefix);
        $this->assertSame(1001, (int) $config->order_number_next);
        $this->assertSame(5, (int) $config->order_number_padding);

        $first = Order::forceCreate([
            'user_id' => $this->admin->id,
            'customer_info_id' => 0,
            'sub_total_amount' => 2500,
            'delivery_fee' => 0,
            'delivery_option_id' => 0,
            'delivery_option_name' => '',
            'total_amount' => 2500,
            'currency' => 'LKR',
            'exchange_rate' => 1,
            'payment_status' => 'paid',
            'order_status' => 'pending',
            'payment_option' => 'cash_on_delivery',
        ]);

        $second = Order::forceCreate([
            'user_id' => $this->admin->id,
            'customer_info_id' => 0,
            'sub_total_amount' => 3000,
            'delivery_fee' => 0,
            'delivery_option_id' => 0,
            'delivery_option_name' => '',
            'total_amount' => 3000,
            'currency' => 'LKR',
            'exchange_rate' => 1,
            'payment_status' => 'pending',
            'order_status' => 'pending',
            'payment_option' => 'cash_on_delivery',
        ]);

        $this->assertSame('CEL-01001', $first->orderNumber());
        $this->assertSame('INV-CEL-01001', $first->invoiceNumber());
        $this->assertSame('RCP-CEL-01001', $first->receiptNumber());
        $this->assertSame('CEL-01002', $second->orderNumber());
        $this->assertSame(1003, (int) $config->fresh()->order_number_next);

        // Matching reference search finds sequential order, invoice, and paid receipt (and blocks unpaid receipt)
        $this->assertTrue(Order::matchingReference('CEL-01001')->whereKey($first->id)->exists());
        $this->assertTrue(Order::matchingReference('INV-CEL-01001')->whereKey($first->id)->exists());
        $this->assertTrue(Order::matchingReference('RCP-CEL-01001')->whereKey($first->id)->exists());
        $this->assertFalse(Order::matchingReference('RCP-CEL-01002')->whereKey($second->id)->exists());

        // Switching back to random keeps existing sequential orders intact and generates random code for new ones
        $this->actingAs($this->admin)
            ->put(route('configurations.threshold.update'), [
                'order_number_mode' => 'random',
            ])
            ->assertRedirect(route('configurations', ['section' => 'orders']));

        $third = Order::forceCreate([
            'user_id' => $this->admin->id,
            'customer_info_id' => 0,
            'sub_total_amount' => 1800,
            'delivery_fee' => 0,
            'delivery_option_id' => 0,
            'delivery_option_name' => '',
            'total_amount' => 1800,
            'currency' => 'LKR',
            'exchange_rate' => 1,
            'payment_status' => 'pending',
            'order_status' => 'pending',
            'payment_option' => 'cash_on_delivery',
        ]);

        $this->assertNull($third->order_number);
        $this->assertMatchesRegularExpression('/^ORD-[A-F0-9]{4}-[A-F0-9]{4}-[A-F0-9]{4}$/', $third->orderNumber());
        $this->assertSame('CEL-01001', $first->fresh()->orderNumber());
    }

    public function test_custom_pattern_with_year_month_day_and_custom_order_works(): void
    {
        $this->actingAs($this->admin)
            ->put(route('configurations.threshold.update'), [
                'order_number_mode' => 'sequential',
                'order_number_prefix' => 'cel',
                'order_number_next' => 42,
                'order_number_padding' => 4,
                'order_number_pattern' => '{YYYY}{MM}-{PREFIX}-{DD}-{SEQ}',
            ])
            ->assertRedirect(route('configurations', ['section' => 'orders']));

        $order = Order::forceCreate([
            'user_id' => $this->admin->id,
            'customer_info_id' => 0,
            'sub_total_amount' => 1200,
            'delivery_fee' => 0,
            'delivery_option_id' => 0,
            'delivery_option_name' => '',
            'total_amount' => 1200,
            'currency' => 'LKR',
            'exchange_rate' => 1,
            'payment_status' => 'paid',
            'order_status' => 'pending',
            'payment_option' => 'cash_on_delivery',
        ]);

        $expected = now()->format('Ym') . '-CEL-' . now()->format('d') . '-0042';
        $this->assertSame($expected, $order->orderNumber());
        $this->assertTrue(Order::matchingReference($expected)->whereKey($order->id)->exists());
    }

    public function test_order_sticker_supports_circle_and_square_with_mandatory_handling_icons(): void
    {
        $order = Order::forceCreate([
            'user_id' => $this->admin->id,
            'customer_info_id' => 0,
            'sub_total_amount' => 4500,
            'delivery_fee' => 0,
            'delivery_option_id' => 0,
            'delivery_option_name' => '',
            'total_amount' => 4500,
            'currency' => 'LKR',
            'exchange_rate' => 1,
            'payment_status' => 'pending',
            'order_status' => 'pending',
            'payment_option' => 'cash_on_delivery',
        ]);

        foreach (['circle' => 'is-circle', 'square' => 'is-square'] as $shape => $cssClass) {
            $this->actingAs($this->admin)
                ->get(route('orders.sticker', [$order->order_uuid, 'shape' => $shape]))
                ->assertOk()
                ->assertSee($cssClass, false)
                ->assertSee($order->orderNumber())
                ->assertSee('Handle', false)
                ->assertSee('With Care', false)
                ->assertSee('Keep', false)
                ->assertSee('Dry', false)
                ->assertSee('This Side', false)
                ->assertSee('Do Not', false)
                ->assertSee('Drop', false);
        }
    }
}
