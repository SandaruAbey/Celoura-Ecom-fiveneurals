<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomerInfo;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\RelatedProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private const ALL = ['product_management', 'view_product_management', 'create_product_management', 'update_product_management', 'delete_product_management'];

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Role::findOrCreate('user');

        $this->admin = $this->staff('admin', self::ALL);
        $this->actingAs($this->admin);
        $this->category = Category::forceCreate(['name' => 'Cinnamon', 'slug' => 'cinnamon', 'is_active' => true, 'created_by' => $this->admin->id]);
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

    private function product(array $extra = []): Product
    {
        return Product::forceCreate($extra + [
            'name' => 'Alba',
            'description' => 'A spice',
            'price' => 100,
            'category_id' => $this->category->id,
            'created_by' => $this->admin->id,
            'is_active' => true,
            'is_stock_available' => true,
            'available_qty' => 50,
            'is_sell_as_a_single_item' => false,
        ]);
    }

    private function form(array $extra = []): array
    {
        return $extra + [
            'name' => 'Alba Cinnamon',
            'price' => '120.50',
            'category_id' => $this->category->id,
            'available_qty' => 20,
            'is_active' => 1,
        ];
    }

    private function ordered(Product $product): void
    {
        $info = CustomerInfo::forceCreate(['user_id' => $this->admin->id, 'first_name' => 'Sam', 'last_name' => 'Lee']);
        $order = Order::forceCreate(['user_id' => $this->admin->id, 'customer_info_id' => $info->id, 'total_amount' => 10, 'sub_total_amount' => 10, 'delivery_fee' => 0, 'payment_status' => 'paid', 'payment_option' => 'stripe', 'order_status' => 'delivered']);
        OrderItem::forceCreate(['order_id' => $order->id, 'product_id' => $product->id, 'price' => 10, 'quantity' => 1, 'total' => 10]);
    }

    public function test_the_list_shows_real_totals_and_paging_keeps_filters(): void
    {
        foreach (range(1, 27) as $i) {
            $this->product(['name' => "Spice {$i}"]);
        }
        $this->product(['name' => 'Hidden', 'is_active' => false]);

        $response = $this->get('/products?search=Spice')->assertOk()->assertSee('search=Spice&amp;page=2', false);

        $this->assertSame(28, $response->viewData('total'));
        $this->assertSame(1, $response->viewData('hidden'));
        $this->assertCount(25, $response->viewData('products'));
        $this->assertSame(27, $response->viewData('products')->total());
    }

    public function test_filters_start_empty_and_really_filter(): void
    {
        $other = Category::forceCreate(['name' => 'Tea', 'slug' => 'tea', 'is_active' => true, 'created_by' => $this->admin->id]);
        $this->product(['name' => 'Enough', 'available_qty' => 50]);
        $this->product(['name' => 'Low', 'available_qty' => 9]);
        $this->product(['name' => 'None', 'available_qty' => 0, 'is_stock_available' => false]);
        $this->product(['name' => 'Off', 'is_active' => false]);
        $this->product(['name' => 'Green', 'category_id' => $other->id]);

        $names = fn (string $query) => $this->get("/products?{$query}")->viewData('products')->pluck('name')->sort()->values()->all();

        $this->assertCount(5, $names(''));
        $this->assertSame(['Low'], $names('stock_level=low'));
        $this->assertSame(['None'], $names('stock_level=out'));
        $this->assertSame(['Enough', 'Green', 'Low', 'Off'], $names('stock_level=in'));
        $this->assertSame(['Off'], $names('status=hidden'));
        $this->assertSame(['Green'], $names("category_id={$other->id}"));
        $this->assertSame(['Green'], $names('search=gree'));

        $this->get('/products')->assertDontSee('value="hidden" selected', false)->assertDontSee('value="out" selected', false);
        $this->get('/products?search[]=x&status[]=y&stock_level[]=z&category_id[]=1&sort[]=q')->assertOk();
        $this->get('/products?search=nothing')->assertSee('No products match your search.');
    }

    public function test_sorting_treats_stock_as_a_number(): void
    {
        $this->product(['name' => 'Nine', 'available_qty' => 9]);
        $this->product(['name' => 'Ten', 'available_qty' => 10]);
        $this->product(['name' => 'Hundred', 'available_qty' => 100]);

        $this->assertSame(['Nine', 'Ten', 'Hundred'], $this->get('/products?sort=stock_low')->viewData('products')->pluck('name')->all());
    }

    public function test_adding_a_product_saves_everything_and_returns_to_the_list(): void
    {
        $related = $this->product(['name' => 'Other']);

        $this->post('/products/store', $this->form([
            'description' => 'Lovely',
            'discount_price' => '99.00',
            'deal_ends_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'related_products' => [$related->id],
            'image' => UploadedFile::fake()->image('../my photo.png'),
            'sub_images' => [UploadedFile::fake()->image('one.png'), UploadedFile::fake()->image('two.png')],
        ]))->assertRedirect('/products')->assertSessionHasNoErrors()->assertSessionHas('success');

        $product = Product::firstWhere('name', 'Alba Cinnamon');
        $this->assertSame($this->admin->id, $product->created_by);
        $this->assertTrue((bool) $product->is_active);
        $this->assertTrue((bool) $product->is_stock_available);
        $this->assertSame([$related->id], $product->relatedProducts->pluck('related_product_id')->all());
        $this->assertCount(2, $product->images);
        $this->assertStringNotContainsString('my photo', $product->image);
        Storage::disk('public')->assertExists('products/'.$product->image);
        Storage::disk('public')->assertExists('products/sub-images/'.$product->images[0]->image_path);
    }

    public function test_switches_left_off_really_are_off(): void
    {
        $this->post('/products/store', $this->form(['is_active' => 0, 'is_sell_as_a_single_item' => 0]));

        $product = Product::firstWhere('name', 'Alba Cinnamon');
        $this->assertFalse((bool) $product->is_active);
        $this->assertFalse((bool) $product->is_sell_as_a_single_item);
    }

    public function test_stock_decides_whether_a_product_is_in_stock(): void
    {
        $this->post('/products/store', $this->form(['available_qty' => 0]));
        $this->assertFalse((bool) Product::firstWhere('name', 'Alba Cinnamon')->is_stock_available);

        $product = $this->product(['available_qty' => 0, 'is_stock_available' => false]);
        $this->post("/products/update/{$product->id}", $this->form(['available_qty' => 5]));
        $this->assertTrue((bool) $product->refresh()->is_stock_available);
    }

    public function test_mistakes_come_back_with_messages_and_what_was_typed(): void
    {
        $response = $this->from('/products/create')->post('/products/store', [
            'name' => 'Typed name',
            'price' => '10',
            'discount_price' => '20',
            'available_qty' => -1,
        ]);

        $response->assertRedirect('/products/create')
            ->assertSessionHasErrors(['discount_price', 'available_qty', 'category_id'])
            ->assertSessionHasInput('name', 'Typed name');

        $this->followRedirects($this->from('/products/create')->post('/products/store', ['name' => 'Typed name', 'price' => '10', 'discount_price' => '20']))
            ->assertSee('The sale price must be lower than the price.')
            ->assertSee('Typed name');

        $this->from('/products/create')->post('/products/store', $this->form(['price' => 0]))->assertSessionHasErrors('price');
    }

    public function test_a_deal_needs_a_sale_price_and_a_future_date(): void
    {
        $future = now()->addDay()->format('Y-m-d\TH:i');
        $past = now()->subDay()->format('Y-m-d\TH:i');

        $this->from('/products/create')->post('/products/store', $this->form(['deal_ends_at' => $future]))->assertSessionHasErrors('discount_price');
        $this->from('/products/create')->post('/products/store', $this->form(['discount_price' => 50, 'deal_ends_at' => $past]))->assertSessionHasErrors('deal_ends_at');
    }

    public function test_an_old_deal_does_not_stop_other_changes(): void
    {
        $ended = now()->subDay()->startOfMinute();
        $product = $this->product(['discount_price' => 50, 'deal_ends_at' => $ended]);

        $this->post("/products/update/{$product->id}", $this->form(['discount_price' => 50, 'deal_ends_at' => $ended->format('Y-m-d\TH:i')]))
            ->assertSessionHasNoErrors();
    }

    public function test_unsafe_and_oversized_images_are_refused(): void
    {
        $svg = UploadedFile::fake()->createWithContent('bad.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->from('/products/create')->post('/products/store', $this->form(['image' => $svg]))->assertSessionHasErrors('image');
        $this->from('/products/create')->post('/products/store', $this->form(['sub_images' => [$svg]]))->assertSessionHasErrors('sub_images.0');
        $this->from('/products/create')->post('/products/store', $this->form(['image' => UploadedFile::fake()->image('big.png')->size(7000)]))->assertSessionHasErrors('image');
        $this->from('/products/create')->post('/products/store', $this->form(['sub_images' => array_fill(0, 11, UploadedFile::fake()->image('a.png'))]))->assertSessionHasErrors('sub_images');
        $this->assertNull(Product::firstWhere('name', 'Alba Cinnamon'));
    }

    public function test_saving_keeps_the_person_who_added_it(): void
    {
        $other = User::factory()->create();
        $product = $this->product(['created_by' => $other->id]);

        $this->post("/products/update/{$product->id}", $this->form(['name' => 'Renamed']))->assertRedirect('/products');

        $this->assertSame('Renamed', $product->refresh()->name);
        $this->assertSame($other->id, $product->created_by);
    }

    public function test_related_products_can_be_taken_off_the_list(): void
    {
        $product = $this->product();
        $first = $this->product(['name' => 'First']);
        $second = $this->product(['name' => 'Second']);
        $related = fn () => $product->relatedProducts()->pluck('related_product_id')->sort()->values()->all();

        $this->post("/products/update/{$product->id}", $this->form(['related_products' => [$first->id, $second->id, $product->id]]));
        $this->assertSame([$first->id, $second->id], $related());

        $this->post("/products/update/{$product->id}", $this->form(['related_products' => [$second->id]]));
        $this->assertSame([$second->id], $related());

        $this->post("/products/update/{$product->id}", $this->form());
        $this->assertSame([], $related());
    }

    public function test_replaced_and_removed_photos_leave_no_files_behind(): void
    {
        $product = $this->product();

        $this->post("/products/update/{$product->id}", $this->form(['image' => UploadedFile::fake()->image('a.png'), 'sub_images' => [UploadedFile::fake()->image('s.png')]]));
        $first = $product->refresh()->image;
        $photo = $product->images()->first();

        $this->post("/products/update/{$product->id}", $this->form(['image' => UploadedFile::fake()->image('b.png')]));
        $second = $product->refresh()->image;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing('products/'.$first);

        $this->post("/products/update/{$product->id}", $this->form());
        $this->assertSame($second, $product->refresh()->image);
        $this->assertModelExists($photo);

        $this->post("/products/update/{$product->id}", $this->form(['remove_image' => 1, 'remove_images' => [$photo->id]]));
        $this->assertNull($product->refresh()->image);
        $this->assertModelMissing($photo);
        Storage::disk('public')->assertMissing('products/'.$second);
        Storage::disk('public')->assertMissing('products/sub-images/'.$photo->image_path);
    }

    public function test_only_this_products_photos_can_be_removed(): void
    {
        $product = $this->product();
        $other = $this->product(['name' => 'Other']);
        $theirs = ProductImage::forceCreate(['product_id' => $other->id, 'image_path' => 'keep.png']);

        $this->post("/products/update/{$product->id}", $this->form(['remove_images' => [$theirs->id]]));

        $this->assertModelExists($theirs);
    }

    public function test_a_product_on_past_orders_cannot_be_deleted(): void
    {
        $product = $this->product();
        $this->ordered($product);

        $this->delete("/products/delete/{$product->id}")->assertRedirect('/products')->assertSessionHas('danger');

        $this->assertModelExists($product);
    }

    public function test_deleting_clears_its_photos_and_links(): void
    {
        $product = $this->product(['image' => 'main.png']);
        $other = $this->product(['name' => 'Other']);
        Storage::disk('public')->put('products/main.png', 'x');
        Storage::disk('public')->put('products/sub-images/sub.png', 'x');
        ProductImage::forceCreate(['product_id' => $product->id, 'image_path' => 'sub.png']);
        RelatedProduct::create(['product_id' => $other->id, 'related_product_id' => $product->id]);
        $list = DB::table('product_lists')->insertGetId(['name' => 'Picks', 'is_active' => true]);
        DB::table('product_list_items')->insert(['product_lists_id' => $list, 'product_id' => $product->id]);

        $this->delete("/products/delete/{$product->id}")->assertRedirect('/products')->assertSessionHas('success');

        $this->assertModelMissing($product);
        $this->assertSame(0, RelatedProduct::where('related_product_id', $product->id)->count());
        $this->assertDatabaseMissing('product_list_items', ['product_id' => $product->id]);
        Storage::disk('public')->assertMissing('products/main.png');
        Storage::disk('public')->assertMissing('products/sub-images/sub.png');
    }

    public function test_plain_links_can_no_longer_change_anything(): void
    {
        $product = $this->product(['image' => 'main.png']);

        $this->get("/products/delete/{$product->id}");
        $this->get("/products/status-update/{$product->id}");
        $this->get("/products/stock-update/{$product->id}");
        $this->get("/products/remove-image/{$product->id}");

        $product->refresh();
        $this->assertModelExists($product);
        $this->assertTrue((bool) $product->is_active);
        $this->assertTrue((bool) $product->is_stock_available);
        $this->assertSame('main.png', $product->image);
    }

    public function test_the_list_can_change_stock_and_stay_on_the_page(): void
    {
        $product = $this->product(['available_qty' => 5]);

        $this->from('/products?status=active')->post("/products/stock-update/{$product->id}", ['available_qty' => 0])
            ->assertRedirect('/products?status=active')->assertSessionHas('success');
        $product->refresh();
        $this->assertSame(0, (int) $product->available_qty);
        $this->assertFalse((bool) $product->is_stock_available);

        $this->post("/products/stock-update/{$product->id}", ['available_qty' => 12]);
        $this->assertTrue((bool) $product->refresh()->is_stock_available);

        $this->from('/products')->post("/products/stock-update/{$product->id}", ['available_qty' => -3])->assertSessionHasErrors('available_qty');
        $this->assertSame(12, (int) $product->refresh()->available_qty);
    }

    public function test_the_switch_hides_and_shows_a_product(): void
    {
        $product = $this->product();

        $this->from('/products?page=2')->post("/products/status-update/{$product->id}")->assertRedirect('/products?page=2');
        $this->assertFalse((bool) $product->refresh()->is_active);
    }

    public function test_each_action_needs_its_own_permission(): void
    {
        $product = $this->product();
        $viewer = $this->staff('viewer', ['product_management', 'view_product_management']);

        $this->actingAs($viewer);
        $this->get('/products')->assertOk()->assertDontSee('Add product')->assertDontSee('data-bs-target="#deleteProduct"', false)->assertDontSee('data-ad-autosave', false);
        $this->get('/products/create')->assertForbidden();
        $this->post('/products/store', $this->form())->assertForbidden();
        $this->get("/products/edit/{$product->id}")->assertForbidden();
        $this->post("/products/update/{$product->id}", $this->form())->assertForbidden();
        $this->post("/products/status-update/{$product->id}")->assertForbidden();
        $this->post("/products/stock-update/{$product->id}", ['available_qty' => 1])->assertForbidden();
        $this->delete("/products/delete/{$product->id}")->assertForbidden();
    }

    public function test_staff_can_only_change_their_own_products(): void
    {
        $theirs = $this->product();
        $editor = $this->staff('editor', self::ALL);
        $mine = $this->product(['name' => 'Mine', 'created_by' => $editor->id]);

        $this->actingAs($editor);
        $this->get("/products/edit/{$mine->id}")->assertOk();
        $this->get("/products/edit/{$theirs->id}")->assertForbidden();
        $this->post("/products/stock-update/{$theirs->id}", ['available_qty' => 1])->assertForbidden();
        $this->delete("/products/delete/{$theirs->id}")->assertForbidden();
    }

    public function test_a_product_in_a_hidden_category_keeps_it_when_edited(): void
    {
        $hidden = Category::forceCreate(['name' => 'Closed', 'slug' => 'closed', 'is_active' => false, 'created_by' => $this->admin->id]);
        $product = $this->product(['category_id' => $hidden->id]);

        $this->get("/products/edit/{$product->id}")->assertOk()->assertSee('Closed (hidden)');
        $this->get('/products')->assertSee('Category hidden');
    }

    public function test_html_in_names_is_shown_as_text(): void
    {
        $this->product(['name' => '<script>alert(1)</script>']);

        $this->get('/products')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_the_ai_helper_is_only_on_the_page_when_its_service_is_set(): void
    {
        config(['services.ai_chat.url' => null]);
        $this->get('/products/create')->assertOk()->assertDontSee('aiGenerate')->assertDontSee('localhost:8080');

        config(['services.ai_chat.url' => 'http://ai.example.test']);
        $this->get('/products/create')->assertOk()->assertSee('aiGenerate')->assertSee('ai.example.test');
    }
}
