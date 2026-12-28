<?php

namespace App\Http\Middleware;

use App\Models\Currency;
use App\Support\Money;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the currency for this request: the customer's own choice from the switcher, or else a guess
 * from their country. Sri Lanka gets the base currency, and other countries their own currency if it
 * is on (config shop.country_currencies), or else the store's foreign currency (USD).
 */
class ResolveCurrency
{
    public const COOKIE = 'currency';

    public function handle(Request $request, Closure $next): Response
    {
        $currency = Currency::findOffered($request->cookie(self::COOKIE))
            ?? self::forCountry($this->country($request));

        app()->instance(Money::class, new Money($currency));

        return $next($request);
    }

    public static function forCountry(?string $country): Currency
    {
        $base = Currency::base();
        if (! $country || $country === config('shop.home_country', 'LK')) {
            return $base;
        }

        return Currency::findOffered(config('shop.country_currencies')[$country] ?? null)
            ?? Currency::findOffered(config('shop.foreign_currency', 'USD'))
            ?? $base;
    }

    /**
     * The country, best guess first: the customer's saved address, the visitor's country from the
     * hosting network when it sends one, and then the region in the browser's language (en-AU).
     */
    private function country(Request $request): ?string
    {
        // Read without loading the relation, so code later in the request never sees a stale address.
        $saved = $request->user()?->customerInfo()->value('country');
        if ($saved) {
            return strtoupper($saved);
        }

        $network = strtoupper((string) $request->header('CF-IPCountry'));
        if (preg_match('/^[A-Z]{2}$/', $network) && $network !== 'XX') {
            return $network;
        }

        foreach ($request->getLanguages() as $language) {
            if (preg_match('/^[a-z]{2,3}_([A-Z]{2})$/', $language, $match)) {
                return $match[1];
            }
        }

        return null;
    }
}
