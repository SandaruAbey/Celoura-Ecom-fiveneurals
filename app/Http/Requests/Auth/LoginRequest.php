<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use App\Models\ActivityLog;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $setting = Setting::latest()->first();

        if($setting?->enable_recaptcha == 1){
            
            $this->validate([
                'g-recaptcha-response' => 'required|string',
            ]);

            $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $setting->recaptcha_secret_key,
                'response' => $this->input('g-recaptcha-response'),
                'remoteip' => request()->ip(),
            ]);
        
            $result = $response->json();
    
    
            if (!$result['success']) {
                throw ValidationException::withMessages([
                    'g-recaptcha-response' => ['reCAPTCHA verification failed. Please try again.']
                ]);
            }
        }
        

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        
        $user = Auth::user();

        if (empty($user->email_verified_at) && $setting?->admin_approvel_for_new_user == 1) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => __('Your account is currently under review or temporarily unavailable. Please contact the admin for further assistance.'),
            ]);
        }

        // Blocked customers and suspended staff alike.
        if ($user->is_blocked) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => __('Your account is currently restricted. Please contact the customer support for further assistance.'),
            ]);
        }

        if($user->hasRole('user') && $user->email_verified_at == null ){
            Auth::logout();
            // The login page offers to send another verification link.
            $this->session()->flash('unverified_email', $user->email);
            throw ValidationException::withMessages([
                'email' => __('Your account is not verified yet.'),
            ]);
        }

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'login',
            'description' => "User has been login",
            'model_type' => "App\Models\User",
            'model_id' => $user->id
        ]);

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
