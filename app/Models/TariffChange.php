<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TariffChange extends Model
{
    protected $fillable = [
        'tariff_id', 'field', 'old_value', 'new_value', 'changed_at',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];

    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }
}
