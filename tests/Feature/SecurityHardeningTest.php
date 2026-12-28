<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use App\Services\PayHereService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'view_order_management', 'guard_name' => 'web']);
        Setting::create(['site_name' => 'CelouraOnline', 'customer_reviews' => true]);
    }

    public function test_security_headers_are_applied_to_web_responses(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_payment_slip_endpoint_enforces_ownership_and_staff_permission(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('direct_payments/secret-slip.pdf', '%PDF-1.4 test slip');

        $owner = User::factory()->create();
        $owner->assignRole('user');

        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole('user');

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $admin->givePermissionTo('view_order_management');

        $order = Order::forceCreate([
            'user_id' => $owner->id,
            'customer_info_id' => 0,
            'sub_total_amount' => 5000,
            'delivery_fee' => 0,
            'delivery_option_id' => 0,
            'delivery_option_name' => '',
            'total_amount' => 5000,
            'currency' => 'LKR',
            'exchange_rate' => 1,
            'payment_status' => 'pending',
            'order_status' => 'pending',
            'payment_option' => 'direct_payment',
            'direct_payment_slip' => 'direct_payments/secret-slip.pdf',
        ]);

        // Guest redirected to login
        $this->get(route('orders.slip', $order->order_uuid))->assertRedirect(route('login'));

        // Another customer gets 403 Forbidden
        $this->actingAs($otherCustomer)
            ->get(route('orders.slip', $order->order_uuid))
            ->assertForbidden();

        // Owner can download their own slip
        $this->actingAs($owner)
            ->get(route('orders.slip', $order->order_uuid))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Authorized staff can view the slip
        $this->actingAs($admin)
            ->get(route('orders.slip', $order->order_uuid))
            ->assertOk();
    }

    public function test_payhere_verification_rejects_mismatched_merchant_id_and_invalid_signature(): void
    {
        config([
            'services.payhere.merchant_id' => 'MERCHANT_REAL',
            'services.payhere.merchant_secret' => 'SUPER_SECRET_123',
        ]);

        $service = new PayHereService();
        $secretHash = strtoupper(md5('SUPER_SECRET_123'));

        $validSig = strtoupper(md5('MERCHANT_REAL' . 'ORD-1' . '1000.00' . 'LKR' . '2' . $secretHash));
        $this->assertTrue($service->verifyPayment('MERCHANT_REAL', 'ORD-1', '1000.00', 'LKR', '2', $validSig));

        // Forged merchant_id must fail even if signature matches the forged merchant_id
        $forgedSig = strtoupper(md5('MERCHANT_EVIL' . 'ORD-1' . '1000.00' . 'LKR' . '2' . $secretHash));
        $this->assertFalse($service->verifyPayment('MERCHANT_EVIL', 'ORD-1', '1000.00', 'LKR', '2', $forgedSig));

        // Invalid signature must fail
        $this->assertFalse($service->verifyPayment('MERCHANT_REAL', 'ORD-1', '1000.00', 'LKR', '2', 'BADSIG'));
    }

    public function test_json_ld_escapes_closing_script_tags(): void
    {
        $creator = User::factory()->create();

        $category = Category::forceCreate([
            'name' => 'Gifts',
            'slug' => 'gifts',
            'is_active' => true,
        ]);

        $product = Product::forceCreate([
            'name' => 'Gift </script><script>alert(1)</script>',
            'description' => 'Safe description',
            'category_id' => $category->id,
            'created_by' => $creator->id,
            'price' => 1500,
            'is_active' => true,
            'is_stock_available' => true,
            'available_qty' => 5,
            'is_sell_as_a_single_item' => true,
        ]);

        $response = $this->get(route('product.show', $product->id));
        $response->assertOk();
        $response->assertDontSee('</script><script>alert(1)</script>', false);
    }

    public function test_review_reply_endpoint_is_rate_limited(): void
    {
        $category = Category::forceCreate([
            'name' => 'Gifts',
            'slug' => 'gifts-rl',
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $user->assignRole('user');

        $product = Product::forceCreate([
            'name' => 'Rose Box',
            'description' => 'Box',
            'category_id' => $category->id,
            'created_by' => $user->id,
            'price' => 2500,
            'is_active' => true,
            'is_stock_available' => true,
            'available_qty' => 5,
            'is_sell_as_a_single_item' => true,
        ]);

        $review = Review::forceCreate([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => 'Great gift!',
            'is_approved' => true,
        ]);

        // 15 replies/min allowed; the 16th must return 429 Too Many Requests.
        for ($i = 1; $i <= 15; $i++) {
            $this->actingAs($user)
                ->post(route('reviews.reply', $review), ['comment' => "Reply {$i}"])
                ->assertRedirect();
        }

        $this->actingAs($user)
            ->post(route('reviews.reply', $review), ['comment' => 'Reply 16'])
            ->assertStatus(429);
    }
}
