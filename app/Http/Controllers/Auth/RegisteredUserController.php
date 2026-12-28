<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use App\Mail\UserOnPending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use App\Models\ActivityLog;
use App\Models\Cart;
use App\Support\GuestCart;
use Illuminate\Support\Str;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        $setting = Setting::latest()->first();
        return view('auth.register', compact('setting'));
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        if ($quotaError = systemControl()->userQuotaError()) {
            throw ValidationException::withMessages([
                'email' => [$quotaError],
            ]);
        }

        $setting = Setting::latest()->first();

        // Phones often capitalise the first letter, and the rule below refuses capitals.
        $request->merge(['email' => Str::lower((string) $request->email)]);

        if($setting?->enable_recaptcha == 1){
            

            $request->validate([
                'g-recaptcha-response' => 'required|string',
            ]);

            $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $setting->recaptcha_secret_key,
                'response' => $request->input('g-recaptcha-response'),
                'remoteip' => request()->ip(),
            ]);
            
            $result = $response->json();
    
    
            if (!$result['success']) {
                throw ValidationException::withMessages([
                    'g-recaptcha-response' => ['reCAPTCHA verification failed. Please try again.']
                ]);
            }
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);


        $avatars = [
            'avt1.png',
            'avt2.png',
            'avt3.png',
            'avt4.png',
            'avt5.png',
            'avt6.png',
            'avt7.png',
            'avt8.png',
            'avt9.png',
            'avt10.png',
        ];

        $randomAvatar = $avatars[array_rand($avatars)];

        try {
            DB::beginTransaction();

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'profile_picture' => $randomAvatar,
                'email_verified_at' => null,
            ]);

            $defaultRole = 'user'; 
            $role = Role::firstOrCreate(['name' => $defaultRole]);
            $user->assignRole($role);

            event(new Registered($user));

            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'created',
                'description' => "User has been created",
                'model_type' => "App\Models\User",
                'model_id' => $user->id
            ]);

            if (! $setting?->admin_approvel_for_new_user) {
                $user->sendEmailVerificationNotification();
                $next = '/send-verify-email/'.$user->email;
            }else{
                Mail::to($user->email)->send(new UserOnPending($user));
                $next = '/on-pending';
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            report($e);

            return redirect()->back()->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Something went wrong. Please try again.');
        }

        // Moved now, not at the first login, because the verification link is often opened on another
        // device or in a mail app's browser, which would not have this visitor's cookie.
        // After the commit, so a failed registration cannot lose the cart.
        GuestCart::mergeInto($user);

        return redirect($next)->with('cart_saved', Cart::where('user_id', $user->id)->exists());
    }
}
