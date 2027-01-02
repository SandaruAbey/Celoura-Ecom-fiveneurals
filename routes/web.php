<?php

use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdminReviewController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CourierController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ConfigController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExternalSaleController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\McpSettingsController;
use App\Http\Controllers\SalesPlatformController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\StorefrontPromoController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ProductListController;
use App\Http\Controllers\SearchTrackingController;
use App\Http\Controllers\VariationController;


use Illuminate\Support\Facades\Route;


Route::get('/', [WelcomeController::class, 'index']);
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/about', [WelcomeController::class, 'about'])->name('about');
Route::get('/contact', [WelcomeController::class, 'contact'])->name('contact');
// Logging out changes data, so it is POST. The GET route only catches old links and bookmarks.
Route::get('/logout', fn () => redirect('/'));
Route::get('/product/{id}', [WelcomeController::class, 'singleProduct'])->name('product.show');
Route::post('/currency', function (\Illuminate\Http\Request $request) {
    // The customer's own choice, kept for a year. An unknown or switched-off code clears it.
    $currency = \App\Models\Currency::findOffered((string) $request->input('code'));
    $cookie = $currency
        ? cookie()->forever(\App\Http\Middleware\ResolveCurrency::COOKIE, $currency->code)
        : cookie()->forget(\App\Http\Middleware\ResolveCurrency::COOKIE);

    return back()->withCookie($cookie);
})->middleware('throttle:30,1')->name('currency.switch');
Route::get('/category/{slug}', [WelcomeController::class, 'categoryFilter'])->name('category.filter');
Route::get('/search', [WelcomeController::class, 'search'])->name('search')->middleware('throttle:60,1');
Route::get('/search/suggestions', [WelcomeController::class, 'suggestions'])->name('search.suggestions')->middleware('throttle:60,1');
Route::get('/on-pending', [WelcomeController::class, 'onPending'])->middleware('guest');
Route::get('/cart', [WelcomeController::class, 'cart'])->name('cart')->middleware('check.shopper');
// Adding changes data, so it is POST. The GET route only catches old links and bookmarks.
Route::get('/cart/add/{id}', fn ($id) => redirect()->route('product.show', $id));
Route::post('/cart/add/{id}', [WelcomeController::class, 'addToCart'])->name('cart.add')->middleware(['check.shopper', 'throttle:60,1']);
Route::post('/cart/add-single-page/{id}', [WelcomeController::class, 'addToCartSinglePage'])->name('cart.add-single-page')->middleware(['check.shopper', 'throttle:60,1']);
Route::get('/categories/list', [WelcomeController::class, 'categoriesList'])->name('categories.frontend');
Route::post('/subscribe', [WelcomeController::class, 'subscribe'])->name('subscribe')->middleware('throttle:10,1');
Route::get('/send-verify-email/{email}', [WelcomeController::class, 'verifyEmail'])->name('send-verify-email');

// Route::post('/payment/notify', [WelcomeController::class, 'paymentNotify'])->name('payment.notify');
Route::get('/payment/return', [WelcomeController::class, 'paymentReturn'])->name('payment.return');
Route::get('/payment/cancel', [WelcomeController::class, 'paymentCancel'])->name('payment.cancel');


Route::prefix('stripe')->group(function () {
    Route::post('/checkout', [WelcomeController::class, 'stripeCheckout'])->name('stripe.checkout')->middleware(['auth', 'check.user', 'throttle:15,1']);
    Route::get('/checkout/success', [WelcomeController::class, 'stripeCheckoutSuccess'])->name('stripe.checkout.success')->middleware(['auth', 'check.user']);
});



Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)->name('verification.verify');
// New customers are not logged in until they have verified, so asking for another link cannot need a login.
Route::post('/send-verify-email', [EmailVerificationNotificationController::class, 'resend'])->name('verification.resend')->middleware('throttle:6,1');




Route::get('/cart/remove/{id}', fn () => redirect()->route('cart'));
Route::post('/cart/remove/{id}', [WelcomeController::class, 'removeFromCart'])->name('cart.remove')->middleware('check.shopper');
Route::post('/cart/clear', [WelcomeController::class, 'clearCart'])->name('cart.clear')->middleware('check.shopper');
Route::post('/cart/update/{id}', [WelcomeController::class, 'updateCart'])->name('cart.update')->middleware(['check.shopper', 'throttle:120,1']);
Route::get('/cart/checkout', [WelcomeController::class, 'checkoutCart'])->name('cart.checkout')->middleware(['auth', 'check.user']);
Route::post('/cart/checkout', [WelcomeController::class, 'checkoutProcess'])->name('cart.checkout.process')->middleware(['auth', 'check.user', 'throttle:15,1']);
Route::get('/order/success/{id}', [WelcomeController::class, 'orderSuccess'])->whereUuid('id')->name('order.success')->middleware(['auth', 'check.user']);
Route::get('/my-orders', [WelcomeController::class, 'myOrders'])->name('my.orders')->middleware(['auth', 'check.user']);
Route::get('/my-orders/{id}/receipt', [OrderController::class, 'receipt'])->whereUuid('id')->name('my.orders.receipt')->middleware('auth');
Route::get('/orders/{id}/slip', [OrderController::class, 'paymentSlip'])->whereUuid('id')->name('orders.slip')->middleware('auth');
Route::get('/my-profile', [WelcomeController::class, 'myProfile'])->name('my.profile')->middleware(['auth', 'check.user']);
Route::post('/my-profile/update', [WelcomeController::class, 'updateProfile'])->name('my.profile.update')->middleware(['auth', 'check.user']);
Route::post('/my-profile/address', [WelcomeController::class, 'updateAddress'])->name('my.profile.address')->middleware(['auth', 'check.user']);
Route::post('/my-profile/avatar', [WelcomeController::class, 'updateAvatar'])->name('my.profile.avatar')->middleware(['auth', 'check.user', 'throttle:10,1']);
Route::post('/my-profile/change-password', [WelcomeController::class, 'changePassword'])->name('my.profile.password.update')->middleware(['auth', 'check.user', 'throttle:10,1']);

Route::prefix('reviews')->middleware('auth')->group(function () {
    Route::post('/', [ReviewController::class, 'store'])->name('reviews.store')->middleware('throttle:10,1');
    Route::post('/{review}/reply', [ReviewController::class, 'reply'])->name('reviews.reply')->middleware('throttle:15,1');
    Route::put('/{review}', [ReviewController::class, 'update'])->name('reviews.update')->middleware('throttle:20,1');
    Route::delete('/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy')->middleware('throttle:20,1');
});


Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified', 'check.not.user'])->name('dashboard');
Route::get('/dashboard/search', [DashboardController::class, 'search'])->middleware(['auth', 'verified', 'check.not.user'])->name('dashboard.search');

Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/force-password-change', [\App\Http\Controllers\Auth\ForcePasswordChangeController::class, 'show'])->name('password.force.show');
    Route::post('/force-password-change', [\App\Http\Controllers\Auth\ForcePasswordChangeController::class, 'update'])->middleware('throttle:10,1')->name('password.force.update');

    Route::middleware('permission:superadmin_management')->group(function () {
        Route::prefix('superadmin')->group(function () {
            Route::get('/', [SuperAdminController::class, 'index'])->middleware('permission:view_superadmin_management')->name('superadmin.index');
            Route::post('/plan', [SuperAdminController::class, 'updatePlan'])->middleware('permission:update_superadmin_management')->name('superadmin.plan.update');
            Route::post('/features', [SuperAdminController::class, 'updateFeatures'])->middleware('permission:update_superadmin_management')->name('superadmin.features.update');
            Route::post('/payment-status', [SuperAdminController::class, 'updatePaymentStatus'])->middleware('permission:update_superadmin_management')->name('superadmin.payment-status.update');
            Route::post('/payments', [SuperAdminController::class, 'storePayment'])->middleware('permission:update_superadmin_management')->name('superadmin.payments.store');
            Route::delete('/payments/{payment}', [SuperAdminController::class, 'deletePayment'])->middleware('permission:update_superadmin_management')->name('superadmin.payments.delete');
            Route::get('/payments/export', [SuperAdminController::class, 'exportPayments'])->middleware('permission:view_superadmin_management')->name('superadmin.payments.export');
        });
    });

    Route::middleware(['feature:mcp', 'permission:mcp_management'])->group(function () {
        Route::prefix('mcp-settings')->group(function () {
            Route::get('/', [McpSettingsController::class, 'index'])->middleware('permission:view_mcp_management')->name('mcp.index');
            Route::post('/scopes', [McpSettingsController::class, 'updateClientScopes'])->middleware('permission:update_mcp_management')->name('mcp.scopes.update');
            Route::post('/tokens', [McpSettingsController::class, 'storeToken'])->middleware('permission:update_mcp_management')->name('mcp.tokens.store');
            Route::post('/tokens/{token}/revoke', [McpSettingsController::class, 'revokeToken'])->middleware('permission:update_mcp_management')->name('mcp.tokens.revoke');
            Route::get('/audit/export', [McpSettingsController::class, 'exportAuditLogs'])->middleware(['feature:csv_exports', 'permission:view_mcp_management'])->name('mcp.audit.export');
        });
    });

    Route::middleware(['feature:finance', 'permission:finance_management'])->group(function () {
        Route::prefix('finance')->group(function () {
            Route::get('/', [FinanceController::class, 'index'])->middleware('permission:view_finance_management')->name('finance.index');
            Route::middleware('permission:view_finance_management')->group(function () {
                Route::get('/invoices', [FinanceController::class, 'invoices'])->name('finance.invoices');
                Route::get('/invoices/{reference}/{document}', [FinanceController::class, 'document'])
                    ->whereUuid('reference')->whereIn('document', ['invoice', 'receipt'])->name('finance.document');
            });
            Route::get('/export', [FinanceController::class, 'export'])->middleware(['feature:csv_exports', 'permission:export_finance_management'])->name('finance.export');
        });
    });

    Route::middleware(['feature:roles', 'permission:role_management'])->group(function () {
        Route::prefix('roles')->group(function () {
            Route::get('/', [RoleController::class, 'index'])->name('roles.index');
            Route::post('/store', [RoleController::class, 'store'])->name('roles.store');
            Route::post('/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('role.updatePermissions');
        });
    });

    Route::middleware(['feature:users', 'permission:user_management'])->group(function () {
        Route::prefix('users')->group(function () {
            Route::get('/', [UserController::class, 'index'])->middleware('permission:view_user_management')->name('users.index');
            Route::get('/export', [UserController::class, 'export'])->middleware(['feature:csv_exports', 'permission:view_user_management'])->name('users.export');
            Route::get('/invite', [UserController::class, 'create'])->middleware('permission:create_user_management')->name('users.create');
            Route::post('/', [UserController::class, 'store'])->middleware('permission:create_user_management')->name('users.store');
            Route::get('/{id}/edit', [UserController::class, 'edit'])->middleware('permission:update_user_management')->name('users.edit');
            Route::put('/{id}', [UserController::class, 'update'])->middleware('permission:update_user_management')->name('users.update');
            Route::post('/{id}/suspend', [UserController::class, 'suspend'])->middleware('permission:update_user_management')->name('users.suspend');
            Route::post('/{id}/invite', [UserController::class, 'resendInvitation'])->middleware('permission:create_user_management')->name('users.invite');
            Route::post('/{id}/reset-password', [UserController::class, 'resetPassword'])->middleware('permission:reset_password_user_management')->name('users.reset-password');
            Route::delete('/{id}', [UserController::class, 'destroy'])->middleware('permission:delete_user_management')->name('users.destroy');
            Route::post('/{id}/restore', [UserController::class, 'restore'])->middleware('permission:restore_user_management')->name('users.restore');
        });
    });


    Route::middleware(['feature:notifications', 'permission:notification_management'])->group(function () {
        Route::prefix('notifications')->group(function () {
            Route::get('/menu', [NotificationController::class, 'menu'])->name('notifications.menu');
            Route::get('/', [NotificationController::class, 'index'])->name('notifications.index');
            Route::get('/export', [NotificationController::class, 'export'])->middleware('feature:csv_exports')->name('notifications.export');
            Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
            Route::post('/read/{id}', [NotificationController::class, 'markAsRead'])->name('notifications.markAsRead');
            Route::post('/send', [NotificationController::class, 'sendNotification'])
                ->middleware('permission:manual_notification_management')
                ->name('notifications.send');
            Route::post('/logs/{log}/resend', [NotificationController::class, 'resend'])
                ->middleware('permission:resend_notification_management')
                ->name('notifications.logs.resend');
            Route::post('/logs/resend-failed', [NotificationController::class, 'resendFailed'])
                ->middleware('permission:resend_notification_management')
                ->name('notifications.logs.resendFailed');
            Route::post('/logs/process-queued', [NotificationController::class, 'processQueued'])
                ->middleware('permission:resend_notification_management')
                ->name('notifications.logs.processQueued');
        });
    });

    Route::middleware('permission:setting_management')->group(function () {
        Route::prefix('settings')->group(function () {
            Route::get('/', [SettingController::class, 'index'])->name('settings.index');
            Route::post('/store', [SettingController::class, 'store'])->name('settings.store');

            Route::post('/theme-settings', [SettingController::class, 'themeSettings'])->name('settings.themesettings');
            Route::post('/modules-settings', [SettingController::class, 'moduleSettings'])->name('settings.modulesettings');
            Route::post('/auth-settings', [SettingController::class, 'authSettings'])->name('settings.authsettings');
            Route::post('/google-auth-settings', [SettingController::class, 'googleAuthSettings'])->name('settings.googleauthsettings');

        });
    });


    Route::middleware(['feature:activity_logs', 'permission:activity_management'])->group(function () {
        Route::prefix('activity-log')->group(function () {
            Route::get('/', [ActivityLogController::class, 'index'])->name('activity-log.index');
            Route::get('/export', [ActivityLogController::class, 'export'])->middleware('feature:csv_exports')->name('activity.logs.export');
            Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity.logs');
        });
    });

    Route::middleware(['feature:categories', 'permission:category_management'])->group(function () {
        Route::prefix('categories')->group(function () {
            Route::get('/', [CategoryController::class, 'index'])->middleware('permission:view_category_management')->name('categories');
            Route::get('/export', [CategoryController::class, 'export'])->middleware(['feature:csv_exports', 'permission:view_category_management'])->name('categories.export');
            Route::get('/create', [CategoryController::class, 'create'])->middleware('permission:create_category_management')->name('categories.create');
            Route::post('/store', [CategoryController::class, 'store'])->middleware('permission:create_category_management')->name('categories.store');
            Route::get('/edit/{id}', [CategoryController::class, 'edit'])->middleware('permission:update_category_management')->name('categories.edit');
            Route::post('/update/{id}', [CategoryController::class, 'update'])->middleware('permission:update_category_management')->name('categories.update');
            Route::post('/status-update/{id}', [CategoryController::class, 'statusUpdate'])->middleware('permission:update_category_management')->name('categories.status-update');
            Route::delete('/delete/{id}', [CategoryController::class, 'destroy'])->middleware('permission:delete_category_management')->name('categories.destroy');
        });
    });

    Route::middleware(['feature:products', 'permission:product_management'])->group(function () {
        Route::prefix('products')->group(function () {
            Route::get('/', [ProductController::class, 'index'])->middleware('permission:view_product_management')->name('products');
            Route::get('/export', [ProductController::class, 'export'])->middleware(['feature:csv_exports', 'permission:view_product_management'])->name('products.export');
            Route::get('/create', [ProductController::class, 'create'])->middleware('permission:create_product_management')->name('products.create');
            Route::post('/store', [ProductController::class, 'store'])->middleware('permission:create_product_management')->name('products.store');
            Route::get('/edit/{id}', [ProductController::class, 'edit'])->middleware('permission:update_product_management')->name('products.edit');
            Route::post('/update/{id}', [ProductController::class, 'update'])->middleware('permission:update_product_management')->name('products.update');
            Route::post('/status-update/{id}', [ProductController::class, 'statusUpdate'])->middleware('permission:update_product_management')->name('products.status-update');
            Route::post('/stock-update/{id}', [ProductController::class, 'stockUpdate'])->middleware('permission:update_product_management')->name('products.stock-update');
            Route::delete('/delete/{id}', [ProductController::class, 'destroy'])->middleware('permission:delete_product_management')->name('products.destroy');
        });
    });

    // Collections, called Product Lists before. Permissions and tables keep the old name.
    Route::middleware(['feature:collections', 'permission:product_list_management'])->group(function () {
        Route::prefix('collections')->group(function () {
            Route::get('/', [ProductListController::class, 'index'])->middleware('permission:view_product_list_management')->name('collections');
            Route::get('/export', [ProductListController::class, 'export'])->middleware(['feature:csv_exports', 'permission:view_product_list_management'])->name('collections.export');
            Route::get('/create', [ProductListController::class, 'create'])->middleware('permission:create_product_list_management')->name('collections.create');
            Route::post('/', [ProductListController::class, 'store'])->middleware('permission:create_product_list_management')->name('collections.store');
            Route::get('/{id}/edit', [ProductListController::class, 'edit'])->middleware('permission:update_product_list_management')->name('collections.edit');
            Route::put('/{id}', [ProductListController::class, 'update'])->middleware('permission:update_product_list_management')->name('collections.update');
            Route::post('/{id}/status', [ProductListController::class, 'statusUpdate'])->middleware('permission:update_product_list_management')->name('collections.status-update');
            Route::post('/{id}/move', [ProductListController::class, 'move'])->middleware('permission:update_product_list_management')->name('collections.move');
            Route::delete('/{id}', [ProductListController::class, 'destroy'])->middleware('permission:delete_product_list_management')->name('collections.destroy');
        });

        // Old addresses, for bookmarks.
        Route::redirect('/product-lists', '/collections', 301);
        Route::get('/product-lists/edit/{id}', fn ($id) => redirect()->route('collections.edit', $id, 301));
        Route::get('/product-lists/attach/{id}', fn ($id) => redirect()->route('collections.edit', $id, 301));
    });

    Route::middleware(['feature:configurations', 'permission:configuration_management'])->group(function () {
        Route::prefix('configurations')->group(function () {
            Route::get('/', [ConfigController::class, 'index'])->middleware('permission:view_configuration_management')->name('configurations');

            // Currencies customers can shop in. Prices are entered in the base currency.
            Route::get('/currencies', [CurrencyController::class, 'index'])->middleware('permission:view_configuration_management')->name('currencies');
            Route::get('/currencies/create', [CurrencyController::class, 'create'])->middleware('permission:create_configuration_management')->name('currencies.create');
            Route::post('/currencies', [CurrencyController::class, 'store'])->middleware('permission:create_configuration_management')->name('currencies.store');
            Route::get('/currencies/{id}/edit', [CurrencyController::class, 'edit'])->middleware('permission:update_configuration_management')->name('currencies.edit');
            Route::put('/currencies/{id}', [CurrencyController::class, 'update'])->middleware('permission:update_configuration_management')->name('currencies.update');
            Route::post('/currencies/{id}/status', [CurrencyController::class, 'statusUpdate'])->middleware('permission:update_configuration_management')->name('currencies.status-update');
            Route::delete('/currencies/{id}', [CurrencyController::class, 'destroy'])->middleware('permission:delete_configuration_management')->name('currencies.destroy');
            // Each section saves on its own.
            Route::put('/contact', [ConfigController::class, 'updateContact'])->middleware('permission:update_configuration_management')->name('configurations.contact');
            Route::put('/social', [ConfigController::class, 'updateSocial'])->middleware('permission:update_configuration_management')->name('configurations.social');
            Route::put('/payments', [ConfigController::class, 'updatePayments'])->middleware('permission:update_configuration_management')->name('configurations.payments');
            Route::put('/orders', [ConfigController::class, 'updateThreshold'])->middleware('permission:update_configuration_management')->name('configurations.threshold.update');
            Route::post('/pickup-stores', [ConfigController::class, 'storePickupStore'])->middleware('permission:update_configuration_management')->name('configurations.pickup-stores.store');
            Route::put('/pickup-stores/{id}', [ConfigController::class, 'updatePickupStore'])->middleware('permission:update_configuration_management')->name('configurations.pickup-stores.update');
            Route::patch('/pickup-stores/{id}/toggle', [ConfigController::class, 'togglePickupStore'])->middleware('permission:update_configuration_management')->name('configurations.pickup-stores.toggle');
            Route::delete('/pickup-stores/{id}', [ConfigController::class, 'deletePickupStore'])->middleware('permission:update_configuration_management')->name('configurations.pickup-stores.delete');
            Route::post('/homepage', [ConfigController::class, 'heroUpdate'])->middleware('permission:update_configuration_management')->name('configurations.hero.update');
            Route::post('/homepage/slides', [ConfigController::class, 'bannerUpdate'])->middleware('permission:create_configuration_management')->name('configurations.banner.update');
            Route::delete('/homepage/slides/{id}', [ConfigController::class, 'bannerRemove'])->middleware('permission:delete_configuration_management')->name('configurations.banner.remove');
            Route::put('/whatsapp', [ConfigController::class, 'whatsappUpdate'])->middleware('permission:update_configuration_management')->name('configurations.whatsapp.update');
            Route::post('/delivery/zones', [ConfigController::class, 'storeZone'])->middleware('permission:create_configuration_management')->name('configurations.zones.store');
            Route::put('/delivery/zones/{id}', [ConfigController::class, 'updateZone'])->middleware('permission:update_configuration_management')->name('configurations.zones.update');
            Route::delete('/delivery/zones/{id}', [ConfigController::class, 'deleteZone'])->middleware('permission:delete_configuration_management')->name('configurations.zones.delete');
            Route::post('/delivery', [ConfigController::class, 'storeDeliveryFee'])->middleware('permission:create_configuration_management')->name('configurations.delivery-fee.store');
            Route::put('/delivery/{id}', [ConfigController::class, 'updateDeliveryFee'])->middleware('permission:update_configuration_management')->name('configurations.delivery-fee.update');
            Route::delete('/delivery/{id}', [ConfigController::class, 'deleteDeliveryFee'])->middleware('permission:delete_configuration_management')->name('configurations.delivery-fee.delete');

        });
    });

    Route::middleware(['feature:orders', 'permission:order_management'])->group(function () {
        Route::prefix('orders')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->middleware('permission:view_order_management')->name('orders');
            Route::get('/export', [OrderController::class, 'export'])->middleware(['feature:csv_exports', 'permission:view_order_management'])->name('orders.export');
            Route::get('/show/{id}', [OrderController::class, 'show'])->whereUuid('id')->middleware('permission:view_order_management')->name('orders.show');
            Route::get('/sticker/{id}', [OrderController::class, 'sticker'])->whereUuid('id')->middleware('permission:view_order_management')->name('orders.sticker');
            Route::get('/edit/{id}', [OrderController::class, 'edit'])->whereUuid('id')->middleware('permission:view_order_management')->name('orders.edit');
            Route::post('/status/{id}', [OrderController::class, 'updateStatus'])->whereUuid('id')->middleware('permission:update_order_management')->name('orders.status');
            Route::post('/tracking/{id}', [OrderController::class, 'updateTracking'])->whereUuid('id')->middleware('permission:update_order_management')->name('orders.tracking');
            Route::post('/payment/{id}', [OrderController::class, 'updatePayment'])->whereUuid('id')->middleware('permission:update_order_management')->name('orders.payment');
            Route::delete('/delete/{id}', [OrderController::class, 'destroy'])->whereUuid('id')->middleware('permission:delete_order_management')->name('orders.destroy');
        });
    });

    Route::middleware(['feature:external_sales', 'permission:sales_platform_management'])->group(function () {
        Route::prefix('sales-platforms')->group(function () {
            Route::get('/', [SalesPlatformController::class, 'index'])->middleware('permission:view_sales_platform_management')->name('sales-platforms.index');
            Route::post('/', [SalesPlatformController::class, 'store'])->middleware('permission:create_sales_platform_management')->name('sales-platforms.store');
            Route::put('/{salesPlatform}', [SalesPlatformController::class, 'update'])->middleware('permission:update_sales_platform_management')->name('sales-platforms.update');
            Route::post('/{salesPlatform}/status', [SalesPlatformController::class, 'statusUpdate'])->middleware('permission:update_sales_platform_management')->name('sales-platforms.status-update');
            Route::delete('/{salesPlatform}', [SalesPlatformController::class, 'destroy'])->middleware('permission:delete_sales_platform_management')->name('sales-platforms.destroy');
        });
    });

    Route::middleware(['feature:storefront_promos', 'permission:storefront_promo_management'])->group(function () {
        Route::prefix('storefront-promos')->group(function () {
            Route::get('/', [StorefrontPromoController::class, 'index'])->middleware('permission:view_storefront_promo_management')->name('storefront-promos.index');
            Route::post('/', [StorefrontPromoController::class, 'store'])->middleware('permission:create_storefront_promo_management')->name('storefront-promos.store');
            Route::put('/{storefrontPromo}', [StorefrontPromoController::class, 'update'])->middleware('permission:update_storefront_promo_management')->name('storefront-promos.update');
            Route::post('/{storefrontPromo}/status', [StorefrontPromoController::class, 'statusUpdate'])->middleware('permission:update_storefront_promo_management')->name('storefront-promos.status-update');
            Route::delete('/{storefrontPromo}', [StorefrontPromoController::class, 'destroy'])->middleware('permission:delete_storefront_promo_management')->name('storefront-promos.destroy');
        });
    });

    Route::middleware(['feature:couriers', 'permission:courier_management'])->group(function () {
        Route::prefix('couriers')->group(function () {
            Route::get('/', [CourierController::class, 'index'])->middleware('permission:view_courier_management')->name('couriers.index');
            Route::post('/', [CourierController::class, 'store'])->middleware('permission:create_courier_management')->name('couriers.store');
            Route::put('/{courier}', [CourierController::class, 'update'])->middleware('permission:update_courier_management')->name('couriers.update');
            Route::post('/{courier}/status', [CourierController::class, 'statusUpdate'])->middleware('permission:update_courier_management')->name('couriers.status-update');
            Route::delete('/{courier}', [CourierController::class, 'destroy'])->middleware('permission:delete_courier_management')->name('couriers.destroy');
        });
    });

    Route::middleware(['feature:reviews', 'permission:review_management'])->group(function () {
        Route::prefix('admin/reviews')->group(function () {
            Route::get('/', [AdminReviewController::class, 'index'])->middleware('permission:view_review_management')->name('admin.reviews.index');
            Route::post('/{review}/reply', [AdminReviewController::class, 'reply'])->middleware('permission:reply_review_management')->name('admin.reviews.reply');
            Route::delete('/{review}', [AdminReviewController::class, 'destroy'])->middleware('permission:delete_review_management')->name('admin.reviews.destroy');
        });
    });

    Route::middleware(['feature:external_sales', 'permission:external_sale_management'])->group(function () {
        Route::prefix('external-sales')->group(function () {
            Route::get('/', [ExternalSaleController::class, 'index'])->middleware('permission:view_external_sale_management')->name('external-sales.index');
            Route::get('/export', [ExternalSaleController::class, 'export'])->middleware(['feature:csv_exports', 'permission:export_external_sale_management'])->name('external-sales.export');
            Route::get('/report', [ExternalSaleController::class, 'report'])->middleware('permission:report_external_sale_management')->name('external-sales.report');
            Route::get('/report/export', [ExternalSaleController::class, 'exportReport'])->middleware(['feature:csv_exports', 'permission:export_external_sale_management'])->name('external-sales.report.export');
            Route::get('/create', [ExternalSaleController::class, 'create'])->middleware('permission:create_external_sale_management')->name('external-sales.create');
            Route::post('/', [ExternalSaleController::class, 'store'])->middleware('permission:create_external_sale_management')->name('external-sales.store');
            Route::get('/{externalSale}/edit', [ExternalSaleController::class, 'edit'])->middleware('permission:update_external_sale_management')->name('external-sales.edit');
            Route::put('/{externalSale}', [ExternalSaleController::class, 'update'])->middleware('permission:update_external_sale_management')->name('external-sales.update');
            Route::delete('/{externalSale}', [ExternalSaleController::class, 'destroy'])->middleware('permission:delete_external_sale_management')->name('external-sales.destroy');
        });
    });

    Route::middleware(['feature:customers', 'permission:customer_management'])->group(function () {
        Route::prefix('customers')->group(function () {
            Route::get('/', [CustomerController::class, 'index'])->middleware('permission:view_customer_management')->name('customers');
            Route::get('/export', [CustomerController::class, 'export'])->middleware(['feature:csv_exports', 'permission:view_customer_management'])->name('customers.export');
            Route::get('/show/{id}', [CustomerController::class, 'show'])->middleware('permission:view_customer_management')->name('customers.show');
            Route::post('/block/{id}', [CustomerController::class, 'block_unblock'])->middleware('permission:block_customer_management')->name('customers.block.unblock');
            Route::post('/approve/{id}', [CustomerController::class, 'approve'])->middleware('permission:block_customer_management')->name('customers.approve');
        });
    });

    Route::middleware(['feature:search_terms', 'permission:search_tracking_management'])->group(function () {
        Route::prefix('search-trackings')->group(function () {
            Route::get('/', [SearchTrackingController::class, 'index'])->name('search-terms');
            Route::get('/export', [SearchTrackingController::class, 'export'])->middleware('feature:csv_exports')->name('search-terms.export');
        });
    });

    Route::middleware(['feature:variations', 'permission:variation_management'])->group(function () {
        Route::prefix('variations')->group(function () {
            Route::get('/', [VariationController::class, 'index'])->middleware('permission:view_variation_management')->name('variations');
            Route::get('/export', [VariationController::class, 'export'])->middleware(['feature:csv_exports', 'permission:view_variation_management'])->name('variations.export');
            Route::get('/create', [VariationController::class, 'create'])->middleware('permission:create_variation_management')->name('variations.create');
            Route::post('/store', [VariationController::class, 'store'])->middleware('permission:create_variation_management')->name('variations.store');
            Route::get('/edit/{id}', [VariationController::class, 'edit'])->middleware('permission:update_variation_management')->name('variations.edit');
            Route::post('/update/{id}', [VariationController::class, 'update'])->middleware('permission:update_variation_management')->name('variations.update');
            Route::post('/status-update/{id}', [VariationController::class, 'statusUpdate'])->middleware('permission:update_variation_management')->name('variations.status-update');
            Route::delete('/delete/{id}', [VariationController::class, 'destroy'])->middleware('permission:delete_variation_management')->name('variations.destroy');
        });
    });

});

require __DIR__ . '/auth.php';

// Runs inside the web middleware so the 404 page knows who is logged in and what is in their cart.
// Missing files are left out: they would start a session for every broken image.
Route::fallback(fn () => response()->view('errors.404', [], 404))
    ->where('fallbackPlaceholder', '(?!.*\.(?:png|jpe?g|gif|webp|svg|ico|css|js|map|woff2?|ttf)$).*');
