<?php
// Local sample data only: deals, orders and reviews so the new home page sections have something to show.
$root = getcwd();
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\{Order, OrderItem, Product, Review, User, CustomerInfo};
use Illuminate\Support\Facades\Auth;

if (Review::count() > 0) {
    echo "sample data already present\n";
    exit(0);
}

$buyer = User::where('email', 'buyer@example.com')->firstOrFail();
Auth::setUser($buyer);

$discounted = Product::whereNotNull('discount_price')->orderBy('id')->take(5)->get();
foreach ($discounted as $i => $product) {
    $product->update(['deal_ends_at' => now()->addDays($i + 1)->addHours(5 * $i + 3)]);
}

$customer = CustomerInfo::firstOrCreate(['user_id' => $buyer->id], ['first_name' => 'Test', 'last_name' => 'Buyer', 'phone' => '0771234567', 'address' => '1 Main St', 'city' => 'Colombo', 'state' => 'WP', 'zip' => '10000', 'country' => 'Sri Lanka']);
$order = Order::create(['user_id' => $buyer->id, 'customer_info_id' => $customer->id, 'sub_total_amount' => 100, 'delivery_fee' => 0, 'delivery_option_id' => 0, 'delivery_option_name' => '', 'total_amount' => 100, 'payment_status' => 'paid', 'order_status' => 'pending', 'payment_option' => 'cash_on_delivery']);
$canceled = Order::create(['user_id' => $buyer->id, 'customer_info_id' => $customer->id, 'sub_total_amount' => 100, 'delivery_fee' => 0, 'delivery_option_id' => 0, 'delivery_option_name' => '', 'total_amount' => 100, 'payment_status' => 'pending', 'order_status' => 'canceled', 'payment_option' => 'cash_on_delivery']);

foreach ([3 => 30, 5 => 22, 7 => 15, 9 => 9] as $productId => $quantity) {
    OrderItem::create(['order_id' => $order->id, 'product_id' => $productId, 'quantity' => $quantity, 'price' => 10, 'total' => 10 * $quantity]);
}
// Must not count towards sold figures.
OrderItem::create(['order_id' => $canceled->id, 'product_id' => 11, 'quantity' => 500, 'price' => 10, 'total' => 5000]);

foreach ([1 => 5, 2 => 4, 4 => 3, 6 => 5] as $productId => $rating) {
    Review::create(['user_id' => $buyer->id, 'product_id' => $productId, 'rating' => $rating, 'comment' => 'Sample review', 'is_approved' => true]);
}
echo 'deals ' . Product::activeDeal()->count() . ', order items ' . OrderItem::count() . ', reviews ' . Review::count() . "\n";
