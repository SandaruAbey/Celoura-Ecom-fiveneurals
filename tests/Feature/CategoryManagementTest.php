<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private const ALL = ['category_management', 'view_category_management', 'create_category_management', 'update_category_management', 'delete_category_management'];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Role::findOrCreate('user');

        $this->admin = $this->staff('admin', [...self::ALL, 'view_product_management']);
        $this->actingAs($this->admin);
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

    private function category(array $extra = []): Category
    {
        static $number = 0;
        $number++;

        return Category::forceCreate($extra + [
            'name' => "Category {$number}",
            'slug' => "category-{$number}",
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);
    }

    private function product(Category $category): Product
    {
        return Product::forceCreate([
            'name' => 'Spice',
            'description' => 'A spice',
            'price' => 10,
            'category_id' => $category->id,
            'created_by' => $this->admin->id,
            'is_active' => true,
            'is_stock_available' => true,
            'available_qty' => 5,
            'is_sell_as_a_single_item' => true,
        ]);
    }

    public function test_the_list_shows_real_totals_and_product_counts(): void
    {
        $spice = $this->category(['name' => 'Cinnamon']);
        $this->product($spice);
        $this->product($spice);
        $this->category(['name' => 'Hidden one', 'is_active' => false]);

        $response = $this->get('/categories')->assertOk()->assertSee('Cinnamon')->assertSee('1 hidden');

        $this->assertSame(2, $response->viewData('total'));
        $this->assertSame(2, $response->viewData('categories')->firstWhere('name', 'Cinnamon')->products_count);
    }

    public function test_search_and_status_filter_the_list(): void
    {
        $this->category(['name' => 'Cinnamon', 'slug' => 'cinnamon']);
        $this->category(['name' => 'Cardamom', 'slug' => 'green-pods']);
        $this->category(['name' => 'Cloves', 'slug' => 'cloves', 'is_active' => false]);

        $this->assertSame(['Cardamom'], $this->get('/categories?search=green')->viewData('categories')->pluck('name')->all());
        $this->assertSame(['Cloves'], $this->get('/categories?status=hidden')->viewData('categories')->pluck('name')->all());
        $this->assertCount(2, $this->get('/categories?status=active')->viewData('categories'));
        $this->get('/categories?search=nothing')->assertOk()->assertSee('No categories match your search.');
        $this->get('/categories?search[]=x&status[]=y')->assertOk();
    }

    public function test_paging_keeps_the_search(): void
    {
        foreach (range(1, 27) as $i) {
            $this->category(['name' => "Spice {$i}", 'slug' => "spice-{$i}"]);
        }

        $this->get('/categories?search=Spice')->assertOk()->assertSee('search=Spice&amp;page=2', false);
    }

    public function test_adding_a_category_makes_the_address_from_the_name_and_returns_to_the_list(): void
    {
        $this->post('/categories/store', ['name' => '  Black Pepper & Spice ', 'is_active' => 1])
            ->assertRedirect('/categories')
            ->assertSessionHas('success');

        $category = Category::firstWhere('name', 'Black Pepper & Spice');
        $this->assertSame('black-pepper-spice', $category->slug);
        $this->assertTrue((bool) $category->is_active);
        $this->assertSame($this->admin->id, $category->created_by);
    }

    public function test_a_new_category_can_start_hidden(): void
    {
        $this->post('/categories/store', ['name' => 'Later', 'is_active' => 0]);

        $this->assertFalse((bool) Category::firstWhere('name', 'Later')->is_active);
    }

    public function test_mistakes_come_back_with_messages_and_what_was_typed(): void
    {
        $this->category(['name' => 'Cinnamon', 'slug' => 'cinnamon']);

        $this->from('/categories/create')
            ->post('/categories/store', ['name' => 'Cinnamon', 'slug' => 'cinnamon', 'description' => 'Typed text'])
            ->assertRedirect('/categories/create')
            ->assertSessionHasErrors(['name', 'slug'])
            ->assertSessionHasInput('description', 'Typed text');

        $this->followRedirects($this->from('/categories/create')->post('/categories/store', ['name' => 'Cinnamon', 'description' => 'Typed text']))
            ->assertSee('There is already a category with this name.')
            ->assertSee('Typed text');

        $this->from('/categories/create')->post('/categories/store', ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_images_are_stored_under_a_safe_name_and_scripts_are_refused(): void
    {
        $this->post('/categories/store', ['name' => 'Tea', 'icon' => UploadedFile::fake()->image('../my photo.png', 200, 200)])
            ->assertSessionHasNoErrors();

        $icon = Category::firstWhere('name', 'Tea')->icon;
        $this->assertStringNotContainsString('my photo', $icon);
        Storage::disk('public')->assertExists('icons/'.$icon);

        $svg = UploadedFile::fake()->createWithContent('bad.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->post('/categories/store', ['name' => 'Bad', 'icon' => $svg])->assertSessionHasErrors('icon');
        $this->post('/categories/store', ['name' => 'Big', 'icon' => UploadedFile::fake()->image('big.png')->size(3000)])->assertSessionHasErrors('icon');
        $this->assertNull(Category::firstWhere('name', 'Bad'));
    }

    public function test_renaming_keeps_the_address_and_the_person_who_added_it(): void
    {
        $other = User::factory()->create();
        $category = $this->category(['name' => 'Old', 'slug' => 'kept-address', 'created_by' => $other->id]);

        $this->post("/categories/update/{$category->id}", ['name' => 'New name', 'slug' => 'kept-address', 'is_active' => 1])
            ->assertRedirect('/categories');

        $category->refresh();
        $this->assertSame('New name', $category->name);
        $this->assertSame('kept-address', $category->slug);
        $this->assertSame($other->id, $category->created_by);
    }

    public function test_saving_without_changes_is_allowed_and_can_hide_a_category(): void
    {
        $category = $this->category(['name' => 'Same', 'slug' => 'same']);

        $this->post("/categories/update/{$category->id}", ['name' => 'Same', 'slug' => 'same', 'is_active' => 0])
            ->assertSessionHasNoErrors();

        $this->assertFalse((bool) $category->refresh()->is_active);
    }

    public function test_a_replaced_or_removed_image_leaves_no_file_behind(): void
    {
        $category = $this->category(['name' => 'Tea', 'slug' => 'tea']);
        $base = ['name' => 'Tea', 'slug' => 'tea', 'is_active' => 1];

        $this->post("/categories/update/{$category->id}", $base + ['icon' => UploadedFile::fake()->image('a.png')]);
        $first = $category->refresh()->icon;
        Storage::disk('public')->assertExists('icons/'.$first);

        $this->post("/categories/update/{$category->id}", $base + ['icon' => UploadedFile::fake()->image('b.png')]);
        $second = $category->refresh()->icon;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing('icons/'.$first);

        $this->post("/categories/update/{$category->id}", $base);
        $this->assertSame($second, $category->refresh()->icon);

        $this->post("/categories/update/{$category->id}", $base + ['remove_icon' => 1]);
        $this->assertNull($category->refresh()->icon);
        Storage::disk('public')->assertMissing('icons/'.$second);
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        $this->delete("/categories/delete/{$category->id}")
            ->assertRedirect('/categories')
            ->assertSessionHas('danger');

        $this->assertModelExists($category);
        $this->assertModelExists($product);
    }

    public function test_an_empty_category_is_deleted_with_its_links_and_image(): void
    {
        $category = $this->category();
        Storage::disk('public')->put('icons/old.png', 'image');
        $category->forceFill(['icon' => 'old.png'])->save();
        DB::table('category_variations')->insert(['category_id' => $category->id, 'variation_id' => 77]);

        $this->delete("/categories/delete/{$category->id}")
            ->assertRedirect('/categories')
            ->assertSessionHas('success');

        $this->assertModelMissing($category);
        $this->assertDatabaseMissing('category_variations', ['category_id' => $category->id]);
        Storage::disk('public')->assertMissing('icons/old.png');
    }

    public function test_plain_links_can_no_longer_change_anything(): void
    {
        $category = $this->category();

        $this->get("/categories/delete/{$category->id}");
        $this->get("/categories/status-update/{$category->id}");

        $category->refresh();
        $this->assertModelExists($category);
        $this->assertTrue((bool) $category->is_active);
    }

    public function test_the_switch_hides_and_shows_a_category_and_stays_on_the_page(): void
    {
        $category = $this->category();

        $this->from('/categories?status=active')->post("/categories/status-update/{$category->id}")
            ->assertRedirect('/categories?status=active');
        $this->assertFalse((bool) $category->refresh()->is_active);

        $this->post("/categories/status-update/{$category->id}");
        $this->assertTrue((bool) $category->refresh()->is_active);
    }

    public function test_each_action_needs_its_own_permission(): void
    {
        $category = $this->category();
        $viewer = $this->staff('viewer', ['category_management', 'view_category_management']);

        $this->actingAs($viewer);
        $this->get('/categories')->assertOk()->assertDontSee('Add category')->assertDontSee('data-bs-target="#deleteCategory"', false);
        $this->get('/categories/create')->assertForbidden();
        $this->post('/categories/store', ['name' => 'No'])->assertForbidden();
        $this->get("/categories/edit/{$category->id}")->assertForbidden();
        $this->post("/categories/update/{$category->id}", ['name' => 'No'])->assertForbidden();
        $this->post("/categories/status-update/{$category->id}")->assertForbidden();
        $this->delete("/categories/delete/{$category->id}")->assertForbidden();

        $this->assertModelExists($category);
    }

    public function test_staff_can_only_change_their_own_categories(): void
    {
        $theirs = $this->category();
        $editor = $this->staff('editor', self::ALL);
        $mine = $this->category(['created_by' => $editor->id]);

        $this->actingAs($editor);
        $this->get("/categories/edit/{$mine->id}")->assertOk();
        $this->get("/categories/edit/{$theirs->id}")->assertForbidden();
        $this->delete("/categories/delete/{$theirs->id}")->assertForbidden();
        $this->post("/categories/status-update/{$theirs->id}")->assertForbidden();
    }

    public function test_a_missing_category_gives_not_found(): void
    {
        $this->get('/categories/edit/9999')->assertNotFound();
    }

    public function test_html_in_names_is_shown_as_text(): void
    {
        $this->category(['name' => '<script>alert(1)</script>', 'slug' => 'bad']);

        $this->get('/categories')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_the_ai_helper_is_only_on_the_page_when_its_service_is_set(): void
    {
        config(['services.ai_chat.url' => null]);
        $this->get('/categories/create')->assertOk()->assertDontSee('aiGenerate')->assertDontSee('localhost:8080');

        config(['services.ai_chat.url' => 'http://ai.example.test']);
        $this->get('/categories/create')->assertOk()->assertSee('aiGenerate')->assertSee('ai.example.test');
    }

    public function test_the_store_closes_a_hidden_category(): void
    {
        $category = $this->category(['slug' => 'closed', 'is_active' => false]);
        $this->product($category);

        $this->get('/category/closed')->assertNotFound();
    }
}
