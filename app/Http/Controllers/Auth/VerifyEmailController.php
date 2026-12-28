<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Auth\Events\Verified;

class VerifyEmailController extends Controller
{
    public function __invoke(Request $request, $id, $hash)
    {
        $user = \App\Models\User::findOrFail($id);

        // Checked first: the hash proves the visitor already knows this email address.
        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            abort(403, 'Invalid hash');
        }

        // Without this a customer with an old link cannot log in and cannot get a new link either.
        if (! URL::hasValidSignature($request)) {
            return $user->email_verified_at
                ? redirect()->route('login')->with('status', 'Already verified')
                : redirect('/send-verify-email/'.$user->email)->with('danger', 'That link has expired. Please ask for a new one below.');
        }

        // On another device there is no record of where they were going, so send them on to finish buying.
        if ($user->cart()->exists() && ! $request->session()->has('url.intended')) {
            $request->session()->put('url.intended', route('cart.checkout'));
        }

        if ($user->email_verified_at) {
            return redirect()->route('login')->with('status', 'Already verified');
        }

        $user->email_verified_at = Carbon::now();
        $user->save();

        event(new Verified($user));

        return redirect()->route('login')->with('status', 'Email verified successfully.');
    }
}
