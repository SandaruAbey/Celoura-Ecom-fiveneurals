<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Courier;
use App\Models\CustomerInfo;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class OrderTrackingReceiptAndReviewsTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private User $admin;

    private User $customer;

    private Product $product;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        $adminRole = Role::findOrCreate('admin');

        foreach ([
            'order_management', 'view_order_management', 'update_order_management',
            'courier_management', 'view_courier_management', 'create_courier_management', 'update_courier_management', 'delete_courier_management',
            'review_management', 'view_review_management', 'reply_review_management', 'delete_review_management',
        ] as $perm) {
            $adminRole->givePermissionTo(Permission::findOrCreate($perm));
        }

        $this->admin = User::factory()->create(['name' => 'Store Admin', 'email' => 'admin-track@celoura.test']);
        $this->admin->assignRole($adminRole);

        $this->customer = User::factory()->create(['name' => 'Dilani Perera', 'email' => 'dilani@celoura.test']);
        $this->customer->assignRole('user');

        $info = CustomerInfo::forceCreate([
            'user_id' => $this->customer->id,
            'first_name' => 'Dilani',
            'last_name' => 'Perera',
            'phone' => '0771234567',
            'address' => '42 Flower Road',
            'city' => 'Colombo',
            'state' => 'Western',
            'zip' => '00700',
            'country' => 'LK',
        ]);

        $cat = Category::forceCreate([
            'name' => 'Gift Boxes',
            'slug' => 'gift-boxes',
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        $this->product = Product::forceCreate([
            'name' => 'Blush Ribbon Hamper',
            'description' => 'Luxury hamper',
            'price' => 7200,
            'is_active' => true,
            'category_id' => $cat->id,
            'created_by' => $this->admin->id,
            'is_stock_available' => true,
            'available_qty' => 20,
        ]);

        $this->order = Order::forceCreate([
            'user_id' => $this->customer->id,
            'customer_info_id' => $info->id,
            'order_status' => 'pending',
            'payment_status' => 'pending',
            'payment_option' => 'direct_payment',
            'sub_total_amount' => 7200,
            'delivery_fee' => 0,
            'total_amount' => 7200,
            'currency' => 'LKR',
            'exchange_rate' => 1,
        ]);

        OrderItem::forceCreate([
            'order_id' => $this->order->id,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'price' => 7200,
            'total' => 7200,
        ]);
    }

    public function test_courier_config_and_optional_tracking_autofill_shown_to_customer_and_rate_prompt_on_delivered(): void
    {
        Mail::fake();

        // Admin configures a courier
        $this->actingAs($this->admin)
            ->post(route('couriers.store'), [
                'name' => 'Koombiyo Delivery',
                'tracking_url' => 'https://koombiyodelivery.lk/track',
                'phone' => '+94114500500',
                'notes' => 'Next-day express',
                'is_active' => 1,
            ])
            ->assertRedirect(route('couriers.index'));

        $courier = Courier::where('name', 'Koombiyo Delivery')->firstOrFail();

        // Unpaid direct bank transfer cannot be shipped before payment is verified
        $this->actingAs($this->admin)
            ->from(route('orders.show', $this->order->order_uuid))
            ->post(route('orders.status', $this->order->order_uuid), [
                'order_status' => 'shipped',
                'courier_id' => $courier->id,
                'tracking_number' => 'KMB-998877',
                'notify' => 1,
            ])
            ->assertSessionHasErrors('payment_status');

        $this->assertSame('pending', $this->order->fresh()->order_status);

        // Admin verifies payment + marks order as shipped together in unified status form
        $this->actingAs($this->admin)
            ->post(route('orders.status', $this->order->order_uuid), [
                'order_status' => 'shipped',
                'payment_status' => 'paid',
                'courier_id' => $courier->id,
                'tracking_number' => 'KMB-998877',
                'notify' => 1,
            ])
            ->assertRedirect();

        $this->order->refresh();
        $this->assertSame('paid', $this->order->payment_status);
        $this->assertSame('shipped', $this->order->order_status);
        $this->assertSame('Koombiyo Delivery', $this->order->courier_name);
        $this->assertSame('KMB-998877', $this->order->tracking_number);
        $this->assertSame('https://koombiyodelivery.lk/track', $this->order->courier_tracking_url);

        // Customer received in-app notification for shipped status
        $this->assertGreaterThanOrEqual(1, $this->customer->notifications()->count());

        // Customer sees courier & tracking details on their order profile
        $this->actingAs($this->customer)
            ->get(route('my.orders'))
            ->assertOk()
            ->assertSee('Koombiyo Delivery')
            ->assertSee('KMB-998877')
            ->assertSee('https://koombiyodelivery.lk/track', false)
            ->assertDontSee('Rate Product');

        // Admin marks order as delivered -> customer gets notification & sees "Rate Product" prompt
        $this->actingAs($this->admin)
            ->post(route('orders.status', $this->order->order_uuid), [
                'order_status' => 'delivered',
                'notify' => 1,
            ])
            ->assertRedirect();

        $this->assertGreaterThanOrEqual(2, $this->customer->fresh()->notifications()->count());

        $this->actingAs($this->customer)
            ->get(route('my.orders'))
            ->assertOk()
            ->assertSee('Rate Product')
            ->assertSee(route('product.show', $this->product->id) . '#reviews', false);
    }

    public function test_payment_confirmation_sends_receipt_notification_and_shows_branded_receipt(): void
    {
        Mail::fake();

        $this->actingAs($this->admin)
            ->post(route('orders.payment', $this->order->order_uuid), [
                'payment_status' => 'paid',
                'payment_remarks' => 'Verified BOC transfer',
            ])
            ->assertRedirect();

        $this->assertSame('paid', $this->order->fresh()->payment_status);

        Mail::assertQueued(\App\Mail\OrderUpdateMail::class, fn ($mail) => $mail->hasTo($this->customer->email)
            && str_contains($mail->render(), $this->order->receiptNumber()));
        Mail::assertNothingSent();

        // Customer gets in-app payment confirmation notification
        $notif = $this->customer->notifications()->latest()->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('Payment Confirmed', $notif->data['title']);

        // Customer can open printable receipt styled with email brand colors
        $this->actingAs($this->customer)
            ->get(route('my.orders.receipt', $this->order->receipt_uuid))
            ->assertOk()
            ->assertSee('PAID RECEIPT')
            ->assertSee($this->order->receiptNumber())
            ->assertSee(brand()->emailAccentColor(), false);
    }

    public function test_author_can_reply_repeatedly_without_adding_another_rating(): void
    {
        $data = ['product_id' => $this->product->id, 'rating' => 3, 'comment' => 'My first review'];
        $this->actingAs($this->customer)->post(route('reviews.store'), $data)->assertSessionHas('success');
        $this->get(route('product.show', $this->product))->assertOk()
            ->assertSee('adm-toast is-ok')->assertSee('Your rating &amp; comment have been posted.', false)
            ->assertDontSee('toast-header');
        $review = Review::sole();

        foreach (['More details', 'Another update'] as $comment) {
            $this->post(route('reviews.reply', $review), compact('comment'))->assertSessionHas('success');
        }

        $this->post(route('reviews.store'), $data)->assertSessionHas('danger');
        $this->assertSame(2, $review->replies()->whereNull('rating')->count());
        $this->assertSame(1, $this->product->fresh()->total_reviews);
        $this->assertEquals(3, $this->product->fresh()->average_rating);
    }

    public function test_logged_in_users_can_rate_comment_reply_and_admin_manages_product_wise(): void
    {
        $secondUser = User::factory()->create(['name' => 'Kasun Jay', 'email' => 'kasun@celoura.test']);
        $secondUser->assignRole('user');

        // Any logged-in user (even without prior purchase) can add star rating & comment
        $this->actingAs($secondUser)
            ->post(route('reviews.store'), [
                'product_id' => $this->product->id,
                'rating' => 5,
                'comment' => 'Gorgeous packaging! Does this come with a gift card?',
            ])
            ->assertRedirect(route('product.show', $this->product->id) . '#reviews');

        $review = Review::whereNull('parent_id')->firstOrFail();
        $this->assertSame(5, $review->rating);

        // Another logged-in user can reply
        $this->actingAs($this->customer)
            ->post(route('reviews.reply', $review), [
                'comment' => 'Yes, mine came with a lovely gold foil card!',
            ])
            ->assertRedirect(route('product.show', $this->product->id) . '#reviews');

        // Admin can view product-wise reviews, post official reply, and delete
        $this->actingAs($this->admin)
            ->get(route('admin.reviews.index', ['product_id' => $this->product->id]))
            ->assertOk()
            ->assertSee('Gorgeous packaging!')
            ->assertSee('Yes, mine came with a lovely gold foil card!');

        $this->actingAs($this->admin)
            ->post(route('admin.reviews.reply', $review), [
                'comment' => 'Yes! Every Celoura hamper includes a complimentary greeting card.',
            ])
            ->assertRedirect();

        $this->assertSame(2, $review->replies()->count());
        // Replies must not affect product star average or total review count
        $this->assertSame(1, $this->product->fresh()->total_reviews);
        $this->assertEquals(5.0, (float) $this->product->fresh()->average_rating);

        // Product page displays comment and both replies
        $this->get(route('product.show', $this->product->id))
            ->assertOk()
            ->assertSee('Gorgeous packaging!')
            ->assertSee('Official Reply')
            ->assertSee('complimentary greeting card');

        // Admin deletes top-level review -> cascades replies
        $this->actingAs($this->admin)
            ->delete(route('admin.reviews.destroy', $review))
            ->assertRedirect();

        $this->assertSame(0, Review::count());
    }

    public function test_cod_order_can_ship_unpaid_but_requires_payment_status_when_marking_delivered(): void
    {
        Mail::fake();

        $codOrder = Order::forceCreate([
            'user_id' => $this->customer->id,
            'customer_info_id' => $this->order->customer_info_id,
            'order_status' => 'pending',
            'payment_status' => 'pending',
            'payment_option' => 'cash_on_delivery',
            'sub_total_amount' => 7200,
            'delivery_fee' => 0,
            'total_amount' => 7200,
            'currency' => 'LKR',
            'exchange_rate' => 1,
        ]);

        // COD order CAN be marked shipped while unpaid
        $this->actingAs($this->admin)
            ->post(route('orders.status', $codOrder->order_uuid), [
                'order_status' => 'shipped',
            ])
            ->assertRedirect();
        $this->assertSame('shipped', $codOrder->fresh()->order_status);
        $this->assertSame('pending', $codOrder->fresh()->payment_status);

        // COD order CANNOT be marked delivered without explicitly providing payment_status
        $this->actingAs($this->admin)
            ->from(route('orders.show', $codOrder->order_uuid))
            ->post(route('orders.status', $codOrder->order_uuid), [
                'order_status' => 'delivered',
            ])
            ->assertSessionHasErrors('payment_status');
        $this->assertSame('shipped', $codOrder->fresh()->order_status);

        // Providing payment_status = paid with delivered updates both in one action
        $this->actingAs($this->admin)
            ->post(route('orders.status', $codOrder->order_uuid), [
                'order_status' => 'delivered',
                'payment_status' => 'paid',
            ])
            ->assertRedirect();

        $codOrder->refresh();
        $this->assertSame('delivered', $codOrder->order_status);
        $this->assertSame('paid', $codOrder->payment_status);
        $this->assertNotNull($codOrder->payment_completed_at);
    }
}
