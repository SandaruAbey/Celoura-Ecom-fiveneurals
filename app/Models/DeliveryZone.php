<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A place the store delivers to: a list of countries, or everywhere else. Each has its own delivery options.
 */
class DeliveryZone extends Model
{
    protected $fillable = ['name', 'countries', 'is_rest_of_world', 'position'];

    protected $casts = ['countries' => 'array', 'is_rest_of_world' => 'boolean'];

    public function options()
    {
        return $this->hasMany(DeliveryOption::class)->orderBy('price')->orderBy('id');
    }

    /**
     * The zone for a country: the one that lists it, or else the one for everywhere else.
     */
    public static function forCountry(?string $country): ?self
    {
        $zones = static::orderBy('position')->orderBy('id')->get();
        $country = strtoupper((string) $country);

        return $zones->first(fn (self $zone) => in_array($country, $zone->countries ?? [], true))
            ?? $zones->firstWhere('is_rest_of_world', true);
    }

    /** "Sri Lanka", "Australia, New Zealand", or "Every other country". */
    public function countryNames(): string
    {
        if ($this->is_rest_of_world) {
            return 'Every country not in another zone';
        }

        $names = config('shop.countries');

        return collect($this->countries)->map(fn ($code) => $names[$code] ?? $code)->join(', ') ?: 'No countries yet';
    }
}
