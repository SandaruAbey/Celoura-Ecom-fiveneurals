<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\CustomerInfo;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class CurrencyManagementTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private const ALL = ['configuration_management', 'view_configuration_management', 'create_configuration_management', 'update_configuration_management', 'delete_configuration_management'];

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        $this->actingAs($this->staff('admin', self::ALL));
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

    private function usd(array $extra = []): Currency
    {
        return Currency::create($extra + ['code' => 'USD', 'name' => 'United States Dollar', 'symbol' => '$', 'base_per_unit' => 300, 'rounding' => 'ninety_nine', 'is_active' => true]);
    }

    public function test_the_migration_makes_the_store_currency_the_base(): void
    {
        $base = Currency::base();

        $this->assertTrue($base->is_base);
        $this->assertSame('LKR', $base->code);
        $this->assertSame('Rs 1,250.00', $base->format(1250));
    }

    public function test_conversion_and_rounding(): void
    {
        $usd = $this->usd();

        $this->assertSame(4.99, $usd->convert(1250));      // 4.17 up to .99
        $this->assertSame(4.99, $usd->convert(1497));      // 4.99 stays
        $this->assertSame(5.99, $usd->convert(1500));      // 5.00 up to 5.99
        $this->assertSame(4.17, $usd->convert(1250, round: false));
        $this->assertSame('$4.99', $usd->format(4.99));

        $usd->rounding = 'whole';
        $this->assertSame(4.0, $usd->convert(1250));
        $this->assertSame('$4', $usd->format(4));
        $this->assertSame(1.0, $usd->convert(10));         // never rounds a price to nothing

        $usd->rounding = 'exact';
        $this->assertSame(4.17, $usd->convert(1250));
        $this->assertSame(1251.0, $usd->toBase(4.17));
        $this->assertSame('1 USD = 300.00 LKR', $usd->rateLabel());
    }

    public function test_adding_a_currency(): void
    {
        $this->post('/configurations/currencies', ['code' => 'usd', 'symbol' => '$', 'base_per_unit' => '1,300.5', 'rounding' => 'exact', 'is_active' => 1])
            ->assertRedirect('/configurations/currencies');

        $usd = Currency::where('code', 'USD')->firstOrFail();
        $this->assertSame('United States Dollar', $usd->name);
        $this->assertSame(1300.5, $usd->base_per_unit);
        $this->assertNotNull($usd->rate_updated_at);
        $this->assertSame(['LKR', 'USD'], Currency::offered()->pluck('code')->all());
    }

    public function test_bad_input_is_refused(): void
    {
        $this->usd();

        $this->post('/configurations/currencies', ['code' => 'USD', 'symbol' => '$', 'base_per_unit' => 300, 'rounding' => 'exact'])->assertSessionHasErrors('code');
        $this->post('/configurations/currencies', ['code' => 'XYZ', 'symbol' => '$', 'base_per_unit' => 300, 'rounding' => 'exact'])->assertSessionHasErrors('code');
        $this->post('/configurations/currencies', ['code' => 'AUD', 'symbol' => '$', 'base_per_unit' => 0, 'rounding' => 'exact'])->assertSessionHasErrors('base_per_unit');
        $this->post('/configurations/currencies', ['code' => 'AUD', 'symbol' => '', 'base_per_unit' => 'abc', 'rounding' => 'odd'])->assertSessionHasErrors(['symbol', 'base_per_unit', 'rounding']);
    }

    public function test_editing_updates_the_rate_date_only_when_the_rate_changes(): void
    {
        $usd = $this->usd(['rate_updated_at' => now()->subMonth()]);

        $this->put("/configurations/currencies/{$usd->id}", ['symbol' => 'US$', 'base_per_unit' => 300, 'rounding' => 'whole', 'is_active' => 1])->assertRedirect('/configurations/currencies');
        $this->assertTrue($usd->fresh()->rate_updated_at->lt(now()->subWeek()));

        $this->put("/configurations/currencies/{$usd->id}", ['symbol' => 'US$', 'base_per_unit' => 310, 'rounding' => 'whole', 'is_active' => 0])->assertRedirect('/configurations/currencies');
        $usd->refresh();
        $this->assertSame([310.0, 'US$', 'whole', false], [$usd->base_per_unit, $usd->symbol, $usd->rounding, $usd->is_active]);
        $this->assertTrue($usd->rate_updated_at->gt(now()->subMinute()));
        $this->assertSame(['LKR'], Currency::offered()->pluck('code')->all());

        $this->put("/configurations/currencies/{$usd->id}", ['code' => 'EUR', 'symbol' => '€', 'base_per_unit' => 310, 'rounding' => 'whole'])->assertSessionHasErrors('code');
    }

    public function test_the_base_currency_cannot_be_changed_switched_off_or_deleted(): void
    {
        $base = Currency::base();

        $this->get("/configurations/currencies/{$base->id}/edit")->assertNotFound();
        $this->post("/configurations/currencies/{$base->id}/status")->assertNotFound();
        $this->delete("/configurations/currencies/{$base->id}")->assertNotFound();
        $this->assertTrue($base->fresh()->is_active);
    }

    public function test_a_currency_with_orders_cannot_be_deleted(): void
    {
        $usd = $this->usd();
        $buyer = User::factory()->create();
        Order::forceCreate([
            'customer_info_id' => CustomerInfo::forceCreate(['user_id' => $buyer->id, 'is_order_copy' => true])->id,
            'user_id' => $buyer->id, 'total_amount' => 10, 'currency' => 'USD', 'exchange_rate' => 300, 'order_status' => 'pending',
        ]);

        $this->delete("/configurations/currencies/{$usd->id}")->assertSessionHas('danger');
        $this->assertModelExists($usd);

        $aud = Currency::create(['code' => 'AUD', 'name' => 'Australian Dollar', 'symbol' => 'A$', 'base_per_unit' => 200, 'rounding' => 'exact']);
        $this->delete("/configurations/currencies/{$aud->id}")->assertSessionHas('success');
        $this->assertModelMissing($aud);
    }

    public function test_pages_show_and_permissions_are_checked(): void
    {
        $usd = $this->usd();

        $this->get('/configurations/currencies')->assertOk()->assertSee('1 USD = 300.00 LKR')->assertSee('Rs 1,500.00')->assertSee('$5.99');
        $this->get('/configurations/currencies/create')->assertOk()->assertDontSee('<option value="USD"', false)->assertSee('<option value="AUD"', false);
        $this->get("/configurations/currencies/{$usd->id}/edit")->assertOk();

        $this->actingAs($this->staff('viewer', ['configuration_management', 'view_configuration_management']));
        $this->get('/configurations/currencies')->assertOk()->assertDontSee('Add currency');
        $this->post('/configurations/currencies', ['code' => 'AUD', 'symbol' => 'A$', 'base_per_unit' => 200, 'rounding' => 'exact'])->assertForbidden();
        $this->put("/configurations/currencies/{$usd->id}", ['symbol' => 'X', 'base_per_unit' => 1, 'rounding' => 'exact'])->assertForbidden();
        $this->delete("/configurations/currencies/{$usd->id}")->assertForbidden();
    }

    public function test_existing_orders_are_in_the_base_currency(): void
    {
        $buyer = User::factory()->create();
        $order = Order::forceCreate([
            'customer_info_id' => CustomerInfo::forceCreate(['user_id' => $buyer->id, 'is_order_copy' => true])->id,
            'user_id' => $buyer->id, 'total_amount' => 10, 'order_status' => 'pending',
        ])->fresh();

        $this->assertSame('LKR', $order->currency);
        $this->assertEquals(1, $order->exchange_rate);
    }
}
