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
    public function handleGoogleCallback(\Illuminate\Http\Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
            $emailVerified = (bool) data_get($googleUser->user ?? [], 'email_verified', true);

            // Check if user already exists with this Google ID
            $user = User::where('google_id', $googleUser->getId())->first();

            if ($user) {
                if ($user->is_blocked) {
                    return $this->blocked();
                }

                // User exists with Google ID, log them in
                Auth::login($user);
                $request->session()->regenerate();

                // Redirect based on role
                if ($user->hasRole('user')) {
                    return redirect()->intended('/');
                }
                return redirect()->route('dashboard');
            }

            // Check if user exists with this email
            $existingUser = User::where('email', $googleUser->getEmail())->first();

            if ($existingUser) {
                if ($existingUser->is_blocked) {
                    return $this->blocked();
                }

                // Do not auto-link Google OAuth to privileged staff/admin accounts or unverified Google emails.
                if (! $emailVerified || ! $existingUser->hasRole('user')) {
                    return redirect()->route('login')->with('danger', 'Please sign in with your email and password.');
                }

                // Link Google account to existing customer user
                $existingUser->update([
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                ]);

                Auth::login($existingUser);
                $request->session()->regenerate();

                return redirect()->intended('/');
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
            $request->session()->regenerate();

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
