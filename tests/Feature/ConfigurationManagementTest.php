<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Configuration;
use App\Models\DeliveryOption;
use App\Models\PaymentOption;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class ConfigurationManagementTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private const ALL = ['configuration_management', 'view_configuration_management', 'create_configuration_management', 'update_configuration_management', 'delete_configuration_management'];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Role::findOrCreate('user');
        $this->actingAs($this->staff('admin', self::ALL));

        PaymentOption::query()->delete();
        PaymentOption::forceCreate(['name' => 'Cash on Delivery', 'slug' => 'cash_on_delivery', 'is_active' => true]);
        PaymentOption::forceCreate(['name' => 'Payhere', 'slug' => 'payhere', 'is_active' => true]);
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

    private function config(): Configuration
    {
        return Configuration::firstOrFail();
    }

    public function test_every_section_opens(): void
    {
        foreach (['contact', 'social', 'payments', 'delivery', 'orders', 'homepage', 'whatsapp', 'nonsense'] as $section) {
            $this->get('/configurations?section='.$section)->assertOk()->assertSee('Configurations');
        }
    }

    public function test_contact_details_are_checked_and_saved(): void
    {
        $this->put('/configurations/contact', ['support_email' => 'not an email', 'support_phone' => 'call me', 'support_help_center' => 'help'])
            ->assertSessionHasErrors(['support_email', 'support_phone', 'support_help_center']);

        $this->put('/configurations/contact', ['support_email' => 'hello@shop.lk', 'support_phone' => '+94 77 123 4567', 'support_help_center' => ''])
            ->assertRedirect('/configurations?section=contact');

        $this->assertSame(['hello@shop.lk', '+94 77 123 4567', null], [$this->config()->support_email, $this->config()->support_phone, $this->config()->support_help_center]);
    }

    public function test_a_local_help_link_is_flagged(): void
    {
        $this->config()->update(['support_help_center' => 'http://127.0.0.1:8000/']);

        $this->get('/configurations?section=contact')->assertSee('points to a computer, not the live store');
    }

    public function test_social_links_must_be_web_addresses(): void
    {
        $this->put('/configurations/social', ['facebook_url' => 'facebook'])->assertSessionHasErrors('facebook_url');
        $this->put('/configurations/social', ['facebook_url' => 'https://facebook.com/serendib', 'instagram_url' => ''])->assertRedirect();

        $this->assertSame('https://facebook.com/serendib', $this->config()->facebook_url);
        $this->assertNull($this->config()->instagram_url);
    }

    public function test_payments_can_be_renamed_and_switched_but_not_all_off(): void
    {
        [$cash, $card] = PaymentOption::orderBy('id')->get()->all();

        $this->put('/configurations/payments', ['payments' => [
            $cash->id => ['name' => 'Cash on delivery', 'is_active' => 0],
            $card->id => ['name' => 'Card payment', 'is_active' => 1],
        ]])->assertRedirect('/configurations?section=payments');
        $this->assertSame(['Cash on delivery', false], [$cash->fresh()->name, (bool) $cash->fresh()->is_active]);
        $this->assertSame('Card payment', $card->fresh()->name);

        $this->put('/configurations/payments', ['payments' => [
            $cash->id => ['name' => 'Cash', 'is_active' => 0],
            $card->id => ['name' => 'Card', 'is_active' => 0],
        ]])->assertSessionHasErrors('payments');
        $this->assertTrue((bool) $card->fresh()->is_active);
    }

    public function test_delivery_options_belong_to_a_zone(): void
    {
        $home = \App\Models\DeliveryZone::forCountry('LK');
        $rest = \App\Models\DeliveryZone::firstWhere('is_rest_of_world', true);

        $this->post('/configurations/delivery', ['delivery_zone_id' => $home->id, 'name' => 'Standard', 'price' => '350'])->assertRedirect('/configurations?section=delivery');
        // The same name is fine in another zone, not twice in one.
        $this->post('/configurations/delivery', ['delivery_zone_id' => $rest->id, 'name' => 'Standard', 'price' => '9000', 'free_over' => '40000'])->assertSessionHasNoErrors();
        $this->post('/configurations/delivery', ['delivery_zone_id' => $home->id, 'name' => 'Standard', 'price' => 'free'])->assertSessionHasErrorsIn("newOption{$home->id}", ['name', 'price']);

        $option = DeliveryOption::where('delivery_zone_id', $home->id)->firstOrFail();
        $this->put("/configurations/delivery/{$option->id}", ['name' => 'Standard delivery', 'price' => 400, 'free_over' => '', 'is_active' => 0])->assertRedirect();
        $this->assertSame(['Standard delivery', 400.0, null, false], [$option->fresh()->name, (float) $option->fresh()->price, $option->fresh()->free_over, (bool) $option->fresh()->is_active]);
        $this->assertEquals(40000, DeliveryOption::where('delivery_zone_id', $rest->id)->value('free_over'));

        $this->delete("/configurations/delivery/{$option->id}")->assertRedirect();
        $this->assertModelMissing($option);
    }

    public function test_zones_own_their_countries(): void
    {
        $this->post('/configurations/delivery/zones', ['name' => 'Australia', 'countries' => ['AU', 'NZ']])->assertRedirect('/configurations?section=delivery');
        $australia = \App\Models\DeliveryZone::where('name', 'Australia')->firstOrFail();
        $this->assertSame($australia->id, \App\Models\DeliveryZone::forCountry('NZ')->id);
        $this->assertTrue(\App\Models\DeliveryZone::forCountry('US')->is_rest_of_world);

        // A country can be in one zone only, and a zone needs countries.
        $this->post('/configurations/delivery/zones', ['name' => 'Oceania', 'countries' => ['AU']])->assertSessionHasErrorsIn('newZone', 'countries');
        $this->post('/configurations/delivery/zones', ['name' => 'Empty'])->assertSessionHasErrorsIn('newZone', 'countries');

        $this->put("/configurations/delivery/zones/{$australia->id}", ['name' => 'Australia', 'countries' => ['AU']])->assertRedirect();
        $this->assertTrue(\App\Models\DeliveryZone::forCountry('NZ')->is_rest_of_world);

        // Rest of the world stays, so every country has a zone.
        $rest = \App\Models\DeliveryZone::firstWhere('is_rest_of_world', true);
        $this->delete("/configurations/delivery/zones/{$rest->id}")->assertNotFound();
        $this->delete("/configurations/delivery/zones/{$australia->id}")->assertRedirect();
        $this->assertModelMissing($australia);
    }

    public function test_order_minimum_can_be_set_and_cleared(): void
    {
        $this->put('/configurations/orders', ['minimum_spent' => 'lots'])->assertSessionHasErrors('minimum_spent');

        $this->put('/configurations/orders', ['minimum_spent' => '2500'])->assertSessionHas('success', 'The order minimum was saved.');
        $this->assertEquals(2500, $this->config()->minimum_spent);

        $this->put('/configurations/orders', ['minimum_spent' => ''])->assertSessionHas('success', 'There is no order minimum now.');
        $this->assertNull($this->config()->minimum_spent);
    }

    public function test_the_banner_text_saves_without_a_new_photo_and_keeps_the_old_one(): void
    {
        $this->config()->update(['hero_image' => 'old.jpg']);
        Storage::disk('public')->put('home/old.jpg', 'x');

        $this->post('/configurations/homepage', ['hero_title' => 'Ceylon spices', 'hero_description' => 'Straight from the farms.', 'hero_image_link' => '/search'])
            ->assertRedirect('/configurations?section=homepage');
        $this->assertSame(['Ceylon spices', 'old.jpg'], [$this->config()->hero_title, $this->config()->hero_image]);

        $this->post('/configurations/homepage', ['hero_title' => 'Ceylon spices', 'hero_description' => 'x', 'image' => UploadedFile::fake()->image('new.jpg', 1600, 700)])->assertRedirect();
        $this->assertNotSame('old.jpg', $this->config()->hero_image);
        Storage::disk('public')->assertMissing('home/old.jpg');
        Storage::disk('public')->assertExists('home/'.$this->config()->hero_image);

        $this->post('/configurations/homepage', ['hero_title' => 'x', 'hero_description' => 'x', 'image' => UploadedFile::fake()->image('small.jpg', 600, 300)])->assertSessionHasErrors('image');
        $this->post('/configurations/homepage', ['hero_title' => '', 'hero_description' => 'x', 'hero_image_link' => 'javascript:alert(1)'])->assertSessionHasErrors(['hero_title', 'hero_image_link']);

        $this->post('/configurations/homepage', ['hero_title' => 'x', 'hero_description' => 'x', 'remove_image' => 1])->assertRedirect();
        $this->assertNull($this->config()->hero_image);
    }

    public function test_slides_are_added_and_removed_with_their_files(): void
    {
        $this->post('/configurations/homepage/slides', ['image' => UploadedFile::fake()->image('slide.jpg', 1600, 700)])->assertRedirect();
        $banner = Banner::firstOrFail();
        Storage::disk('public')->assertExists('banners/'.$banner->image);

        $this->delete("/configurations/homepage/slides/{$banner->id}")->assertRedirect();
        $this->assertModelMissing($banner);
        Storage::disk('public')->assertMissing('banners/'.$banner->image);
    }

    public function test_whatsapp_number_is_kept_as_digits(): void
    {
        $this->put('/configurations/whatsapp', ['whatsapp_number' => '+94 77 123-4567'])->assertRedirect();
        $this->assertSame('94771234567', $this->config()->whatsapp_number);

        $this->put('/configurations/whatsapp', ['whatsapp_number' => '123'])->assertSessionHasErrors('whatsapp_number');

        $this->put('/configurations/whatsapp', ['whatsapp_number' => ''])->assertSessionHas('success', 'The WhatsApp button is off.');
        $this->assertNull($this->config()->whatsapp_number);
    }

    public function test_each_action_needs_its_permission(): void
    {
        $this->actingAs($this->staff('viewer', ['configuration_management', 'view_configuration_management']));

        $this->get('/configurations?section=contact')->assertOk()->assertDontSee('>Save</button>', false);
        $this->put('/configurations/contact', ['support_email' => 'a@b.co'])->assertForbidden();
        $this->post('/configurations/delivery', ['delivery_zone_id' => 1, 'name' => 'X', 'price' => 1])->assertForbidden();
        $this->put('/configurations/whatsapp', ['whatsapp_number' => '94771234567'])->assertForbidden();
    }
}
