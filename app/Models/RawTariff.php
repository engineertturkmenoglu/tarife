<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RawTariff extends Model
{
    protected $fillable = [
        'operator_id', 'adapter', 'external_id',
        'payload', 'hash', 'processed', 'scraped_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'processed' => 'boolean',
        'scraped_at' => 'datetime',
    ];

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}
