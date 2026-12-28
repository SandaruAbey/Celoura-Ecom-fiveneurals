<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Configuration;
use App\Models\CustomerInfo;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\RelatedProduct;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use App\Models\Variation;
use App\Models\VariationOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    private Category $spices;

    private Product $product;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        Configuration::query()->delete();
        Configuration::forceCreate(['currancy' => 'LKR']);
        Setting::query()->delete();
        Setting::forceCreate(['customer_reviews' => true]);

        $this->customer = User::factory()->create();
        $this->customer->assignRole('user');

        $this->spices = Category::forceCreate(['name' => 'Spices', 'slug' => 'spices', 'is_active' => true, 'created_by' => $this->customer->id]);
        $this->product = $this->product('Cinnamon Stick');
    }

    private function product(string $name, array $extra = []): Product
    {
        return Product::forceCreate($extra + [
            'name' => $name,
            'description' => 'A fragrant spice',
            'price' => 100,
            'is_active' => true,
            'category_id' => $this->spices->id,
            'created_by' => $this->customer->id,
            'is_stock_available' => true,
            'available_qty' => 7,
            'is_sell_as_a_single_item' => false,
        ]);
    }

    private function url(?Product $product = null): string
    {
        return '/product/' . ($product ?? $this->product)->id;
    }

    private function buy(Product $product, User $user): void
    {
        $info = CustomerInfo::forceCreate(['user_id' => $user->id, 'first_name' => 'A', 'last_name' => 'B', 'phone' => '1', 'address' => 'x', 'city' => 'x', 'state' => 'x', 'country' => 'x']);
        $order = Order::forceCreate(['user_id' => $user->id, 'customer_info_id' => $info->id, 'sub_total_amount' => 1, 'delivery_fee' => 0, 'delivery_option_id' => 0, 'delivery_option_name' => '', 'total_amount' => 1, 'payment_status' => 'paid', 'order_status' => 'pending', 'payment_option' => 'cash_on_delivery']);
        OrderItem::forceCreate(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 1, 'total' => 1]);
    }

    public function test_page_shows_the_product_and_limits_quantity_to_the_stock(): void
    {
        $this->get($this->url())
            ->assertOk()
            ->assertSee('Cinnamon Stick')
            ->assertSee('In Stock')
            ->assertSee('7 Items In Stock')
            ->assertSee('max="7"', false);
    }

    public function test_discount_shows_percent_and_original_price(): void
    {
        $product = $this->product('On Sale', ['price' => 200, 'discount_price' => 150]);

        $this->get($this->url($product))
            ->assertSee('Sale Off')
            ->assertSee('25% Off')
            ->assertSee('200.00')
            ->assertSee('150.00');
    }

    public function test_out_of_stock_product_cannot_be_added(): void
    {
        $product = $this->product('Gone', ['is_stock_available' => false, 'available_qty' => 0]);

        $response = $this->get($this->url($product))->assertSee('Out of Stock');
        $response->assertDontSee('id="sfBuyBar"', false);
        $this->assertStringContainsString('disabled>Out of Stock', $response->getContent());
    }

    public function test_single_item_product_hides_the_quantity_but_still_sends_one(): void
    {
        $product = $this->product('One Only', ['is_sell_as_a_single_item' => true]);

        $this->get($this->url($product))
            ->assertSee('can only be sold as a single item')
            ->assertSee('<input type="hidden" name="qty" value="1">', false)
            ->assertDontSee('id="quantity"', false);
    }

    public function test_gallery_lists_the_main_and_extra_images(): void
    {
        $this->product->update(['image' => 'main.jpg']);
        ProductImage::create(['product_id' => $this->product->id, 'image_path' => 'side.jpg']);

        $this->get($this->url())
            ->assertSee('storage/products/main.jpg')
            ->assertSee('storage/products/sub-images/side.jpg')
            ->assertSee('data-gallery-index="1"', false);
    }

    public function test_product_without_a_photo_uses_the_placeholder_without_zoom(): void
    {
        $this->get($this->url())
            ->assertSee('assets/img/no-product.png')
            ->assertDontSee('id="sfGalleryLens"', false)
            ->assertDontSee('id="sfGalleryThumbs"', false);
    }

    public function test_only_options_the_product_is_sold_in_show(): void
    {
        $size = Variation::create(['name' => 'Pack Size', 'is_active' => true]);
        $small = VariationOption::create(['name' => '100g', 'variation_id' => $size->id]);
        VariationOption::create(['name' => '5kg', 'variation_id' => $size->id]);
        $empty = Variation::create(['name' => 'Nothing Inside', 'is_active' => true]);
        $this->spices->variations()->attach([$size->id, $empty->id]);
        $this->product->variants()->create(['option_key' => (string) $small->id, 'price' => 12, 'stock' => 4])->options()->sync([$small->id]);
        $this->product->syncFromVariants();

        $this->get($this->url())
            ->assertSee('Pack Size')
            ->assertSee('100g')
            ->assertDontSee('5kg')
            ->assertDontSee('Nothing Inside');
    }

    public function test_customer_can_add_with_option_and_quantity(): void
    {
        $size = Variation::create(['name' => 'Pack Size', 'is_active' => true]);
        $option = VariationOption::create(['name' => '100g', 'variation_id' => $size->id]);
        $this->spices->variations()->attach($size->id);
        $variant = $this->product->variants()->create(['option_key' => (string) $option->id, 'price' => 12, 'stock' => 4]);
        $variant->options()->sync([$option->id]);
        $this->product->syncFromVariants();

        $this->actingAs($this->customer)
            ->from($this->url())
            ->post('/cart/add-single-page/' . $this->product->id, ['qty' => 3, 'variant_id' => $variant->id])
            ->assertRedirect($this->url());

        $item = Cart::where('user_id', $this->customer->id)->firstOrFail();
        $this->assertSame(3, (int) $item->quantity);
        $this->assertEquals(12, $item->price);
        $this->assertStringContainsString('100g', $item->variation);
    }

    public function test_guest_can_add_to_cart_without_logging_in(): void
    {
        $this->post('/cart/add-single-page/' . $this->product->id, ['qty' => 2])->assertRedirect();

        $line = Cart::firstOrFail();
        $this->assertNull($line->user_id);
        $this->assertNotNull($line->guest_token);
        $this->assertSame(2, (int) $line->quantity);
    }

    public function test_staff_see_a_disabled_button_instead_of_a_403(): void
    {
        $staff = User::factory()->create();

        $response = $this->actingAs($staff)->get($this->url())->assertSee('Customer accounts only');
        $this->assertStringNotContainsString('form="sfBuyForm"', $response->getContent());
    }

    public function test_chosen_related_products_are_used_and_inactive_ones_skipped(): void
    {
        $chosen = $this->product('Chosen One');
        $hidden = $this->product('Hidden One', ['is_active' => false]);
        $this->product('Other Same Category');
        RelatedProduct::create(['product_id' => $this->product->id, 'related_product_id' => $chosen->id]);
        RelatedProduct::create(['product_id' => $this->product->id, 'related_product_id' => $hidden->id]);

        $names = $this->get($this->url())->viewData('relatedItems')->pluck('name')->all();

        $this->assertSame(['Chosen One'], $names);
    }

    public function test_related_falls_back_to_the_same_category_without_itself(): void
    {
        $this->product('Same Category');

        $names = $this->get($this->url())->viewData('relatedItems')->pluck('name')->all();

        $this->assertSame(['Same Category'], $names);
    }

    public function test_reviews_can_be_switched_off(): void
    {
        Setting::query()->update(['customer_reviews' => false]);

        $this->get($this->url())
            ->assertOk()
            ->assertDontSee('data-tab="reviews"', false)
            ->assertDontSee('href="#reviews"', false);
    }

    public function test_guest_is_asked_to_log_in_to_review(): void
    {
        $this->get($this->url())->assertSee('Log in to review');
    }

    public function test_any_logged_in_customer_can_see_rating_and_comment_form(): void
    {
        $this->actingAs($this->customer)->get($this->url())
            ->assertSee('Submit Rating &amp; Comment', false)
            ->assertSee('type="radio" name="rating" value="1"', false)
            ->assertSee('type="radio" name="rating" value="5"', false)
            ->assertSee('name="comment"', false);
    }

    public function test_buyer_can_review_once(): void
    {
        $this->buy($this->product, $this->customer);

        $this->actingAs($this->customer)->get($this->url())->assertSee('Submit Rating &amp; Comment', false);

        $this->actingAs($this->customer)->post('/reviews', ['product_id' => $this->product->id, 'rating' => 4, 'comment' => 'Very nice'])->assertRedirect();
        $this->assertSame(1, Review::where('user_id', $this->customer->id)->count());

        $this->actingAs($this->customer)->get($this->url())
            ->assertSee('You have already rated this product.')
            ->assertDontSee('Submit Rating &amp; Comment', false);
    }

    public function test_review_text_is_escaped_everywhere_it_appears(): void
    {
        Review::create(['user_id' => $this->customer->id, 'product_id' => $this->product->id, 'rating' => 5, 'comment' => '<script>alert("x")</script>', 'is_approved' => true]);

        $html = $this->actingAs($this->customer)->get($this->url())->getContent();

        $this->assertStringNotContainsString('<script>alert(', $html);
        $this->assertStringContainsString('data-comment="&lt;script&gt;', $html);
    }

    public function test_review_from_a_deleted_user_does_not_break_the_page(): void
    {
        $gone = User::factory()->create();
        Review::create(['user_id' => $gone->id, 'product_id' => $this->product->id, 'rating' => 5, 'comment' => 'Orphan review', 'is_approved' => true]);
        $gone->delete();

        $this->get($this->url())->assertOk()->assertSee('Orphan review');
    }

    public function test_reviews_are_paged_and_links_return_to_the_reviews_tab(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $user = User::factory()->create();
            Review::create(['user_id' => $user->id, 'product_id' => $this->product->id, 'rating' => 5, 'comment' => "Review {$i}", 'is_approved' => true]);
        }

        $response = $this->get($this->url());

        $this->assertCount(5, $response->viewData('reviews'));
        $response->assertSee('page=2#reviews', false);
    }

    public function test_unapproved_reviews_stay_hidden(): void
    {
        Review::create(['user_id' => $this->customer->id, 'product_id' => $this->product->id, 'rating' => 1, 'comment' => 'Not approved yet', 'is_approved' => false]);

        $this->get($this->url())->assertDontSee('Not approved yet')->assertSee('Reviews & Comments (0)');
    }
}
