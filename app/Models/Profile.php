<?php

namespace App\Models;

use App\Onboarding\OnboardingProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kullanıcının onboarding profili (kullanıcı başına tek satır, upsert).
 *
 * İstatistik / reklam hedefleme / affiliate anlaşma verisinin kaynağı budur.
 */
class Profile extends Model
{
    protected $fillable = [
        'user_id', 'intent', 'current_operator', 'current_payment',
        'switch_reason', 'line_for', 'type', 'usage_data', 'budget_max',
        'flags', 'completed_at',
    ];

    protected $casts = [
        'current_payment' => 'integer',
        'budget_max' => 'integer',
        'flags' => 'array',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Onboarding profilini kullanıcıya bağlı kalıcı kayda işler (upsert).
     */
    public static function syncFromOnboarding(int $userId, OnboardingProfile $profile): self
    {
        return self::updateOrCreate(
            ['user_id' => $userId],
            [
                'intent' => $profile->intent,
                'current_operator' => $profile->currentOperator,
                'current_payment' => $profile->currentPayment,
                'switch_reason' => $profile->switchReason,
                'line_for' => $profile->lineFor,
                'type' => $profile->type,
                'usage_data' => $profile->usageData,
                'budget_max' => $profile->budgetMax,
                'flags' => $profile->flags,
                'completed_at' => now(),
            ],
        );
    }

    /** Kalıcı kaydı tekrar OnboardingProfile DTO'suna çevirir (eşleştirme/gösterim için). */
    public function toOnboarding(): OnboardingProfile
    {
        return OnboardingProfile::fromArray([
            'intent' => $this->intent,
            'current_operator' => $this->current_operator,
            'current_payment' => $this->current_payment,
            'switch_reason' => $this->switch_reason,
            'line_for' => $this->line_for,
            'type' => $this->type,
            'usage_data' => $this->usage_data,
            'budget_max' => $this->budget_max,
            'flags' => $this->flags ?? [],
        ]);
    }
}
