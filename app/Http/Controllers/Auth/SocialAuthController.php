<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;
use Exception;

class SocialAuthController extends Controller
{
    /**
     * Redirect the user to the Google authentication page.
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Obtain the user information from Google.
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            // Check if user already exists with this Google ID
            $user = User::where('google_id', $googleUser->getId())->first();

            if ($user) {
                if ($user->is_blocked && $user->hasRole('user')) {
                    return $this->blocked();
                }

                // User exists with Google ID, log them in
                Auth::login($user);

                // Redirect based on role
                if ($user->hasRole('user')) {
                    return redirect()->intended('/');
                }
                return redirect()->route('dashboard');
            }

            // Check if user exists with this email
            $existingUser = User::where('email', $googleUser->getEmail())->first();

            if ($existingUser) {
                if ($existingUser->is_blocked && $existingUser->hasRole('user')) {
                    return $this->blocked();
                }

                // Link Google account to existing user
                $existingUser->update([
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                ]);

                Auth::login($existingUser);

                // Redirect based on role
                if ($existingUser->hasRole('user')) {
                    return redirect()->intended('/');
                }
                return redirect()->route('dashboard');
            }

            // Create new user
            $newUser = User::create([
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'email_verified_at' => now(),
            ]);

            // Assign default 'user' role
            $newUser->assignRole('user');

            Auth::login($newUser);

            return redirect()->intended('/');

        } catch (Exception $e) {
            return redirect()->route('login')->with('danger', 'Unable to login with Google. Please try again or use email/password.');
        }
    }

    private function blocked()
    {
        return redirect()->route('login')->with('danger', 'Your account is currently restricted. Please contact the customer support for further assistance.');
    }
}
