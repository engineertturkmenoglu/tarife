<?php

namespace App\Scraping;

use App\Scraping\DTO\ScrapedTariff;

/**
 * Çekilen ScrapedTariff'i `tariffs` tablosuna yazılacak normalize alan dizisine
 * çevirir. Sıralama motorunun ihtiyaç duyduğu türetilmiş metrikleri burada
 * hesaplarız (₺/GB ve effective_price) — böylece sıralama anında DB'de hazır olur.
 */
class TariffNormalizer
{
    /**
     * @return array<string,mixed>  tariffs tablosu alanları (operator_id hariç)
     */
    public function normalize(ScrapedTariff $t): array
    {
        $effectivePrice = $this->effectivePrice($t);
        $pricePerGb = $this->pricePerGb($effectivePrice, $t);

        return [
            'external_id' => $t->externalId,
            'name' => $t->name,
            'slug' => $this->slug($t),
            'type' => $t->type,

            'monthly_price' => $t->monthlyPrice,
            'campaign_price' => $t->campaignPrice,
            'campaign_months' => $t->campaignMonths,
            'price_with_commitment' => $t->priceWithCommitment,
            'price_no_commitment' => $t->priceNoCommitment,

            'internet_gb' => $t->internetGb,
            'is_unlimited_data' => $t->isUnlimitedData,

            'voice_minutes' => $t->voiceMinutes,
            'is_unlimited_voice' => $t->isUnlimitedVoice,
            'sms_count' => $t->smsCount,
            'is_unlimited_sms' => $t->isUnlimitedSms,

            'has_5g' => $t->has5g,
            'has_commitment' => $t->hasCommitment,
            'commitment_months' => $t->commitmentMonths,
            'min_age' => $t->minAge,
            'max_age' => $t->maxAge,
            'target_audience' => $t->targetAudience,

            'price_per_gb' => $pricePerGb,
            'effective_price' => $effectivePrice,

            'source_url' => $t->sourceUrl,
            'affiliate_url' => $t->affiliateUrl,
        ];
    }

    /**
     * Sıralamada kullanılacak fiyat. Kullanıcının fiilen ödeyebileceği en düşük
     * fiyatı esas alırız: taahhütlü, kampanyalı, taahhütsüz ve normal ücret
     * arasından mevcut (null olmayan) en küçüğü.
     */
    private function effectivePrice(ScrapedTariff $t): ?float
    {
        $candidates = array_filter(
            [$t->priceWithCommitment, $t->campaignPrice, $t->monthlyPrice, $t->priceNoCommitment],
            fn ($v) => $v !== null,
        );

        return $candidates === [] ? null : min($candidates);
    }

    /**
     * ₺/GB — en adil kıyas metriği. Sınırsız internette bölme yapılamayacağı için
     * null bırakılır; sıralama motoru sınırsızları ayrı ele alır.
     */
    private function pricePerGb(?float $price, ScrapedTariff $t): ?float
    {
        if ($price === null || $t->isUnlimitedData || ! $t->internetGb || $t->internetGb <= 0) {
            return null;
        }

        return round($price / $t->internetGb, 2);
    }

    private function slug(ScrapedTariff $t): string
    {
        return \Illuminate\Support\Str::slug($t->name . '-' . $t->externalId);
    }
}
