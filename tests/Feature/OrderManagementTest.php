<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Configuration;
use App\Models\CustomerInfo;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderLog;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Variation;
use App\Models\VariationOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private const ALL = ['order_management', 'view_order_management', 'update_order_management', 'delete_order_management'];

    private User $admin;

    private User $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Configuration::query()->delete();
        Configuration::forceCreate(['currancy' => 'LKR']);
        Role::findOrCreate('user');

        $this->admin = $this->staff('admin', self::ALL);
        $this->customer = User::factory()->create(['email' => 'sam@example.com']);
        $this->customer->assignRole('user');

        $category = Category::forceCreate(['name' => 'Spices', 'slug' => 'spices', 'is_active' => true, 'created_by' => $this->admin->id]);
        $this->product = Product::forceCreate([
            'name' => 'Cloves', 'description' => 'A spice', 'price' => 10, 'category_id' => $category->id, 'created_by' => $this->admin->id,
            'is_active' => true, 'is_stock_available' => true, 'available_qty' => 10, 'is_sell_as_a_single_item' => false,
        ]);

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

    /** A placed order for 3 Cloves, with stock already taken as checkout does. */
    private function order(array $extra = [], int $quantity = 3, ?ProductVariant $variant = null): Order
    {
        $info = CustomerInfo::forceCreate(['user_id' => $this->customer->id, 'first_name' => 'Sam', 'last_name' => 'Lee', 'phone' => '+61 412 345 678', 'address' => '1 George St', 'city' => 'Sydney', 'state' => 'NSW', 'zip' => '2000', 'country' => 'AU', 'is_order_copy' => true]);
        $order = Order::forceCreate($extra + [
            'user_id' => $this->customer->id, 'customer_info_id' => $info->id, 'sub_total_amount' => 30, 'delivery_fee' => 0, 'total_amount' => 30,
            'payment_status' => 'pending', 'payment_option' => 'cash_on_delivery', 'order_status' => 'pending',
        ]);
        OrderItem::forceCreate(['order_id' => $order->id, 'product_id' => $this->product->id, 'product_variant_id' => $variant?->id, 'quantity' => $quantity, 'price' => 10, 'total' => 10 * $quantity, 'variation' => $variant ? json_encode($variant->load('options.variation')->chosenOptions()) : '[]']);
        $order->load('orderItems')->syncStock();

        return $order->fresh();
    }

    public function test_list_leaves_out_unfinished_card_payments_and_tabs_count_each_status(): void
    {
        $toShip = $this->order();
        $this->order(['order_status' => 'shipped']);
        $this->order(['order_status' => 'canceled']);
        $unfinished = $this->order(['payment_option' => 'payhere']);

        $all = $this->get('/orders')->assertOk()->assertSee('Unfinished payments');
        $this->assertNotContains($unfinished->id, $all->viewData('orders')->pluck('id')->all());
        $this->assertSame(3, $all->viewData('tabCounts')['']);
        $this->assertSame(1, $all->viewData('tabCounts')['cancelled']);

        $this->assertSame([$toShip->id], $this->get('/orders?order_status=pending')->viewData('orders')->pluck('id')->all());
        $this->assertSame([$unfinished->id], $this->get('/orders?view=unfinished')->viewData('orders')->pluck('id')->all());
    }

    public function test_search_finds_by_number_name_email_and_phone(): void
    {
        $order = $this->order();
        $other = $this->order();
        $other->customerInfo->update(['first_name' => 'Kim', 'phone' => '0771234567']);

        foreach ([$order->orderNumber() => [$order->id], 'Kim' => [$other->id], 'sam@example' => [$other->id, $order->id], '077123' => [$other->id]] as $term => $ids) {
            $this->assertSame($ids, $this->get('/orders?search='.urlencode($term))->viewData('orders')->pluck('id')->all(), "Searching {$term}");
        }
    }

    public function test_order_page_shows_items_with_options_and_survives_a_deleted_product(): void
    {
        $order = $this->order();
        $order->orderItems->first()->update(['variation' => json_encode([['variation_id' => 1, 'variation_name' => 'Size', 'option_id' => 1, 'name' => '250g']]), 'product_id' => null]);

        $this->get("/orders/show/{$order->order_uuid}")->assertOk()
            ->assertSee('Order '.$order->orderNumber())
            ->assertSee('250g')
            ->assertSee('Product no longer in the store')
            ->assertSee('sam@example.com')
            ->assertSee('Mark as shipped')
            ->assertSee('adm-print-header')
            ->assertSee('adm-order-item-num')
            ->assertSee('adm-print-footer')
            ->assertSee('FiveNeurals')
            ->assertDontSee('storage/products/');

        $this->get("/orders/edit/{$order->order_uuid}")->assertRedirect("/orders/show/{$order->order_uuid}");
    }

    public function test_shipping_logs_the_change_and_emails_only_when_asked(): void
    {
        Mail::fake();
        $order = $this->order();

        $this->post("/orders/status/{$order->order_uuid}", ['order_status' => 'shipped'])->assertSessionHas('success');
        $this->assertSame('shipped', $order->fresh()->order_status);
        $this->assertSame(1, OrderLog::where('order_id', $order->id)->where('status', 'shipped')->where('user_id', $this->admin->id)->count());

        $this->post("/orders/status/{$order->order_uuid}", ['order_status' => 'delivered', 'notify' => 1])
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'email queued'));
        $this->post("/orders/status/{$order->order_uuid}", ['order_status' => 'nonsense'])->assertSessionHasErrors('order_status');
    }

    public function test_cancelling_returns_stock_once_and_undoing_takes_it_again(): void
    {
        $order = $this->order();
        $this->assertSame(7, (int) $this->product->fresh()->available_qty);

        $this->post("/orders/status/{$order->order_uuid}", ['order_status' => 'cancelled', 'cancellation_reason' => 'Customer asked'])->assertSessionHas('success');
        $this->assertSame(10, (int) $this->product->fresh()->available_qty);
        $this->assertSame('Customer asked', $order->fresh()->cancellation_reason);

        // A second cancel changes nothing.
        $this->post("/orders/status/{$order->order_uuid}", ['order_status' => 'cancelled']);
        $this->assertSame(10, (int) $this->product->fresh()->available_qty);

        $this->post("/orders/status/{$order->order_uuid}", ['order_status' => 'pending']);
        $this->assertSame(7, (int) $this->product->fresh()->available_qty);
        $this->assertNull($order->fresh()->cancellation_reason);
    }

    public function test_cancelling_returns_stock_to_the_combination_bought(): void
    {
        $size = Variation::create(['name' => 'Size', 'is_active' => true]);
        $option = VariationOption::create(['name' => '100g', 'variation_id' => $size->id]);
        $variant = $this->product->variants()->create(['option_key' => (string) $option->id, 'price' => 10, 'stock' => 5]);
        $variant->options()->sync([$option->id]);
        $this->product->syncFromVariants();

        $order = $this->order([], 2, $variant);
        $this->assertSame(3, $variant->fresh()->stock);

        $this->post("/orders/status/{$order->order_uuid}", ['order_status' => 'cancelled']);
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertSame(5, (int) $this->product->fresh()->available_qty);
    }

    public function test_marking_an_unfinished_card_payment_as_paid_places_it_and_takes_stock(): void
    {
        $order = $this->order(['payment_option' => 'payhere']);
        $this->assertSame(10, (int) $this->product->fresh()->available_qty);

        $this->post("/orders/payment/{$order->order_uuid}", ['payment_status' => 'paid'])->assertSessionHas('success');

        $this->assertTrue($order->fresh()->isPaid());
        $this->assertNotNull($order->fresh()->payment_completed_at);
        $this->assertSame(7, (int) $this->product->fresh()->available_qty);
    }

    public function test_only_unfinished_orders_can_be_deleted(): void
    {
        $placed = $this->order();
        $unfinished = $this->order(['payment_option' => 'payhere']);

        $this->delete("/orders/delete/{$placed->order_uuid}")->assertSessionHas('danger');
        $this->assertNotNull($placed->fresh());

        $this->delete("/orders/delete/{$unfinished->order_uuid}")->assertRedirect('/orders?view=unfinished');
        $this->assertNull($unfinished->fresh());
        $this->assertSame(0, OrderItem::where('order_id', $unfinished->id)->count());
    }

    public function test_staff_who_can_only_view_cannot_change_or_delete(): void
    {
        $order = $this->order();
        $this->actingAs($this->staff('viewer', ['order_management', 'view_order_management']));

        $this->get("/orders/show/{$order->order_uuid}")->assertOk()->assertDontSee('Mark as shipped')->assertDontSee('Change status');
        $this->post("/orders/status/{$order->order_uuid}", ['order_status' => 'shipped'])->assertForbidden();
        $this->post("/orders/payment/{$order->order_uuid}", ['payment_status' => 'paid'])->assertForbidden();
        $this->delete("/orders/delete/{$order->order_uuid}")->assertForbidden();
        $this->assertSame('pending', $order->fresh()->order_status);
    }
}
