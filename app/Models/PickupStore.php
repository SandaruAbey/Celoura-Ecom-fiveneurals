<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PickupStore extends Model
{
    protected $fillable = [
        'name',
        'address',
        'phone',
        'hours',
        'map_url',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function resolvedMapUrl(): ?string
    {
        $raw = trim((string) ($this->map_url ?? ''));
        if ($raw !== '') {
            return $raw;
        }

        $query = trim($this->name . ' ' . $this->address);

        return $query !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query) : null;
    }
}
