<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Operator extends Model
{
    protected $fillable = [
        'name', 'slug', 'type', 'logo_path',
        'website_url', 'affiliate_base_url', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function tariffs(): HasMany
    {
        return $this->hasMany(Tariff::class);
    }

    public function rawTariffs(): HasMany
    {
        return $this->hasMany(RawTariff::class);
    }
}
