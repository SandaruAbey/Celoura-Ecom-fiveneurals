<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }

    /**
     * For customers who are not logged in yet. The reply is the same whatever the address, so this
     * cannot be used to find out who has an account.
     */
    public function resend(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $request->email)->whereNull('email_verified_at')->first();
        $needsApproval = Setting::latest()->first()?->admin_approvel_for_new_user;
        $key = 'verification-resend:'.Str::lower($request->email);

        if ($user && ! $needsApproval && ! RateLimiter::tooManyAttempts($key, 1)) {
            RateLimiter::hit($key, 60);
            $user->sendEmailVerificationNotification();
        }

        return back()->with('status', 'verification-link-sent');
    }
}
