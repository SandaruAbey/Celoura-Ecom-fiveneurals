<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ForcePasswordChangeController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->must_change_password) {
            return redirect($user && ! $user->hasRole('user') ? route('dashboard') : '/');
        }

        return view('auth.force-password-change');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        $request->session()->regenerate();

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'password changed',
            'model' => 'User',
            'model_id' => $user->id,
            'description' => 'Completed required first-login password change.',
        ]);

        $target = ! $user->hasRole('user') ? route('dashboard') : '/';

        return redirect($target)->with('success', 'Your new password has been saved.');
    }
}
