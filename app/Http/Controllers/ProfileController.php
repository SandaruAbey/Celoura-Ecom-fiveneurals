<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Illuminate\Support\Facades\Validator;
use App\Models\Setting;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $setting = Setting::latest()->first();

        return view('profile.edit', [
            'user' => $request->user(),
            'setting' => $setting,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        
        if ($request->hasFile('profile_picture')) {
            $request->validate([
                'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);
    
            $image = $request->file('profile_picture');
            $imageName = $image->hashName();
            $image->move(public_path('assets/img/avatars'), $imageName);
    
            // Delete the old profile picture if exists
            $oldName = $request->user()->profile_picture;
            if ($oldName && ! preg_match('/^avt\d+\.png$/', $oldName)) {
                $oldImagePath = public_path('assets/img/avatars/' . basename($oldName));
                if (file_exists($oldImagePath)) {
                    unlink($oldImagePath);
                }
            }
    
            $request->user()->profile_picture = $imageName;
        }
        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
