<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tariff extends Model
{
    protected $fillable = [
        'operator_id', 'external_id', 'name', 'slug', 'type',
        'monthly_price', 'campaign_price', 'campaign_months',
        'price_with_commitment', 'price_no_commitment',
        'internet_gb', 'is_unlimited_data',
        'voice_minutes', 'is_unlimited_voice',
        'sms_count', 'is_unlimited_sms',
        'has_5g', 'has_commitment', 'commitment_months',
        'min_age', 'max_age', 'target_audience',
        'price_per_gb', 'effective_price',
        'source_url', 'affiliate_url',
        'is_published', 'is_active', 'last_scraped_at',
    ];

    protected $casts = [
        'monthly_price' => 'decimal:2',
        'campaign_price' => 'decimal:2',
        'price_with_commitment' => 'decimal:2',
        'price_no_commitment' => 'decimal:2',
        'internet_gb' => 'decimal:2',
        'price_per_gb' => 'decimal:2',
        'effective_price' => 'decimal:2',
        'is_unlimited_data' => 'boolean',
        'is_unlimited_voice' => 'boolean',
        'is_unlimited_sms' => 'boolean',
        'has_5g' => 'boolean',
        'has_commitment' => 'boolean',
        'is_published' => 'boolean',
        'is_active' => 'boolean',
        'target_audience' => 'array',
        'last_scraped_at' => 'datetime',
    ];

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(TariffChange::class);
    }

    /**
     * Yalnızca yayında ve aktif tarifeler (kullanıcıya gösterilenler).
     */
    public function scopeVisible($query)
    {
        return $query->where('is_published', true)->where('is_active', true);
    }

    /**
     * Operatör aynı tarife için hem taahhütlü hem taahhütsüz fiyat veriyor mu?
     */
    public function hasCommitmentPair(): bool
    {
        return $this->price_with_commitment !== null
            && $this->price_no_commitment !== null
            && (float) $this->price_with_commitment !== (float) $this->price_no_commitment;
    }

    /**
     * Fiyatın arayüzde nasıl gösterileceğine dair tek karar noktası. Tüm
     * görünümler (kart, detay, mobil) bunu kullanır; biçimlendirme (₺, ondalık)
     * görünüme bırakılır, burada yalnızca ham sayılar ve mod döner.
     *
     * mode:
     *   'dual'     → taahhütlü + taahhütsüz fiyat birlikte (ör. Vodafone)
     *   'campaign' → süreli intro indirimi ("ilk N ay")
     *   'single'   → tek fiyat
     *
     * @return array{mode:string,primary:float,strike:?float,no_commitment:?float,months:?int}
     */
    public function priceDisplay(): array
    {
        if ($this->hasCommitmentPair()) {
            return [
                'mode' => 'dual',
                'primary' => (float) $this->price_with_commitment,  // taahhütlü (öne çıkan)
                'no_commitment' => (float) $this->price_no_commitment,
                'strike' => null,
                'months' => $this->commitment_months,
            ];
        }

        if ($this->campaign_price !== null) {
            return [
                'mode' => 'campaign',
                'primary' => (float) $this->campaign_price,
                'strike' => (float) $this->monthly_price,
                'no_commitment' => null,
                'months' => $this->campaign_months,
            ];
        }

        return [
            'mode' => 'single',
            'primary' => (float) $this->monthly_price,
            'strike' => null,
            'no_commitment' => null,
            'months' => null,
        ];
    }
}
