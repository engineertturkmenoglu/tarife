<?php

namespace App\Scraping\DTO;

/**
 * Bir operatörden çekilen TEK tarifenin ham/yarı-işlenmiş hâli.
 *
 * Adapter'lar her operatörün kendine özgü verisini bu standart kaba doldurur;
 * normalize ve importer katmanları sadece bu yapıyı tanır. Böylece yeni bir
 * operatör eklemek = yeni bir adapter yazıp bu DTO'yu doldurmak demektir.
 */
class ScrapedTariff
{
    public function __construct(
        public string $externalId,          // operatörün kendi tarife id'si (eşleştirme için zorunlu)
        public string $name,
        public string $type = 'faturali',   // faturali | faturasiz

        // Fiyat (₺)
        public ?float $monthlyPrice = null,     // normal/standart aylık ücret
        public ?float $campaignPrice = null,    // süreli indirimli (intro) ücret
        public ?int $campaignMonths = null,     // kampanya kaç ay geçerli

        // Taahhütlü / taahhütsüz fiyat çifti — yalnızca operatör ikisini de
        // sunduğunda dolar (ör. Vodafone). Tek fiyatlı operatörlerde null kalır.
        public ?float $priceWithCommitment = null,  // taahhütlü (düşük) ücret
        public ?float $priceNoCommitment = null,    // taahhütsüz (yüksek) ücret

        // İnternet
        public ?float $internetGb = null,
        public bool $isUnlimitedData = false,

        // Konuşma / SMS
        public ?int $voiceMinutes = null,
        public bool $isUnlimitedVoice = false,
        public ?int $smsCount = null,
        public bool $isUnlimitedSms = false,

        // Özellikler
        public bool $has5g = false,
        public bool $hasCommitment = false,
        public ?int $commitmentMonths = null,
        public ?int $minAge = null,
        public ?int $maxAge = null,
        public array $targetAudience = [],   // ["ogrenci","genc"]

        // Kaynak
        public ?string $sourceUrl = null,
        public ?string $affiliateUrl = null,

        // Adapter'ın yakaladığı, henüz alana oturmamış ham veri (denetim/izleme için)
        public array $raw = [],
    ) {}

    /**
     * Değişiklik tespiti için içeriğin parmak izi.
     * Yalnızca anlamlı alanlar hash'lenir; scraped_at gibi her seferinde değişen
     * alanlar dışarıda bırakılır ki sahte "değişti" sinyali üretmesin.
     */
    public function fingerprint(): string
    {
        return hash('sha256', json_encode([
            $this->externalId, $this->name, $this->type,
            $this->monthlyPrice, $this->campaignPrice, $this->campaignMonths,
            $this->priceWithCommitment, $this->priceNoCommitment,
            $this->internetGb, $this->isUnlimitedData,
            $this->voiceMinutes, $this->isUnlimitedVoice,
            $this->smsCount, $this->isUnlimitedSms,
            $this->has5g, $this->hasCommitment, $this->commitmentMonths,
            $this->minAge, $this->maxAge, $this->targetAudience,
        ]));
    }

    /** raw_tariffs.payload'a yazılacak tam temsil. */
    public function toPayload(): array
    {
        return [
            'external_id' => $this->externalId,
            'name' => $this->name,
            'type' => $this->type,
            'monthly_price' => $this->monthlyPrice,
            'campaign_price' => $this->campaignPrice,
            'campaign_months' => $this->campaignMonths,
            'price_with_commitment' => $this->priceWithCommitment,
            'price_no_commitment' => $this->priceNoCommitment,
            'internet_gb' => $this->internetGb,
            'is_unlimited_data' => $this->isUnlimitedData,
            'voice_minutes' => $this->voiceMinutes,
            'is_unlimited_voice' => $this->isUnlimitedVoice,
            'sms_count' => $this->smsCount,
            'is_unlimited_sms' => $this->isUnlimitedSms,
            'has_5g' => $this->has5g,
            'has_commitment' => $this->hasCommitment,
            'commitment_months' => $this->commitmentMonths,
            'min_age' => $this->minAge,
            'max_age' => $this->maxAge,
            'target_audience' => $this->targetAudience,
            'source_url' => $this->sourceUrl,
            'affiliate_url' => $this->affiliateUrl,
            'raw' => $this->raw,
        ];
    }
}
