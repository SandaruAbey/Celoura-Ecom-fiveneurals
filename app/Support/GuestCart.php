<?php

namespace App\Support;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Identifies a visitor's cart with a long-lived cookie, so it survives closing the browser
 * and the session change at login, and moves it into their account when they log in.
 */
class GuestCart
{
    public const COOKIE = 'guest_cart';

    public const LIFETIME_DAYS = 30;

    public static function token(): ?string
    {
        $token = request()->attributes->get(self::COOKIE) ?? request()->cookie(self::COOKIE);

        return is_string($token) && $token !== '' ? $token : null;
    }

    /**
     * Who a new cart line belongs to.
     */
    public static function owner(): array
    {
        return Auth::check()
            ? ['user_id' => Auth::id()]
            : ['guest_token' => self::startOrRenew()];
    }

    public static function mergeInto(User $user): void
    {
        $token = self::token();

        if (! $token || ! $user->hasRole('user')) {
            return;
        }

        DB::transaction(function () use ($token, $user) {
            $guestLines = Cart::where('guest_token', $token)->with(['product', 'variant'])->get();
            $userLines = Cart::where('user_id', $user->id)->where('status', 'pending')->get();

            foreach ($guestLines as $guestLine) {
                $match = $userLines->first(function ($line) use ($guestLine) {
                    return $line->product_id === $guestLine->product_id
                        && $line->product_variant_id === $guestLine->product_variant_id
                        && Cart::optionsKey($line->variation) === Cart::optionsKey($guestLine->variation);
                });

                if (! $match) {
                    $guestLine->update(['user_id' => $user->id, 'guest_token' => null]);
                    continue;
                }

                // Same product in both carts: combine them, without going over what can be sold.
                $product = $guestLine->product;
                $quantity = $product->is_sell_as_a_single_item
                    ? 1
                    : min($match->quantity + $guestLine->quantity, max($match->quantity, $guestLine->stockLeft()));

                $match->update(['quantity' => $quantity, 'total' => $quantity * $match->price]);
                $guestLine->delete();
            }
        });

        Cookie::queue(Cookie::forget(self::COOKIE));
        request()->attributes->remove(self::COOKIE);
    }

    private static function startOrRenew(): string
    {
        $token = self::token() ?? Str::random(40);

        request()->attributes->set(self::COOKIE, $token);
        Cookie::queue(self::COOKIE, $token, self::LIFETIME_DAYS * 24 * 60);

        return $token;
    }
}
