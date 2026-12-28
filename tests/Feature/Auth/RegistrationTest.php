<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        // New customers verify their email before they can log in.
        $this->assertGuest();
        $response->assertRedirect('/send-verify-email/test@example.com');
    }
}
