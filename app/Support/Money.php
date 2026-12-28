<?php

namespace App\Support;

use App\Models\Currency;

/**
 * Prices in the customer's chosen currency. Everything is stored in the base currency (LKR);
 * this converts at the moment of showing, the same way for pages, scripts and orders.
 *
 * Product prices are rounded by the currency's rule (such as $4.99). Line totals are the rounded
 * price times the quantity, and fees convert exactly, so every total adds up to what is shown.
 */
class Money
{
    public function __construct(private Currency $currency)
    {
    }

    public function currency(): Currency
    {
        return $this->currency;
    }

    public function isBase(): bool
    {
        return (bool) $this->currency->is_base;
    }

    /** A product price, converted and rounded. */
    public function price(float|int|string|null $base): float
    {
        return $this->currency->convert($base);
    }

    /** A fee or other amount, converted exactly. */
    public function fee(float|int|string|null $base): float
    {
        return $this->currency->convert($base, round: false);
    }

    public function line(float|int|string|null $baseUnitPrice, int|string $quantity): float
    {
        return round($this->price($baseUnitPrice) * (int) $quantity, 2);
    }

    /** A cart's subtotal: the sum of its lines as shown. */
    public function cartTotal(iterable $lines): float
    {
        return round(collect($lines)->sum(fn ($line) => $this->line($line->price, $line->quantity)), 2);
    }

    /** "$4.99" for an amount already in this currency. */
    public function format(float|int|string|null $amount): string
    {
        return $this->currency->format($amount);
    }

    /** "$4.99" for a product price in the base currency. */
    public function show(float|int|string|null $base): string
    {
        return $this->format($this->price($base));
    }

    /** A customer's figure (such as a price filter) back to the base currency, for queries. */
    public function toBase(float|int|string|null $amount): float
    {
        return $this->currency->toBase($amount);
    }

    /** What scripts need to format amounts the same way. */
    public function forScripts(): array
    {
        return [
            'code' => $this->currency->code,
            'symbol' => $this->currency->symbol,
            'whole' => $this->currency->rounding === 'whole',
        ];
    }
}
