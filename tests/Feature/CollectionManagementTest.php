<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class CollectionManagementTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private const ALL = ['product_list_management', 'view_product_list_management', 'create_product_list_management', 'update_product_list_management', 'delete_product_list_management'];

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        $this->admin = $this->staff('admin', self::ALL);
        $this->actingAs($this->admin);
        $this->category = Category::forceCreate(['name' => 'Spices', 'slug' => 'spices', 'is_active' => true, 'created_by' => $this->admin->id]);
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

    private function product(string $name, array $extra = []): Product
    {
        return Product::forceCreate($extra + [
            'name' => $name, 'category_id' => $this->category->id, 'price' => 10, 'available_qty' => '5',
            'is_active' => true, 'is_stock_available' => true, 'created_by' => $this->admin->id,
        ]);
    }

    private function collection(string $name, array $products = [], array $extra = []): ProductList
    {
        static $position = 0;
        $collection = ProductList::create($extra + ['name' => $name, 'is_active' => true, 'position' => ++$position, 'created_by' => $this->admin->id]);
        $collection->products()->sync(collect($products)->values()->mapWithKeys(fn ($product, $index) => [$product->id => ['position' => $index + 1]])->all());

        return $collection;
    }

    public function test_adding_saves_products_in_the_order_chosen(): void
    {
        [$a, $b, $c] = [$this->product('Anise'), $this->product('Basil'), $this->product('Cumin')];

        $this->post('/collections', ['name' => ' Gift ideas ', 'is_active' => 1, 'products' => [$c->id, $a->id, $b->id]])
            ->assertRedirect('/collections');

        $collection = ProductList::where('name', 'Gift ideas')->firstOrFail();
        $this->assertSame(['Cumin', 'Anise', 'Basil'], $collection->products->pluck('name')->all());
    }

    public function test_editing_reorders_removes_and_switches_off(): void
    {
        [$a, $b, $c] = [$this->product('Anise'), $this->product('Basil'), $this->product('Cumin')];
        $collection = $this->collection('Picks', [$a, $b, $c]);

        $this->put("/collections/{$collection->id}", ['name' => 'Picks', 'is_active' => 0, 'products' => [$c->id, $a->id]])
            ->assertRedirect('/collections');

        $this->assertSame(['Cumin', 'Anise'], $collection->fresh()->products->pluck('name')->all());
        $this->assertFalse($collection->fresh()->is_active);
    }

    public function test_bad_input_is_refused(): void
    {
        $a = $this->product('Anise');
        $this->collection('Picks');

        $this->post('/collections', ['name' => 'Picks', 'products' => []])->assertSessionHasErrors('name');
        $this->post('/collections', ['name' => 'New', 'products' => [$a->id, $a->id]])->assertSessionHasErrors('products.1');
        $this->post('/collections', ['name' => 'New', 'products' => [99999]])->assertSessionHasErrors('products.0');
    }

    public function test_home_page_shows_switched_on_collections_in_order_and_skips_empty_ones(): void
    {
        $shown = $this->product('Shown Pepper');
        $hidden = $this->product('Secret Pepper', ['is_active' => false]);

        $this->collection('Second Row', [$shown]);
        $this->collection('Only Hidden Things', [$hidden]);
        $this->collection('Switched Off Row', [$shown], ['is_active' => false]);
        $first = $this->collection('First Row', [$shown]);
        $first->update(['position' => 0]);
        $this->collection('Third Row', [$shown]);
        $this->collection('Fourth Row', [$shown]);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['First Row', 'Second Row', 'Third Row'])
            ->assertDontSee('Only Hidden Things')
            ->assertDontSee('Switched Off Row')
            ->assertDontSee('Fourth Row')
            ->assertDontSee('Secret Pepper');
    }

    public function test_home_page_keeps_product_order_and_its_limit_per_collection(): void
    {
        $products = collect(range(1, 12))->map(fn ($n) => $this->product(sprintf('Spice %02d', $n)));
        $this->collection('Big Row', $products->reverse()->values()->all());
        $this->collection('Small Row', [$products[0]]);

        $lists = $this->get('/')->assertOk()->assertSeeInOrder(['Big Row', 'Spice 12', 'Spice 11', 'Small Row'])->viewData('productLists');

        $this->assertSame(['Big Row', 'Small Row'], $lists->pluck('name')->all());
        // Twelve in the collection, ten shown, in the order set: Spice 12 down to Spice 03.
        $this->assertSame($products->reverse()->take(10)->pluck('name')->values()->all(), $lists[0]->products->pluck('name')->all());
        $this->assertSame(['Spice 01'], $lists[1]->products->pluck('name')->all());
    }

    public function test_moving_changes_the_order_and_stops_at_the_ends(): void
    {
        $one = $this->collection('One');
        $two = $this->collection('Two');
        $three = $this->collection('Three');

        $this->post("/collections/{$three->id}/move", ['direction' => 'up'])->assertRedirect('/collections');
        $this->post("/collections/{$one->id}/move", ['direction' => 'up'])->assertRedirect('/collections');

        $this->assertSame(['One', 'Three', 'Two'], ProductList::orderBy('position')->pluck('name')->all());
        $this->get('/collections')->assertSeeInOrder(['One', 'Three', 'Two']);
    }

    public function test_deleting_keeps_the_products(): void
    {
        $a = $this->product('Anise');
        $collection = $this->collection('Picks', [$a]);

        $this->delete("/collections/{$collection->id}")->assertRedirect('/collections');

        $this->assertModelMissing($collection);
        $this->assertModelExists($a);
        $this->assertDatabaseCount('product_list_items', 0);
    }

    public function test_deleting_a_product_takes_it_out_of_collections(): void
    {
        $a = $this->product('Anise');
        $this->collection('Picks', [$a]);

        $a->delete();

        $this->assertDatabaseCount('product_list_items', 0);
    }

    public function test_staff_can_only_change_their_own_collections(): void
    {
        $theirs = $this->collection('Admin Picks');
        $staff = $this->staff('editor', self::ALL);
        $this->actingAs($staff);

        $this->get("/collections/{$theirs->id}/edit")->assertForbidden();
        $this->put("/collections/{$theirs->id}", ['name' => 'Changed'])->assertForbidden();
        $this->delete("/collections/{$theirs->id}")->assertForbidden();
        $this->post("/collections/{$theirs->id}/status")->assertForbidden();
        $this->assertSame('Admin Picks', $theirs->fresh()->name);
    }

    public function test_each_action_needs_its_own_permission(): void
    {
        $collection = $this->collection('Picks');
        $this->actingAs($this->staff('viewer', ['product_list_management', 'view_product_list_management']));

        $this->get('/collections')->assertOk()->assertDontSee('Add collection');
        $this->get('/collections/create')->assertForbidden();
        $this->post('/collections', ['name' => 'New'])->assertForbidden();
        $this->post("/collections/{$collection->id}/move", ['direction' => 'up'])->assertForbidden();
        $this->delete("/collections/{$collection->id}")->assertForbidden();
    }

    public function test_old_addresses_redirect(): void
    {
        $collection = $this->collection('Picks');

        $this->get('/product-lists')->assertRedirect('/collections');
        $this->get("/product-lists/edit/{$collection->id}")->assertRedirect("/collections/{$collection->id}/edit");
        $this->get("/product-lists/attach/{$collection->id}")->assertRedirect("/collections/{$collection->id}/edit");
    }

    public function test_edit_page_lists_chosen_products_and_marks_hidden_ones(): void
    {
        $a = $this->product('Anise');
        $b = $this->product('Basil', ['is_active' => false]);
        $collection = $this->collection('Picks', [$b, $a]);

        $this->get("/collections/{$collection->id}/edit")->assertOk()
            ->assertSee('"chosen":['.$b->id.','.$a->id.']', false)
            ->assertSee('"name":"Basil","category":"Spices","image":null,"hidden":true', false);
    }
}
