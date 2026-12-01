<?php

namespace App\Scraping\Adapters;

use App\Scraping\AbstractTariffScraper;
use App\Scraping\DTO\ScrapedTariff;
use App\Scraping\Exceptions\ScraperException;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Türk Telekom mobil tarife adapter'ı — CANLI veri.
 *
 * Turkcell/Vodafone'un aksine TT sitesi klasik (jQuery/Bootstrap) ve tarifeleri
 * doğrudan HTML'de server-render eder. Bu yüzden veriyi DomCrawler ile sayfadaki
 * ".card.v2" tarife kartlarından okuruz:
 *   - input[name=cardCheck] value  → paket id (eşleştirme)
 *   - h4                           → tarife ailesi adı
 *   - .card-recipe strong          → internet ("50GB + ...", "SINIRSIZ", "1 GB")
 *   - .card-minute > div[0..1]     → dakika ve SMS
 *   - .first-price                 → aylık ücret
 *
 * Kaynak: config('scraping.turk_telekom.api_url') tanımlıysa o, yoksa
 * config('scraping.turk_telekom.source_url') sayfası ayrıştırılır.
 */
class TurkTelekomScraper extends AbstractTariffScraper
{
    public function operatorSlug(): string
    {
        return 'turk-telekom';
    }

    public function adapterName(): string
    {
        return 'turk_telekom';
    }

    /** Bir tarife sayfasında en fazla bu kadar sayfalama olabilir (güvenlik sınırı). */
    private const MAX_PAGES = 30;

    public function fetch(?string $type = null): array
    {
        // Faturalı + faturasız sayfaları ayrı; her biri kendi içinde sayfalı.
        $sources = [
            ['url' => config('scraping.turk_telekom.api_url') ?: config('scraping.turk_telekom.source_url'), 'type' => 'faturali'],
        ];
        if ($prepaid = config('scraping.turk_telekom.prepaid_url')) {
            $sources[] = ['url' => $prepaid, 'type' => 'faturasiz'];
        }

        if ($type !== null) {
            $sources = array_filter($sources, fn ($s) => $s['type'] === $type);
        }

        $tariffs = [];
        $seen = [];

        foreach ($sources as $source) {
            $this->collectPages($source['url'], $source['type'], $tariffs, $seen);
        }

        if ($tariffs === []) {
            throw new ScraperException(
                "[{$this->adapterName()}] Sayfalarda tarife kartı (.card.v2) bulunamadı."
            );
        }

        $this->log('Kartlar bulundu', ['count' => count($tariffs)]);

        return $tariffs;
    }

    /**
     * Bir liste URL'ini tüm sayfalarıyla gezer (?page=N), kartları $tariffs'e ekler.
     * Boş sayfaya ulaşana veya yeni tarife gelmeyene kadar devam eder.
     *
     * @param array<int,ScrapedTariff> $tariffs
     * @param array<string,bool> $seen
     */
    private function collectPages(string $base, string $type, array &$tariffs, array &$seen): void
    {
        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $url = $base . (str_contains($base, '?') ? '&' : '?') . 'page=' . $page;
            $cards = $this->crawlHtml($url)->filter('.card.v2');

            if ($cards->count() === 0) {
                break; // sayfa kalmadı
            }

            $newOnPage = 0;
            $cards->each(function (Crawler $card) use (&$tariffs, &$seen, &$newOnPage, $base, $type) {
                $mapped = $this->mapCard($card, $base, $type);
                if ($mapped && ! isset($seen[$mapped->externalId])) {
                    $seen[$mapped->externalId] = true;
                    $tariffs[] = $mapped;
                    $newOnPage++;
                }
            });

            // Aralık dışı sayfa 1'i tekrar döndürürse (yeni id yok) sonsuz döngüyü önle
            if ($newOnPage === 0) {
                break;
            }
        }
    }

    /**
     * Bir .card.v2 tarife kartını ScrapedTariff'e çevirir.
     */
    private function mapCard(Crawler $card, ?string $sourceUrl, string $type = 'faturali'): ?ScrapedTariff
    {
        $family = $this->textOf($card, 'h4');
        $recipe = $this->textOf($card, '.card-recipe strong');
        $priceText = $this->textOf($card, '.first-price');
        // .first-price hem ücreti hem dönemi içerir ("300TL90 Günlük"); yalnızca
        // "TL"den önceki tutarı al — yoksa süre rakamları fiyata karışır.
        $price = preg_match('/([\d.,]+)\s*TL/iu', $priceText, $pm)
            ? $this->parsePrice($pm[1])
            : null;
        $id = $this->attrOf($card, 'input[name=cardCheck]', 'value');

        // "450TL'den başlayan fiyatlar" gibi somut fiyatı olmayan vitrin kartlarını atla.
        if ($price === null || ($family === '' && $recipe === '') || stripos($priceText, 'başlayan') !== false) {
            return null;
        }

        // Ön ödemeli paketler dönem bazlı fiyatlanır (28/90/360 günlük veya "3 Ay").
        // Faturalı tarifelerle adil kıyas için fiyatı aylığa indir. Faturalı kartlar
        // "Aylık" yazar (dönem=1), bu yüzden onlarda fiyat değişmez.
        $months = $this->periodMonths($priceText, $recipe);
        if ($months > 1) {
            $price = round($price / $months, 2);
        }

        // Dakika ve SMS (card-minute içindeki iki div)
        $minutes = $card->filter('.card-minute div')->each(fn (Crawler $d) => trim($d->text()));
        $voiceText = $minutes[0] ?? '';
        $smsText = $minutes[1] ?? '';

        // İnternet: önce GB sayısını doğrudan çek; yoksa ve metin "sınırsız" ise
        // internet sınırsızdır. Dikkat: "50GB + Sınırsız Sosyal Medya" gibi metinde
        // "sınırsız" sosyal medyayı kasteder — GB sayısı varsa internet sınırsız DEĞİL.
        // (Bu yüzden AbstractTariffScraper::parseGb kullanılmaz; o, metinde "sınırsız"
        // geçtiğinde GB'yi okumadan null döner.)
        $gb = preg_match('/([\d.,]+)\s*GB/iu', $recipe, $gm)
            ? $this->parsePrice($gm[1])
            : null;
        $unlimitedData = $gb === null && $this->isUnlimitedText($recipe);

        $name = $this->buildName($family, $gb, $unlimitedData);

        return new ScrapedTariff(
            externalId: 'tt-' . ($id ?: md5($name)),
            name: $name,
            type: $type,

            monthlyPrice: $price,
            campaignPrice: null,
            campaignMonths: null,

            internetGb: $gb,
            isUnlimitedData: $unlimitedData,

            voiceMinutes: $this->isUnlimitedText($voiceText) ? null
                : ($voiceText !== '' ? (int) preg_replace('/\D/', '', $voiceText) : null),
            isUnlimitedVoice: $this->isUnlimitedText($voiceText),

            smsCount: $this->isUnlimitedText($smsText) ? null
                : ($smsText !== '' ? (int) preg_replace('/\D/', '', $smsText) : null),
            isUnlimitedSms: $this->isUnlimitedText($smsText),

            has5g: stripos($family . ' ' . $recipe, '5g') !== false,
            hasCommitment: false,
            commitmentMonths: null,

            sourceUrl: $sourceUrl,
            affiliateUrl: $sourceUrl,

            raw: [
                'id' => $id,
                'family' => $family,
                'recipe' => $recipe,
                'voice' => $voiceText,
                'sms' => $smsText,
                'price' => $this->textOf($card, '.first-price'),
            ],
        );
    }

    /**
     * Aile adı + internet kotasından okunaklı, ayırt edici bir tarife adı kurar.
     * Örn: "Yeni Nesil Prime Tarifeleri" + 50 → "Yeni Nesil Prime 50 GB".
     */
    private function buildName(string $family, ?float $gb, bool $unlimited): string
    {
        $base = trim(preg_replace('/\s*Tarifeler[i]?\s*$/u', '', $family));
        $quota = $unlimited ? 'Sınırsız' : ($gb !== null ? rtrim(rtrim(number_format($gb, 2, '.', ''), '0'), '.') . ' GB' : '');

        return trim($base . ' ' . $quota) ?: ($family ?: 'Türk Telekom Tarife');
    }

    /**
     * Paketin geçerlilik süresini AY olarak çıkarır. Önce "3 Ay" gibi açık ay
     * ifadesine, yoksa "90 Günlük" gibi gün ifadesine (gün/30) bakar; hiçbiri
     * yoksa 1 ay kabul eder ("28 Günlük" ≈ aylık, "Aylık" → 1).
     */
    private function periodMonths(string $priceText, string $recipe): int
    {
        $haystack = $recipe . ' ' . $priceText;

        if (preg_match('/(\d+)\s*Ay/iu', $haystack, $m)) {
            return max(1, (int) $m[1]);
        }

        if (preg_match('/(\d+)\s*Gün/iu', $priceText, $m)) {
            return max(1, (int) round((int) $m[1] / 30));
        }

        return 1;
    }

    /** Bir alt seçicinin metnini güvenle döndürür (yoksa boş string). */
    private function textOf(Crawler $card, string $selector): string
    {
        $node = $card->filter($selector);

        return $node->count() ? trim(preg_replace('/\s+/u', ' ', $node->first()->text())) : '';
    }

    /** Bir alt seçicinin attribute'unu güvenle döndürür (yoksa null). */
    private function attrOf(Crawler $card, string $selector, string $attr): ?string
    {
        $node = $card->filter($selector);

        return $node->count() ? $node->first()->attr($attr) : null;
    }
}
