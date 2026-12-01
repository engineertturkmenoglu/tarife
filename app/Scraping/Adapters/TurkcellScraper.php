<?php

namespace App\Scraping\Adapters;

use App\Scraping\AbstractTariffScraper;
use App\Scraping\DTO\ScrapedTariff;
use App\Scraping\Exceptions\ScraperException;
use Illuminate\Support\Arr;

/**
 * Turkcell mobil tarife adapter'ı — CANLI veri.
 *
 * Turkcell'in paket sayfası bir Next.js uygulaması; tarife listesi sayfaya
 * gömülü <script id="__NEXT_DATA__"> JSON'unda server-render edilmiş gelir.
 * Bu yüzden gizli API'ye veya headless tarayıcıya gerek yok: sayfayı indirip
 * gömülü state'ten paketleri okuruz.
 *
 * Kaynak: config('scraping.turkcell.api_url') tanımlıysa o, yoksa
 * config('scraping.turkcell.source_url') sayfası ayrıştırılır.
 */
class TurkcellScraper extends AbstractTariffScraper
{
    public function operatorSlug(): string
    {
        return 'turkcell';
    }

    public function adapterName(): string
    {
        return 'turkcell';
    }

    public function fetch(?string $type = null): array
    {
        // Faturalı (postpaid) ve faturasız (hazır kart) sayfaları ayrı URL'lerde.
        // Tip verilirse yalnızca ilgili sayfayı çekeriz; tip yine de paket
        // verisindeki paymentType alanından kesinleştirilir.
        $urls = array_filter([
            'faturali' => config('scraping.turkcell.api_url') ?: config('scraping.turkcell.source_url'),
            'faturasiz' => config('scraping.turkcell.prepaid_url'),
        ]);

        if ($type !== null) {
            $urls = array_intersect_key($urls, [$type => true]);
        }

        $sourceUrl = config('scraping.turkcell.source_url');
        $tariffs = [];

        foreach ($urls as $url) {
            $next = $this->extractNextData($this->fetchBody($url));

            foreach ($this->locatePackages($next) as $pkg) {
                $mapped = $this->mapPackage($pkg, $sourceUrl);
                if ($mapped) {
                    $tariffs[] = $mapped;
                }
            }
        }

        $this->log('Paketler bulundu', ['count' => count($tariffs)]);

        return $tariffs;
    }

    /**
     * __NEXT_DATA__ içindeki React Query state'inde tarife listesini bulur.
     * Sorgu indeksine (queries[12]) güvenmek kırılgan olur; bunun yerine
     * "packages" dizisi taşıyan ilk sorguyu arar.
     *
     * @param array<string,mixed> $next
     * @return array<int,array<string,mixed>>
     */
    private function locatePackages(array $next): array
    {
        $queries = Arr::get($next, 'props.pageProps.dehydratedState.queries', []);

        foreach ($queries as $query) {
            $packages = Arr::get($query, 'state.data.packages');

            if (is_array($packages) && $packages !== []) {
                return $packages;
            }
        }

        throw new ScraperException(
            "[{$this->adapterName()}] Sayfada tarife listesi (packages) bulunamadı."
        );
    }

    /**
     * Bir Turkcell paket objesini ScrapedTariff'e çevirir.
     */
    private function mapPackage(array $pkg, ?string $fallbackUrl): ?ScrapedTariff
    {
        $title = trim((string) ($pkg['title'] ?? ''));
        $price = $pkg['price']['amountDouble'] ?? null;

        // Fiyatı veya adı olmayan satırları (kampanya kartı vb.) atla
        if ($title === '' || $price === null) {
            return null;
        }

        $benefits = $this->benefitMap($pkg['benefits'] ?? []);
        $internet = $benefits['INTERNET'] ?? null;
        $voice = $benefits['VOICE'] ?? null;
        $sms = $benefits['SMS'] ?? null;

        $isYouth = ! empty($pkg['gnc']);
        $url = $pkg['fullUrl'] ?? $fallbackUrl;

        // Kampanyalı/indirimli fiyat (varsa)
        $discount = $pkg['price']['discountPriceDouble'] ?? 0;
        $campaignPrice = ($discount > 0 && $discount < $price) ? (float) $discount : null;

        return new ScrapedTariff(
            externalId: (string) ($pkg['id'] ?? md5($title)),
            name: $title,
            type: ($pkg['paymentType'] ?? 'POSTPAID') === 'PREPAID' ? 'faturasiz' : 'faturali',

            monthlyPrice: (float) $price,
            campaignPrice: $campaignPrice,
            campaignMonths: $campaignPrice ? ($pkg['price']['initialPeriodMonths'] ?? null) : null,

            internetGb: $internet['gb'] ?? null,
            isUnlimitedData: $internet['unlimited'] ?? false,

            voiceMinutes: ($voice && ! $voice['unlimited']) ? $voice['amount'] : null,
            isUnlimitedVoice: $voice['unlimited'] ?? false,
            smsCount: ($sms && ! $sms['unlimited']) ? $sms['amount'] : null,
            isUnlimitedSms: $sms['unlimited'] ?? false,

            has5g: stripos($title, '5G') !== false,
            hasCommitment: false,
            commitmentMonths: null,
            minAge: $isYouth ? 18 : null,
            maxAge: $isYouth ? 29 : null,
            targetAudience: $isYouth ? ['genc', 'ogrenci'] : [],

            sourceUrl: $url,
            affiliateUrl: $url,

            raw: $pkg,
        );
    }

    /**
     * benefits dizisini tip bazlı (INTERNET/VOICE/SMS) çözümlenmiş haritaya çevirir.
     *
     * @param array<int,array<string,mixed>> $benefits
     * @return array<string,array{amount:?int,gb:?float,unlimited:bool}>
     */
    private function benefitMap(array $benefits): array
    {
        $map = [];

        foreach ($benefits as $b) {
            $type = $b['type'] ?? null;
            if (! $type) {
                continue;
            }

            $value = (string) ($b['value'] ?? '');
            $unit = strtoupper((string) ($b['unitValue'] ?? ''));
            $unlimited = $this->isUnlimitedText($value . ' ' . ($b['name'] ?? ''));

            $gb = null;
            if ($type === 'INTERNET' && ! $unlimited) {
                $num = $this->parsePrice($value);
                $gb = ($num !== null && $unit === 'MB') ? round($num / 1024, 2) : $num;
            }

            $map[$type] = [
                'amount' => $unlimited ? null : (int) preg_replace('/\D/', '', $value),
                'gb' => $gb,
                'unlimited' => $unlimited,
            ];
        }

        return $map;
    }
}
