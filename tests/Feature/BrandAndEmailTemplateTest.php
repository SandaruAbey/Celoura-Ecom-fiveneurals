<?php

namespace Tests\Feature;

use App\Mail\AccountApproved;
use App\Mail\CartReminderEmail;
use App\Mail\CustomNotificationMail;
use App\Mail\CustomerOrderConfirmation;
use App\Mail\OrderCancelled;
use App\Mail\OrderDelivered;
use App\Mail\OrderShipped;
use App\Mail\StaffInvitation;
use App\Mail\UserOnPending;
use App\Mail\VendorOrderNotification;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Configuration;
use App\Models\CustomerInfo;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class BrandAndEmailTemplateTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::findOrCreate('admin');
        foreach (['dashboard', 'view_dashboard', 'setting_management', 'notification_management'] as $perm) {
            $role->givePermissionTo(Permission::findOrCreate($perm));
        }

        $this->admin = User::factory()->create(['name' => 'Brand Admin']);
        $this->admin->assignRole($role);
    }

    public function test_admin_can_configure_brand_colors_for_dashboard_website_and_emails(): void
    {
        $this->actingAs($this->admin)
            ->post(route('settings.themesettings'), [
                'navColor' => '#111827',
                'navTextColor' => '#E5E7EB',
                'navBrandTextColor' => '#FFFFFF',
                'accentColor' => '#EA580C',
                'sitePrimaryColor' => '#1E3A8A',
                'siteAccentColor' => '#D97706',
                'emailHeaderBg' => '#0F172A',
                'emailHeaderText' => '#F8FAFC',
                'emailAccentColor' => '#EA580C',
            ])
            ->assertRedirect();

        $setting = Setting::latest()->first();
        $this->assertSame('#111827', $setting->nav_bg_color);
        $this->assertSame('#E5E7EB', $setting->nav_text_color);
        $this->assertSame('#FFFFFF', $setting->nav_brand_text_color);
        $this->assertSame('#EA580C', $setting->accent_color);
        $this->assertSame('#1E3A8A', $setting->site_primary_color);
        $this->assertSame('#D97706', $setting->site_accent_color);
        $this->assertSame('#0F172A', $setting->email_header_bg);
        $this->assertSame('#F8FAFC', $setting->email_header_text);
        $this->assertSame('#EA580C', $setting->email_accent_color);

        // Dark sidebar uses the configured logo (logo-white.webp if updated, or newer main logo.webp) and configured colors
        $expectedSidebarLogo = basename(parse_url(brand()->sidebarLogoUrl(), PHP_URL_PATH));
        $expectedStorefrontLogo = basename(parse_url(brand()->storefrontLogoUrl(), PHP_URL_PATH));

        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee($expectedSidebarLogo)
            ->assertSee('#111827')
            ->assertSee('#E5E7EB')
            ->assertSee('#EA580C');

        // Storefront picks configured website colors & configured logo
        $this->get('/')
            ->assertOk()
            ->assertSee($expectedStorefrontLogo)
            ->assertSee('--sf-dark: #1E3A8A')
            ->assertSee('--sf-primary: #D97706');

        // Reset to defaults restores light sidebar + logo.webp
        $this->actingAs($this->admin)
            ->post(route('settings.themesettings'), ['reset_defaults' => 1])
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('logo.webp')
            ->assertSee('#FAFAFA');
    }

    public function test_all_email_templates_render_with_geist_ui_and_configured_brand_colors_and_logo(): void
    {
        $setting = Setting::latest()->first();
        $setting->update([
            'site_name' => 'FiveNeurals Spice House',
            'email_header_bg' => '#18181B',
            'email_header_text' => '#FAFAFA',
            'email_accent_color' => '#E11D48',
        ]);
        brand()->refresh();

        $config = Configuration::first() ?? Configuration::create([
            'support_email' => 'support@fiveneurals.test',
            'support_phone' => '+94 77 123 4567',
        ]);

        $customerUser = User::factory()->create(['name' => 'Sandaru Abeykoon', 'email' => 'sandaru@example.com']);
        $customerInfo = CustomerInfo::forceCreate([
            'user_id' => $customerUser->id,
            'first_name' => 'Sandaru',
            'last_name' => 'Abeykoon',
            'address' => '123 Spice Lane',
            'city' => 'Colombo',
            'state' => 'Western',
            'zip' => '00100',
            'country' => 'Sri Lanka',
            'phone' => '+94771234567',
        ]);

        $category = Category::forceCreate([
            'name' => 'Spices',
            'slug' => 'spices',
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        $product = Product::forceCreate([
            'name' => 'Ceylon Cinnamon Quills',
            'description' => 'Fresh Ceylon cinnamon quills.',
            'category_id' => $category->id,
            'created_by' => $this->admin->id,
            'price' => 1500,
            'is_stock_available' => true,
            'available_qty' => 20,
            'is_active' => true,
            'is_sell_as_a_single_item' => true,
        ]);

        $order = Order::forceCreate([
            'user_id' => $customerUser->id,
            'customer_info_id' => $customerInfo->id,
            'sub_total_amount' => 3000,
            'delivery_fee' => 350,
            'total_amount' => 3350,
            'payment_option' => 'cash_on_delivery',
            'payment_status' => 'pending',
            'order_status' => 'pending',
            'delivery_option_name' => 'Express Courier',
        ]);

        OrderItem::forceCreate([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 1500,
            'total' => 3000,
        ]);

        $order->load('orderItems.product', 'customerInfo.user');

        $cartLine = Cart::forceCreate([
            'user_id' => $customerUser->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 1500,
            'total' => 1500,
            'status' => 'pending',
        ])->load('product');

        $renderedTemplates = [
            'customer_order_confirmation' => (new CustomerOrderConfirmation($order, $customerInfo, $order->orderItems, $config))->render(),
            'vendor_order_notification' => (new VendorOrderNotification($order, $customerInfo, $order->orderItems, $config))->render(),
            'order_shipped' => view('emails.order_shipped', ['order' => $order, 'customer' => $customerInfo, 'orderItems' => $order->orderItems, 'config' => $config])->render(),
            'order_delivered' => view('emails.order_delivered', ['order' => $order, 'customer' => $customerInfo, 'orderItems' => $order->orderItems, 'config' => $config])->render(),
            'order_cancelled' => view('emails.order_cancelled', ['order' => $order, 'customer' => $customerInfo, 'orderItems' => $order->orderItems, 'config' => $config, 'cancellation_reason' => 'Customer requested'])->render(),
            'account_approved' => (new AccountApproved($customerUser))->render(),
            'staff_invitation' => (new StaffInvitation($customerUser, 'https://example.com/reset', 'Vendor', 'Brand Admin'))->render(),
            'user_on_pending' => (new UserOnPending($customerUser))->render(),
            'cart_reminder' => (new CartReminderEmail($customerUser, collect([$cartLine])))->render(),
            'custom_notification' => (new CustomNotificationMail('Big Spice Sale', 'Save 20% today!', 'Sandaru', 'promotion', 'Shop Now', 'https://example.com'))->render(),
            'vendor_notification_email' => view('vendor.notifications.email', [
                'subject' => 'Verify Email Address',
                'greeting' => 'Hello Sandaru!',
                'introLines' => ['Please click the button below to verify your email address.'],
                'actionText' => 'Verify Email Address',
                'actionUrl' => 'https://example.com/verify',
                'outroLines' => ['If you did not create an account, no further action is required.'],
            ])->render(),
        ];

        foreach ($renderedTemplates as $name => $html) {
            $this->assertStringContainsString('Plus Jakarta Sans', $html, "{$name} should use Plus Jakarta Sans font");
            $this->assertStringContainsString('FiveNeurals Spice House', $html, "{$name} should show configured site name");
            $this->assertStringContainsString('#18181B', $html, "{$name} should use configured email header bg");
            $this->assertStringContainsString('#FAFAFA', $html, "{$name} should use configured email header text");
            $this->assertStringContainsString('#E11D48', $html, "{$name} should use configured email accent color");
            $this->assertStringContainsString('Developed by', $html, "{$name} should include Developed by attribution");
            $this->assertStringContainsString('FiveNeurals', $html, "{$name} should credit FiveNeurals");
        }
    }
}
