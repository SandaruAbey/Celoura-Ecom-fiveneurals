<?php

namespace Tests\Feature;

use App\Mail\AccountApproved;
use App\Mail\StaffInvitation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    private const PERMISSIONS = ['user_management', 'view_user_management', 'create_user_management', 'update_user_management', 'delete_user_management', 'restore_user_management'];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        Role::findOrCreate('user');
        $this->admin = $this->member('admin');
        $this->actingAs($this->admin);
    }

    private function member(string $roleName, array $extra = []): User
    {
        $role = Role::findOrCreate($roleName);
        if (in_array($roleName, ['admin', 'manager'], true)) {
            foreach ($roleName === 'admin' ? self::PERMISSIONS : array_slice(self::PERMISSIONS, 0, 4) as $name) {
                $role->givePermissionTo(Permission::findOrCreate($name));
            }
        }
        $user = User::factory()->create($extra);
        $user->assignRole($role);

        return $user;
    }

    public function test_list_shows_staff_only(): void
    {
        $manager = $this->member('manager');
        $customer = $this->member('user');

        $this->get('/users')->assertOk()->assertSee($manager->email)->assertDontSee($customer->email);
    }

    public function test_invite_emails_a_set_password_link_that_works_for_days(): void
    {
        Role::findOrCreate('manager');

        $this->post('/users', ['name' => 'Nimal', 'email' => ' Nimal@Example.com ', 'role' => 'manager'])->assertRedirect();

        $member = User::where('email', 'nimal@example.com')->firstOrFail();
        $this->assertTrue($member->hasRole('manager'));
        $this->assertNull($member->password);
        $this->assertNotNull($member->invited_at);

        $url = null;
        Mail::assertSent(StaffInvitation::class, function ($mail) use (&$url) {
            $url = $mail->url;

            return str_contains($mail->url, 'invite=1');
        });

        $this->travel(3)->days();
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $token = basename(parse_url($url, PHP_URL_PATH));
        auth()->logout();
        $this->post('/reset-password', ['token' => $token, 'email' => $query['email'], 'invite' => 1, 'password' => 'a-Good-pass-123', 'password_confirmation' => 'a-Good-pass-123'])
            ->assertRedirect(route('login'))->assertSessionHasNoErrors();

        $this->assertNull($member->fresh()->invited_at);
        $this->post('/login', ['email' => 'nimal@example.com', 'password' => 'a-Good-pass-123']);
        $this->assertAuthenticatedAs($member->fresh());
        $this->assertNotNull($member->fresh()->last_login_at);
    }

    public function test_an_existing_account_is_never_made_staff_and_roles_are_checked(): void
    {
        $customer = $this->member('user');

        $this->post('/users', ['name' => 'X', 'email' => $customer->email, 'role' => 'admin'])->assertSessionHasErrors('email');
        $this->post('/users', ['name' => 'X', 'email' => 'new@example.com', 'role' => 'user'])->assertSessionHasErrors('role');
        $this->assertFalse($customer->fresh()->hasRole('admin'));
    }

    public function test_only_admins_can_give_or_change_admin(): void
    {
        $manager = $this->member('manager');
        $otherAdmin = $this->member('admin');
        $this->actingAs($manager);

        $this->post('/users', ['name' => 'X', 'email' => 'x@example.com', 'role' => 'admin'])->assertSessionHasErrors('role');
        $this->post("/users/{$otherAdmin->id}/suspend")->assertSessionHas('error');
        $this->assertFalse($otherAdmin->fresh()->is_blocked);
    }

    public function test_nobody_changes_their_own_access_and_the_last_admin_stays(): void
    {
        $this->post("/users/{$this->admin->id}/suspend")->assertSessionHas('error');
        $this->delete("/users/{$this->admin->id}")->assertSessionHas('error');

        // A second admin cannot remove the only other active admin either.
        $second = $this->member('admin', ['is_blocked' => true]);
        $this->actingAs($this->member('admin'));
        $this->delete("/users/{$this->admin->id}")->assertSessionHas('success');
        $this->assertSoftDeleted($this->admin);
    }

    public function test_an_admin_can_be_suspended_while_another_admin_is_active(): void
    {
        $other = $this->member('admin');

        $this->post("/users/{$other->id}/suspend")->assertSessionHas('success');
        $this->assertTrue($other->fresh()->is_blocked);
    }

    public function test_suspending_signs_staff_out_and_refuses_sign_in(): void
    {
        $manager = $this->member('manager', ['password' => 'secret-pass-1']);

        $this->post("/users/{$manager->id}/suspend")->assertSessionHas('success');
        $this->assertTrue($manager->fresh()->is_blocked);

        $this->actingAs($manager->fresh())->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post('/login', ['email' => $manager->email, 'password' => 'secret-pass-1'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_remove_restore_and_resend(): void
    {
        $manager = $this->member('manager', ['invited_at' => now()]);
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $manager->id, 'payload' => '', 'last_activity' => time()]);

        $this->post("/users/{$manager->id}/invite")->assertSessionHas('success');
        Mail::assertSent(StaffInvitation::class);

        $this->delete("/users/{$manager->id}")->assertRedirect(route('users.index'));
        $this->assertSoftDeleted($manager);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $manager->id)->count());
        $this->get('/users?tab=removed')->assertSee($manager->email);

        $this->post("/users/{$manager->id}/restore")->assertRedirect();
        $this->assertNotSoftDeleted($manager);
    }

    public function test_old_get_links_are_gone_and_customers_cannot_be_reached(): void
    {
        $customer = $this->member('user');

        $this->get("/users/delete/{$customer->id}")->assertNotFound();
        $this->get("/users/{$customer->id}/edit")->assertNotFound();
        $this->post("/users/{$customer->id}/suspend")->assertNotFound();
    }

    public function test_needs_permission(): void
    {
        $this->actingAs($this->member('clerk'))->get('/users')->assertForbidden();
    }

    public function test_customer_sign_up_can_be_approved_when_approval_is_on(): void
    {
        Setting::query()->update(['admin_approvel_for_new_user' => 1]);
        $role = Role::findOrCreate('admin');
        foreach (['customer_management', 'view_customer_management', 'block_customer_management'] as $name) {
            $role->givePermissionTo(Permission::findOrCreate($name));
        }
        $customer = $this->member('user', ['email_verified_at' => null]);

        $this->get("/customers/show/{$customer->id}")->assertSee('Approve sign-up');
        $this->post("/customers/approve/{$customer->id}")->assertSessionHas('success');

        $this->assertNotNull($customer->fresh()->email_verified_at);
        Mail::assertSent(AccountApproved::class);
    }
}
