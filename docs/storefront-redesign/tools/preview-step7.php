<?php
// Local sample data only: customers with no orders, a few orders and many orders, in every status.
// Never run this on a real database. Run it from the project folder with: herd php docs/storefront-redesign/tools/preview-step7.php
$root = getcwd();
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\{Cart, CustomerInfo, Order, OrderItem, OrderLog, Product, Setting, User};
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

$password = 'Sup3r-Secret-Pass!';
$role = Role::firstOrCreate(['name' => 'user']);

$customer = function (string $email, string $name) use ($password, $role) {
    $user = User::firstOrCreate(['email' => $email], [
        'name' => $name,
        'password' => Hash::make($password),
        'profile_picture' => 'avt3.png',
        'email_verified_at' => now(),
    ]);
    $user->assignRole($role);

    return $user;
};

$address = fn (User $user) => CustomerInfo::updateOrCreate(['user_id' => $user->id, 'is_order_copy' => false], [
    'first_name' => 'Charlotte',
    'last_name' => 'Nguyen',
    'phone' => '+61 400 123 456',
    'address' => '12 Harbour Street, Unit 4',
    'city' => 'Surry Hills',
    'state' => 'NSW',
    'zip' => '2010',
    'country' => 'AU',
]);

$products = Product::where('is_active', true)->take(6)->get();

$order = function (User $user, CustomerInfo $info, string $status, string $payment, int $daysAgo, int $lines) use ($products) {
    $chosen = $products->shuffle()->take($lines);
    $subtotal = $chosen->sum(fn ($product) => $product->sellingPrice() * 2);

    $order = new Order([
        'user_id' => $user->id,
        'customer_info_id' => $info->copyForOrder()->id,
        'order_status' => $status,
        'payment_status' => $payment === 'cash_on_delivery' ? 'pending' : 'paid',
        'payment_option' => $payment,
        'sub_total_amount' => $subtotal,
        'delivery_fee' => 12.50,
        'delivery_option_name' => 'Standard Delivery',
        'total_amount' => $subtotal + 12.50,
    ]);
    $order->created_at = now()->subDays($daysAgo);
    $order->updated_at = $order->created_at;
    $order->save();

    foreach ($chosen as $product) {
        OrderItem::forceCreate([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'price' => $product->sellingPrice(),
            'quantity' => 2,
            'total' => $product->sellingPrice() * 2,
        ]);
    }

    if ($status !== 'pending') {
        OrderLog::create(['order_id' => $order->id, 'status' => $status, 'user_id' => $user->id, 'created_at' => now()->subDays(max(0, $daysAgo - 2))]);
    }

    return $order;
};

// A few orders, one in each status.
$buyer = User::where('email', 'buyer@example.com')->first();
if ($buyer && ! Order::where('user_id', $buyer->id)->where('payment_option', 'stripe')->exists()) {
    $info = $address($buyer);
    $order($buyer, $info, 'pending', 'cash_on_delivery', 1, 1);
    $order($buyer, $info, 'shipped', 'stripe', 9, 3);
    $order($buyer, $info, 'delivered', 'cash_on_delivery', 40, 2);
    $order($buyer, $info, 'cancelled', 'cash_on_delivery', 70, 1);

    // An abandoned card payment must not be listed.
    $abandoned = $order($buyer, $info, 'pending', 'stripe', 2, 1);
    $abandoned->update(['payment_status' => 'pending']);
}

// Many orders, for paging and long pages.
$many = $customer('many-orders@example.com', 'Oliver Smith');
if (! Order::where('user_id', $many->id)->exists()) {
    $info = $address($many);
    foreach (range(1, 27) as $index) {
        $order($many, $info, ['pending', 'shipped', 'delivered', 'delivered', 'cancelled'][$index % 5], $index % 2 ? 'stripe' : 'cash_on_delivery', $index * 6, ($index % 5) + 1);
    }
}

// A new customer with no address and no orders.
$customer('new-customer@example.com', 'Amelia Jones');

// A long name and address, to test wrapping.
$long = $customer('a-very-long-email-address-for-testing-wrapping@example-long-domain.com.au', 'Maximiliana Featherstonehaugh-Cholmondeley');
if (! CustomerInfo::where('user_id', $long->id)->exists()) {
    CustomerInfo::create([
        'user_id' => $long->id,
        'first_name' => 'Maximiliana',
        'last_name' => 'Featherstonehaugh-Cholmondeley',
        'phone' => '+61 400 123 456 ext 1234',
        'address' => 'Apartment 1204, The Very Long Building Name, 1234 Extraordinarily Long Boulevard Road',
        'city' => 'Llanfairpwllgwyngyll',
        'state' => 'TAS',
        'zip' => '7000',
        'country' => 'AU',
    ]);
}

echo "Sample orders ready. Password for all: {$password}\n";
