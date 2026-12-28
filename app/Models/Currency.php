<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * A currency customers can shop in. Prices are entered in the base currency and converted with base_per_unit
 * (1 USD = 300 LKR is stored as 300), then tidied by the rounding rule. Read through the cached helpers.
 */
class Currency extends Model
{
    public const ROUNDING = [
        'exact' => 'Exact, to the cent',
        'whole' => 'Whole number',
        'ninety_nine' => 'Ending in .99',
    ];

    /** Loaded once per request. The table is a handful of rows. */
    private static ?Collection $loaded = null;

    protected $fillable = ['code', 'name', 'symbol', 'base_per_unit', 'rounding', 'is_base', 'is_active', 'position', 'rate_updated_at'];

    protected $casts = [
        'base_per_unit' => 'float',
        'is_base' => 'boolean',
        'is_active' => 'boolean',
        'rate_updated_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => static::$loaded = null);
        static::deleted(fn () => static::$loaded = null);
    }

    /**
     * Every currency, in order, read once per request.
     */
    public static function cached(): Collection
    {
        return static::$loaded ??= static::query()->orderByDesc('is_base')->orderBy('position')->orderBy('id')->get();
    }

    public static function flushLoaded(): void
    {
        static::$loaded = null;
    }

    public static function base(): self
    {
        return static::cached()->firstWhere('is_base', true)
            ?? new static(['code' => 'LKR', 'name' => 'Sri Lankan Rupee', 'symbol' => 'Rs', 'base_per_unit' => 1, 'rounding' => 'exact', 'is_base' => true, 'is_active' => true]);
    }

    /**
     * The currencies customers can choose. The base is always one of them.
     */
    public static function offered(): Collection
    {
        return static::cached()->filter(fn (self $currency) => $currency->is_active || $currency->is_base)->values();
    }

    public static function findOffered(?string $code): ?self
    {
        return $code ? static::offered()->firstWhere('code', strtoupper($code)) : null;
    }

    /**
     * A price in this currency, from a base amount. Rounding applies to prices, not to totals,
     * so a cart's total is always the sum of the prices shown.
     */
    public function convert(float|int|string|null $baseAmount, bool $round = true): float
    {
        $amount = (float) $baseAmount;
        if ($this->is_base || $this->base_per_unit <= 0) {
            return round($amount, 2);
        }

        $converted = $amount / $this->base_per_unit;
        if (! $round || $converted <= 0) {
            return round($converted, 2);
        }

        return match ($this->rounding) {
            'whole' => max(1.0, round($converted)),
            // Up to the next .99, so a converted price never drops below the rate: 4.17 and 4.99 both become 4.99.
            'ninety_nine' => ceil($converted + 0.01) - 0.01,
            default => round($converted, 2),
        };
    }

    /**
     * Back to the base currency, for reports.
     */
    public function toBase(float|int|string|null $amount): float
    {
        return round((float) $amount * ($this->is_base ? 1 : $this->base_per_unit), 2);
    }

    /**
     * "Rs 1,250.00" or "$4.99". Whole-number prices drop the cents.
     */
    public function format(float|int|string|null $amount): string
    {
        $amount = (float) $amount;
        $decimals = $this->rounding === 'whole' && floor($amount) == $amount ? 0 : 2;
        $number = number_format(abs($amount), $decimals);
        $gap = preg_match('/^[A-Za-z]/', $this->symbol) ? ' ' : '';

        return ($amount < 0 ? '-' : '').$this->symbol.$gap.$number;
    }

    /**
     * What the customer sees for 1 of this currency: "1 USD = 300.00 LKR".
     */
    public function rateLabel(): string
    {
        return '1 '.$this->code.' = '.number_format($this->base_per_unit, $this->base_per_unit < 10 ? 4 : 2).' '.static::base()->code;
    }
}
