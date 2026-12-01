<?php

namespace App\Scraping\Adapters;

use App\Scraping\AbstractTariffScraper;
use App\Scraping\DTO\ScrapedTariff;

/**
 * Vodafone mobil tarife adapter'ı — CANLI veri.
 *
 * Vodafone'un paket sayfası bir Next.js App Router uygulaması; tarife verisi
 * sayfaya akış halinde gömülen RSC payload'ında (self.__next_f) gelir. Veri,
 * bölümlere ayrılmış "tariffs" dizisidir; her bölümün altında "plans" bulunur.
 *
 * Kaynak: config('scraping.vodafone.api_url') tanımlıysa o, yoksa
 * config('scraping.vodafone.source_url') sayfası ayrıştırılır.
 */
class VodafoneScraper extends AbstractTariffScraper
{
    public function operatorSlug(): string
    {
        return 'vodafone';
    }

    public function adapterName(): string
    {
        return 'vodafone';
    }

    public function fetch(?string $type = null): array
    {
        // Faturalı (postpaid) ve faturasız (prepaid) sayfaları; Vodafone veri
        // yapısında net bir tip alanı olmadığından tipi kaynak URL'e göre veririz.
        $sources = [
            ['url' => config('scraping.vodafone.api_url') ?: config('scraping.vodafone.source_url'), 'type' => 'faturali'],
        ];
        if ($prepaid = config('scraping.vodafone.prepaid_url')) {
            $sources[] = ['url' => $prepaid, 'type' => 'faturasiz'];
        }

        if ($type !== null) {
            $sources = array_filter($sources, fn ($s) => $s['type'] === $type);
        }

        $tariffs = [];

        foreach ($sources as $source) {
            $flight = $this->extractNextFlight($this->fetchBody($source['url']));
            $sections = $this->extractJsonByKey($flight, 'tariffs');

            foreach ($sections as $section) {
                foreach ($section['plans'] ?? [] as $plan) {
                    if (! empty($plan['hidden'])) {
                        continue; // gizli/pasif planları atla
                    }

                    $mapped = $this->mapPlan($plan, $source['url'], $source['type']);
                    if ($mapped) {
                        $tariffs[] = $mapped;
                    }
                }
            }
        }

        $this->log('Planlar bulundu', ['count' => count($tariffs)]);

        return $tariffs;
    }

    /**
     * Bir Vodafone plan objesini ScrapedTariff'e çevirir.
     */
    private function mapPlan(array $plan, ?string $fallbackUrl, string $type = 'faturali'): ?ScrapedTariff
    {
        $name = trim(preg_replace('/\s+/u', ' ', (string) ($plan['name'] ?? '')));
        $base = $this->parsePrice($plan['price']['value']['base'] ?? null);

        if ($name === '' || $base === null) {
            return null;
        }

        // Vodafone aynı tarifeye iki fiyat verir: base = taahhütsüz (yüksek),
        // discounted = taahhütlü (düşük). summaryPriceInfo örneği:
        // "12 ay boyunca 900₺/ay Taahhütsüz fiyat 2780₺/ay".
        $discounted = $this->parsePrice($plan['price']['value']['discounted'] ?? null);
        $hasPair = $discounted !== null && $discounted > 0 && $discounted < $base;

        $priceWithCommitment = $hasPair ? $discounted : null;  // taahhütlü
        $priceNoCommitment = $hasPair ? $base : null;          // taahhütsüz

        $commitmentText = (string) ($plan['price']['commitmentText'] ?? '');
        $summary = (string) ($plan['price']['summaryPriceInfo'] ?? '');
        $hasCommitment = $hasPair && $commitmentText !== '';
        $months = $this->firstInt($commitmentText) ?? $this->firstInt($summary);

        // İnternet / ses / SMS
        [$gb, $unlimitedData] = $this->quota($plan['data'] ?? []);
        [$voice, $unlimitedVoice] = $this->quota($plan['voice'] ?? []);
        [$sms, $unlimitedSms] = $this->quota($plan['sms'] ?? []);

        // Gençlik / öğrenci tarifesi tespiti
        $isYouth = ! empty($plan['isFreezone'])
            || stripos($name, 'genç') !== false
            || stripos($name, 'genc') !== false
            || stripos($name, 'ilk hattım') !== false;

        return new ScrapedTariff(
            externalId: 'vf-' . ($plan['id'] ?? md5($name)),
            name: $name,
            type: $type,

            monthlyPrice: $base,
            campaignPrice: null,
            campaignMonths: null,
            priceWithCommitment: $priceWithCommitment,
            priceNoCommitment: $priceNoCommitment,

            internetGb: $unlimitedData ? null : $gb,
            isUnlimitedData: $unlimitedData,

            voiceMinutes: $unlimitedVoice ? null : ($voice !== null ? (int) $voice : null),
            isUnlimitedVoice: $unlimitedVoice,
            smsCount: $unlimitedSms ? null : ($sms !== null ? (int) $sms : null),
            isUnlimitedSms: $unlimitedSms,

            has5g: stripos($name, '5g') !== false,
            hasCommitment: $hasCommitment,
            commitmentMonths: $hasCommitment ? $months : null,
            minAge: $isYouth ? 18 : null,
            maxAge: $isYouth ? 25 : null,
            targetAudience: $isYouth ? ['genc', 'ogrenci'] : [],

            sourceUrl: $fallbackUrl,
            affiliateUrl: $fallbackUrl,

            raw: $plan,
        );
    }

    /**
     * {value, unit} kotasını [sayısal değer, sınırsız mı] olarak çözer.
     * unit "GB" ise değer GB, "MB" ise GB'a çevrilir; "SINIRSIZ" geçen birim
     * sınırsız sayılır.
     *
     * @return array{0: ?float, 1: bool}
     */
    private function quota(array $q): array
    {
        $value = (string) ($q['value'] ?? '');
        $unit = strtoupper((string) ($q['unit'] ?? ''));

        if ($this->isUnlimitedText($unit . ' ' . $value)) {
            return [null, true];
        }

        $num = $this->parsePrice($value);
        if ($num !== null && $unit === 'MB') {
            $num = round($num / 1024, 2);
        }

        return [$num, false];
    }

    /** Metindeki ilk tam sayıyı döndürür (ör. "12 fatura dönemi" → 12). */
    private function firstInt(string $text): ?int
    {
        return preg_match('/\d+/', $text, $m) ? (int) $m[0] : null;
    }
}
