<?php

namespace Tests\Feature;

use App\Mail\AdminPasswordResetMail;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProfileAvatarAndAdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $limitedStaff;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $staffRole = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);

        foreach ([
            'user_management',
            'view_user_management',
            'update_user_management',
            'reset_password_user_management',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $adminRole->syncPermissions(Permission::all());
        $staffRole->syncPermissions(['user_management', 'view_user_management']);

        $this->admin = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole($adminRole);

        $this->limitedStaff = User::factory()->create(['email_verified_at' => now()]);
        $this->limitedStaff->assignRole($staffRole);

        Setting::create(['site_name' => 'CelouraOnline']);
    }

    public function test_admin_profile_picture_uploads_and_displays_in_sidebar_and_profile(): void
    {
        $avatar = UploadedFile::fake()->image('admin-photo.png', 200, 200);

        $this->actingAs($this->admin)
            ->patch(route('profile.update'), [
                'name' => 'Sandaru Admin',
                'email' => $this->admin->email,
                'profile_picture' => $avatar,
            ])
            ->assertRedirect(route('profile.edit'));

        $fresh = $this->admin->fresh();
        $this->assertNotNull($fresh->profile_picture);
        $this->assertNotNull($fresh->avatarUrl());

        $this->actingAs($fresh)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('assets/img/avatars/' . $fresh->profile_picture, false);

        // Clean up uploaded test file from public/assets/img/avatars
        @unlink(public_path('assets/img/avatars/' . $fresh->profile_picture));
    }

    public function test_admin_can_reset_user_password_randomly_email_it_and_enforce_first_login_change(): void
    {
        Mail::fake();

        $target = User::factory()->create(['email_verified_at' => now()]);
        $target->assignRole('editor');

        // Staff without reset_password_user_management permission is blocked
        $this->actingAs($this->limitedStaff)
            ->post(route('users.reset-password', $target->id), [
                'password_mode' => 'random',
                'send_email' => '1',
                'must_change_password' => '1',
            ])
            ->assertForbidden();

        // Admin with permission resets randomly, emails, and requires password change on next login
        $this->actingAs($this->admin)
            ->post(route('users.reset-password', $target->id), [
                'password_mode' => 'random',
                'send_email' => '1',
                'must_change_password' => '1',
            ])
            ->assertRedirect();

        $target->refresh();
        $this->assertTrue($target->must_change_password);
        Mail::assertSent(AdminPasswordResetMail::class, fn ($mail) => $mail->hasTo($target->email) && $mail->mustChangePassword === true);

        // Next visit forces redirect to /force-password-change
        $this->actingAs($target)
            ->get(route('dashboard'))
            ->assertRedirect(route('password.force.show'));

        // Completing forced password change clears the flag and allows dashboard access
        $this->actingAs($target)
            ->post(route('password.force.update'), [
                'password' => 'MyNewSecurePass123!',
                'password_confirmation' => 'MyNewSecurePass123!',
            ])
            ->assertRedirect(route('dashboard'));

        $target->refresh();
        $this->assertFalse($target->must_change_password);
        $this->assertTrue(Hash::check('MyNewSecurePass123!', $target->password));
    }

    public function test_admin_can_set_manual_password_without_requiring_first_login_change(): void
    {
        Mail::fake();

        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->assignRole('user');

        $this->actingAs($this->admin)
            ->post(route('users.reset-password', $customer->id), [
                'password_mode' => 'manual',
                'new_password' => 'CustomPass2026!',
                'new_password_confirmation' => 'CustomPass2026!',
                'send_email' => '0',
                'must_change_password' => '0',
            ])
            ->assertRedirect();

        $customer->refresh();
        $this->assertFalse($customer->must_change_password);
        $this->assertTrue(Hash::check('CustomPass2026!', $customer->password));
        Mail::assertNothingSent();
    }
}
