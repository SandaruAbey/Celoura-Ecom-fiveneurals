<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Variation;
use App\Models\VariationOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class VariationManagementTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private const ALL = ['variation_management', 'view_variation_management', 'create_variation_management', 'update_variation_management', 'delete_variation_management'];

    private User $admin;

    private Category $cinnamon;

    private Category $pepper;

    private Variation $size;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        $this->admin = $this->staff('admin', [...self::ALL, 'product_management', 'view_product_management', 'create_product_management', 'update_product_management']);
        $this->actingAs($this->admin);

        $this->cinnamon = Category::forceCreate(['name' => 'Cinnamon', 'slug' => 'cinnamon', 'is_active' => true, 'created_by' => $this->admin->id]);
        $this->pepper = Category::forceCreate(['name' => 'Pepper', 'slug' => 'pepper', 'is_active' => true, 'created_by' => $this->admin->id]);

        $this->size = Variation::create(['name' => 'Size', 'is_active' => true]);
        $this->size->categories()->attach([$this->cinnamon->id, $this->pepper->id]);
        foreach (['50g', '100g', '1kg'] as $index => $name) {
            $this->size->options()->create(['name' => $name, 'position' => $index + 1]);
        }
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

    private function option(string $name): VariationOption
    {
        return $this->size->options()->where('name', $name)->firstOrFail();
    }

    /** A Cinnamon product sold in 100g only. */
    private function productIn100g(): Product
    {
        $product = Product::forceCreate([
            'name' => 'Cinnamon Quills', 'category_id' => $this->cinnamon->id, 'price' => 10, 'available_qty' => '5',
            'is_active' => true, 'is_stock_available' => true, 'has_variants' => true, 'created_by' => $this->admin->id,
        ]);
        $variant = ProductVariant::create(['product_id' => $product->id, 'option_key' => (string) $this->option('100g')->id, 'price' => 10, 'stock' => 5, 'is_active' => true]);
        $variant->options()->attach($this->option('100g')->id);

        return $product;
    }

    /** The edit form as sent, with options in the order given as [id or null, name]. */
    private function form(array $options, array $extra = []): array
    {
        return $extra + [
            'name' => 'Size',
            'description' => '',
            'is_active' => 1,
            'categories' => [$this->cinnamon->id, $this->pepper->id],
            'options' => array_map(fn ($option) => ['id' => $option[0], 'name' => $option[1]], $options),
        ];
    }

    private function currentRows(): array
    {
        return $this->size->options()->get()->map(fn ($option) => [$option->id, $option->name])->all();
    }

    public function test_list_shows_options_in_order_and_product_counts(): void
    {
        $this->productIn100g();

        $this->get('/variations')->assertOk()
            ->assertSeeInOrder(['Size', '50g', '100g', '1kg', 'Cinnamon, Pepper'])
            ->assertSee('data-products="1"', false);
    }

    public function test_search_and_status_filter(): void
    {
        Variation::create(['name' => 'Grade', 'is_active' => false])->options()->create(['name' => 'Alba']);

        $this->get('/variations?search=alba')->assertSee('Grade')->assertDontSee('>Size<', false);
        $this->get('/variations?status=active')->assertSee('Size')->assertDontSee('Alba');
    }

    public function test_adding_saves_options_in_order_and_skips_blank_rows(): void
    {
        $this->post('/variations/store', [
            'name' => '  Grade ', 'is_active' => 1, 'categories' => [$this->cinnamon->id],
            'options' => [['name' => 'C5'], ['name' => ''], ['name' => 'Alba']],
        ])->assertRedirect('/variations');

        $grade = Variation::where('name', 'Grade')->firstOrFail();
        $this->assertSame(['C5', 'Alba'], $grade->options->pluck('name')->all());
        $this->assertSame([$this->cinnamon->id], $grade->categories->pluck('id')->all());
    }

    public function test_renaming_and_reordering_keep_the_same_option(): void
    {
        $product = $this->productIn100g();
        [$small, $medium, $large] = $this->currentRows();

        $this->post("/variations/update/{$this->size->id}", $this->form([$large, [$medium[0], '100 g'], $small, [null, '250g']]))
            ->assertRedirect('/variations');

        $this->assertSame(['1kg', '100 g', '50g', '250g'], $this->size->options()->pluck('name')->all());
        $this->assertSame($medium[0], $product->variants()->first()->options()->first()->id);
    }

    public function test_switching_off_and_unlinking_every_category_are_saved(): void
    {
        $this->post("/variations/update/{$this->size->id}", $this->form($this->currentRows(), ['is_active' => 0, 'categories' => []]))
            ->assertRedirect('/variations');

        $this->assertFalse($this->size->fresh()->is_active);
        $this->assertCount(0, $this->size->categories()->get());
    }

    public function test_an_option_a_product_is_sold_in_cannot_be_removed(): void
    {
        $this->productIn100g();
        [$small, , $large] = $this->currentRows();

        $this->from("/variations/edit/{$this->size->id}")
            ->post("/variations/update/{$this->size->id}", $this->form([$small, $large]))
            ->assertRedirect("/variations/edit/{$this->size->id}")
            ->assertSessionHasErrors(['options' => '100g cannot be removed: Cinnamon Quills is sold in it. Untick it on that product first.']);

        $this->assertSame(3, $this->size->options()->count());
    }

    public function test_an_unused_option_can_be_removed(): void
    {
        $this->productIn100g();
        [, $medium, $large] = $this->currentRows();

        $this->post("/variations/update/{$this->size->id}", $this->form([$medium, $large]))->assertRedirect('/variations');

        $this->assertSame(['100g', '1kg'], $this->size->options()->pluck('name')->all());
    }

    public function test_a_category_whose_products_use_it_stays_linked(): void
    {
        $this->productIn100g();

        $this->post("/variations/update/{$this->size->id}", $this->form($this->currentRows(), ['categories' => [$this->pepper->id]]))
            ->assertSessionHasErrors('categories');
        $this->assertCount(2, $this->size->categories()->get());

        $this->post("/variations/update/{$this->size->id}", $this->form($this->currentRows(), ['categories' => [$this->cinnamon->id]]))
            ->assertRedirect('/variations');
        $this->assertSame([$this->cinnamon->id], $this->size->categories()->pluck('categories.id')->all());
    }

    public function test_option_names_must_be_unique_and_ids_must_belong_to_the_variation(): void
    {
        $other = Variation::create(['name' => 'Grade'])->options()->create(['name' => 'Alba']);

        $this->post("/variations/update/{$this->size->id}", $this->form([...$this->currentRows(), [null, '50G']]))
            ->assertSessionHasErrors('options.3.name');
        $this->post("/variations/update/{$this->size->id}", $this->form([...$this->currentRows(), [$other->id, 'Stolen']]))
            ->assertSessionHasErrors('options');
        $this->post("/variations/update/{$this->size->id}", $this->form($this->currentRows(), ['name' => 'Grade']))
            ->assertSessionHasErrors('name');
        $this->post('/variations/store', $this->form([]))->assertSessionHasErrors('options');

        $this->assertSame('Alba', $other->fresh()->name);
    }

    public function test_a_variation_in_use_cannot_be_deleted_and_an_unused_one_can(): void
    {
        $this->productIn100g();

        $this->delete("/variations/delete/{$this->size->id}")->assertRedirect('/variations')->assertSessionHas('danger');
        $this->assertModelExists($this->size);

        $grade = Variation::create(['name' => 'Grade']);
        $grade->options()->create(['name' => 'Alba']);
        $grade->categories()->attach($this->cinnamon->id);

        $this->delete("/variations/delete/{$grade->id}")->assertRedirect('/variations')->assertSessionHas('success');
        $this->assertModelMissing($grade);
        $this->assertSame(0, VariationOption::where('variation_id', $grade->id)->count());
        $this->assertSame(0, $this->cinnamon->variations()->whereKey($grade->id)->count());
    }

    public function test_actions_are_not_plain_links(): void
    {
        $this->get("/variations/delete/{$this->size->id}")->assertNotFound();
        $this->get("/variations/status-update/{$this->size->id}")->assertNotFound();
        $this->assertTrue($this->size->fresh()->is_active);
        $this->assertModelExists($this->size);

        $this->post("/variations/status-update/{$this->size->id}")->assertRedirect();
        $this->assertFalse($this->size->fresh()->is_active);
    }

    public function test_each_action_needs_its_own_permission(): void
    {
        $viewer = $this->staff('viewer', ['variation_management', 'view_variation_management']);
        $this->actingAs($viewer);

        $this->get('/variations')->assertOk()->assertDontSee('Add variation');
        $this->get("/variations/edit/{$this->size->id}")->assertForbidden();
        $this->post("/variations/update/{$this->size->id}", $this->form($this->currentRows(), ['name' => 'Changed']))->assertForbidden();
        $this->post('/variations/store', $this->form([[null, 'X']], ['name' => 'New']))->assertForbidden();
        $this->delete("/variations/delete/{$this->size->id}")->assertForbidden();

        $this->assertSame('Size', $this->size->fresh()->name);
    }

    public function test_product_form_keeps_a_switched_off_variation_the_product_already_uses(): void
    {
        $product = $this->productIn100g();
        $this->size->update(['is_active' => false]);

        $this->get("/products/edit/{$product->id}")->assertOk()->assertSee('"name":"Size"', false);
        $this->get('/products/create')->assertOk()->assertDontSee('"name":"Size"', false);
    }

    public function test_product_page_shows_options_in_the_order_set(): void
    {
        $product = $this->productIn100g();
        foreach (['1kg', '50g'] as $name) {
            $variant = ProductVariant::create(['product_id' => $product->id, 'option_key' => (string) $this->option($name)->id, 'price' => 10, 'stock' => 5, 'is_active' => true]);
            $variant->options()->attach($this->option($name)->id);
        }
        // 1kg first, then 50g, then 100g.
        $this->option('1kg')->update(['position' => 1]);
        $this->option('50g')->update(['position' => 2]);
        $this->option('100g')->update(['position' => 3]);

        $this->get(route('product.show', $product->id))->assertOk()->assertSeeInOrder(['1kg', '50g', '100g']);
    }
}
