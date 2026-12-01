<?php

namespace App\Scraping;

use App\Scraping\Contracts\TariffScraper;
use App\Scraping\DTO\ScrapedTariff;
use App\Scraping\Exceptions\ScraperException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Panther\Client as PantherClient;
use Throwable;

/**
 * Tüm operatör adapter'larının türeyeceği taban.
 *
 * Planladığımız 3 katmanlı çekme stratejisini somutlaştırır:
 *   A) httpJson()  — operatörün gizli JSON API'si (en stabil, birincil yöntem)
 *   B) crawlHtml() — render edilmiş HTML'i DomCrawler ile ayrıştırma
 *   C) browse()    — JS ile yüklenen sayfalar için headless Chrome (Panther)
 *
 * Ayrıca Türkçe biçimli "199,90 TL" / "20 GB" gibi metinleri sayıya çeviren
 * yardımcılar burada toplanır ki her adapter aynı işi tekrar yazmasın.
 */
abstract class AbstractTariffScraper implements TariffScraper
{
    /** Bot korumalarına takılmamak için gerçekçi bir tarayıcı kimliği. */
    protected string $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) '
        . 'AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36';

    protected int $timeout = 30;

    public function adapterName(): string
    {
        return $this->operatorSlug();
    }

    // ---------------------------------------------------------------------
    // A) Gizli JSON API — birincil yöntem
    // ---------------------------------------------------------------------

    /**
     * Operatörün iç JSON API'sinden veri çeker. En sağlam yöntem budur.
     */
    protected function httpJson(string $url, array $query = [], array $headers = []): array
    {
        try {
            $response = Http::withHeaders(array_merge([
                'User-Agent' => $this->userAgent,
                'Accept' => 'application/json',
            ], $headers))
                ->timeout($this->timeout)
                ->retry(2, 500)
                ->get($url, $query);

            if ($response->failed()) {
                throw new ScraperException(
                    "[{$this->adapterName()}] JSON API {$response->status()} döndü: {$url}"
                );
            }

            return $response->json() ?? [];
        } catch (ScraperException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ScraperException(
                "[{$this->adapterName()}] JSON çekme hatası: {$e->getMessage()}", 0, $e
            );
        }
    }

    // ---------------------------------------------------------------------
    // B) HTML ayrıştırma — API yoksa
    // ---------------------------------------------------------------------

    /** Düz HTML'i indirip DomCrawler döndürür (JS render edilmez). */
    protected function crawlHtml(string $url): Crawler
    {
        return new Crawler($this->fetchBody($url));
    }

    /**
     * Bir URL'in ham gövdesini (HTML/metin) döndürür. Gerçek tarayıcı
     * başlıklarıyla gider; gzip/deflate yanıtları otomatik açılır.
     */
    protected function fetchBody(string $url): string
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => $this->userAgent,
                'Accept' => 'text/html,application/xhtml+xml',
                'Accept-Language' => 'tr-TR,tr;q=0.9',
                'Accept-Encoding' => 'gzip, deflate',
            ])
                ->timeout($this->timeout)
                ->retry(2, 500)
                ->get($url);

            if ($response->failed()) {
                throw new ScraperException(
                    "[{$this->adapterName()}] HTML {$response->status()} döndü: {$url}"
                );
            }

            return $response->body();
        } catch (ScraperException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ScraperException(
                "[{$this->adapterName()}] HTML çekme hatası: {$e->getMessage()}", 0, $e
            );
        }
    }

    /**
     * Next.js sayfalarındaki gömülü <script id="__NEXT_DATA__"> JSON'unu
     * çıkarır. Türk operatörlerinin siteleri (Turkcell vb.) Next.js ile
     * server-render edildiği için tarife verisi bu blokta hazır gelir —
     * headless tarayıcıya gerek kalmaz.
     *
     * @return array<string,mixed>
     */
    protected function extractNextData(string $html): array
    {
        if (! preg_match('#<script id="__NEXT_DATA__"[^>]*>(.*?)</script>#s', $html, $m)) {
            throw new ScraperException(
                "[{$this->adapterName()}] __NEXT_DATA__ bulunamadı (sayfa yapısı değişmiş olabilir)."
            );
        }

        $data = json_decode($m[1], true);

        if (! is_array($data)) {
            throw new ScraperException("[{$this->adapterName()}] __NEXT_DATA__ geçersiz JSON.");
        }

        return $data;
    }

    /**
     * Next.js App Router (RSC) sayfalarında veri, akış halinde
     * <script>self.__next_f.push([1,"...parça..."])</script> çağrılarıyla gelir.
     * Bu metod tüm parçaları sırayla birleştirip tek bir "flight" metni döndürür;
     * tarife JSON'u bu metnin içinde gömülüdür (bkz. extractJsonByKey).
     */
    protected function extractNextFlight(string $html): string
    {
        if (! preg_match_all('#self\.__next_f\.push\((\[.*?\])\)#s', $html, $m)) {
            throw new ScraperException(
                "[{$this->adapterName()}] __next_f akışı bulunamadı (sayfa yapısı değişmiş olabilir)."
            );
        }

        $buffer = '';
        foreach ($m[1] as $chunk) {
            $arr = json_decode($chunk, true);
            if (is_array($arr) && isset($arr[1]) && is_string($arr[1])) {
                $buffer .= $arr[1];
            }
        }

        return $buffer;
    }

    /**
     * Bir metin bloğunda "$key": ile başlayan JSON değerini (dizi veya obje)
     * parantez dengeleyerek çıkarır ve decode eder. String içindeki parantezler
     * atlanır. RSC'nin "$undefined" literali null'a çevrilir.
     *
     * @return array<mixed>
     */
    protected function extractJsonByKey(string $blob, string $key): array
    {
        $needle = '"' . $key . '":';
        $at = strpos($blob, $needle);

        if ($at === false) {
            throw new ScraperException("[{$this->adapterName()}] '{$key}' anahtarı bulunamadı.");
        }

        $start = $at + strlen($needle);
        $open = $blob[$start] ?? '';
        $close = $open === '[' ? ']' : ($open === '{' ? '}' : '');

        if ($close === '') {
            throw new ScraperException("[{$this->adapterName()}] '{$key}' bir JSON dizisi/objesi değil.");
        }

        $depth = 0;
        $inStr = false;
        $esc = false;
        $len = strlen($blob);
        $end = $start;

        for ($i = $start; $i < $len; $i++) {
            $c = $blob[$i];

            if ($inStr) {
                if ($esc) {
                    $esc = false;
                } elseif ($c === '\\') {
                    $esc = true;
                } elseif ($c === '"') {
                    $inStr = false;
                }
                continue;
            }

            if ($c === '"') {
                $inStr = true;
            } elseif ($c === $open) {
                $depth++;
            } elseif ($c === $close) {
                $depth--;
                if ($depth === 0) {
                    $end = $i + 1;
                    break;
                }
            }
        }

        $json = str_replace('"$undefined"', 'null', substr($blob, $start, $end - $start));
        $decoded = json_decode($json, true);

        if (! is_array($decoded)) {
            throw new ScraperException("[{$this->adapterName()}] '{$key}' JSON çözümlenemedi.");
        }

        return $decoded;
    }

    // ---------------------------------------------------------------------
    // C) Headless Chrome (Panther) — JS ile yüklenen sayfalar
    // ---------------------------------------------------------------------

    /**
     * Gerçek tarayıcı açar, sayfayı JS dahil render eder ve callback'e
     * Panther Client verir. Yavaş ve pahalıdır; yalnızca A ve B yetmezse kullan.
     *
     * Chrome, Docker'da remote WebDriver olarak çalışır (PANTHER_CHROME_DRIVER
     * yerine selenium/chrome container'ına bağlanırız).
     *
     * @template T
     * @param callable(PantherClient): T $callback
     * @return T
     */
    protected function browse(string $url, callable $callback): mixed
    {
        $client = null;
        try {
            $seleniumUrl = config('scraping.selenium_url'); // ör. http://chrome:4444/wd/hub

            $client = $seleniumUrl
                ? PantherClient::createSeleniumClient($seleniumUrl)
                : PantherClient::createChromeClient();

            $client->request('GET', $url);

            return $callback($client);
        } catch (Throwable $e) {
            throw new ScraperException(
                "[{$this->adapterName()}] Headless tarama hatası: {$e->getMessage()}", 0, $e
            );
        } finally {
            $client?->quit();
        }
    }

    // ---------------------------------------------------------------------
    // Ortak satır yükleme / eşleme (adapter'lar buradan faydalanır)
    // ---------------------------------------------------------------------

    /**
     * Operatör ham satırlarını yükler: config'de api_url tanımlıysa JSON API'den,
     * yoksa storage/app/fixtures/{fixture}.json dosyasından okur.
     *
     * Operatörün API yanıt yapısı farklıysa $rowsPath ile listenin yolunu verin
     * (ör. ['data','tariffs']); verilmezse en mantıklı kök denenir.
     *
     * @return array<int,array>
     */
    protected function loadRows(string $configKey, string $fixture, array $rowsPath = []): array
    {
        $apiUrl = config("scraping.$configKey.api_url");

        if ($apiUrl) {
            $data = $this->httpJson($apiUrl);
            $rows = $this->digRows($data, $rowsPath);
            $this->log('API\'den çekildi', ['count' => count($rows)]);

            return $rows;
        }

        $path = storage_path("app/fixtures/{$fixture}.json");
        if (! is_file($path)) {
            throw new ScraperException(
                "[{$this->adapterName()}] Ne API yapılandırıldı ne fixture bulundu: {$path}"
            );
        }

        $rows = json_decode((string) file_get_contents($path), true);
        if (! is_array($rows)) {
            throw new ScraperException("[{$this->adapterName()}] Fixture geçersiz JSON: {$path}");
        }

        $this->log('Fixture\'dan çekildi', ['count' => count($rows)]);

        return $rows;
    }

    /** API yanıtının içinden tarife listesini çıkarır. */
    private function digRows(array $data, array $rowsPath): array
    {
        if (! empty($rowsPath)) {
            $rows = data_get($data, implode('.', $rowsPath));
        } else {
            // Sık görülen yapılar
            $rows = $data['tariffs'] ?? $data['data'] ?? $data;
        }

        if (! is_array($rows)) {
            throw new ScraperException("[{$this->adapterName()}] Beklenen liste yapısı bulunamadı.");
        }

        return array_values($rows);
    }

    /**
     * Standart şemalı bir ham satırı ScrapedTariff'e çevirir.
     *
     * Fixture'larımız ortak bir şema kullandığı için tüm operatörler bunu paylaşır.
     * Gerçek bir operatörün alan adları farklıysa, o adapter kendi mapRow'unu
     * yazıp bu metodu çağırmadan ScrapedTariff üretir (esneklik korunur).
     */
    protected function mapStandardRow(array $row, ?string $fallbackSourceUrl = null): ScrapedTariff
    {
        $voice = (string) ($row['voice'] ?? '');
        $sms = (string) ($row['sms'] ?? '');
        $data = (string) ($row['data'] ?? '');

        return new ScrapedTariff(
            externalId: (string) ($row['id'] ?? $row['code'] ?? md5(json_encode($row))),
            name: (string) ($row['name'] ?? 'İsimsiz Tarife'),
            type: ($row['type'] ?? 'faturali') === 'prepaid' ? 'faturasiz' : 'faturali',

            monthlyPrice: $this->parsePrice((string) ($row['price'] ?? '')),
            campaignPrice: isset($row['campaign_price']) ? $this->parsePrice((string) $row['campaign_price']) : null,
            campaignMonths: isset($row['campaign_months']) ? (int) $row['campaign_months'] : null,

            internetGb: $this->parseGb($data),
            isUnlimitedData: $this->isUnlimitedText($data),

            voiceMinutes: $this->isUnlimitedText($voice) ? null
                : ($voice !== '' ? (int) preg_replace('/\D/', '', $voice) : null),
            isUnlimitedVoice: $this->isUnlimitedText($voice),

            smsCount: $this->isUnlimitedText($sms) ? null
                : ($sms !== '' ? (int) preg_replace('/\D/', '', $sms) : null),
            isUnlimitedSms: $this->isUnlimitedText($sms),

            has5g: (bool) ($row['has_5g'] ?? false),
            hasCommitment: (bool) ($row['commitment'] ?? false),
            commitmentMonths: isset($row['commitment_months']) ? (int) $row['commitment_months'] : null,
            minAge: isset($row['min_age']) ? (int) $row['min_age'] : null,
            maxAge: isset($row['max_age']) ? (int) $row['max_age'] : null,
            targetAudience: (array) ($row['tags'] ?? []),

            sourceUrl: $row['url'] ?? $fallbackSourceUrl,
            affiliateUrl: $row['url'] ?? null,

            raw: $row,
        );
    }

    // ---------------------------------------------------------------------
    // Türkçe biçim ayrıştırıcılar
    // ---------------------------------------------------------------------

    /**
     * "199,90 TL", "₺249", "1.299,00" gibi metinleri float'a çevirir.
     * Türkçe biçim: nokta = binlik ayıracı, virgül = ondalık.
     */
    protected function parsePrice(?string $text): ?float
    {
        if ($text === null) {
            return null;
        }

        // Sadece rakam, nokta ve virgülü tut
        $clean = preg_replace('/[^\d.,]/u', '', $text);
        if ($clean === '' || $clean === null) {
            return null;
        }

        // Binlik noktalarını sil, ondalık virgülü noktaya çevir
        $clean = str_replace('.', '', $clean);
        $clean = str_replace(',', '.', $clean);

        return is_numeric($clean) ? (float) $clean : null;
    }

    /**
     * "20 GB", "20GB", "Sınırsız" gibi metinleri GB değerine çevirir.
     * Sınırsız ifadeler için null döner (çağıran isUnlimited bayrağını ayrıca set eder).
     */
    protected function parseGb(?string $text): ?float
    {
        if ($text === null) {
            return null;
        }

        if ($this->isUnlimitedText($text)) {
            return null;
        }

        if (preg_match('/([\d.,]+)\s*(GB|MB)?/iu', $text, $m)) {
            $value = $this->parsePrice($m[1]);
            if ($value === null) {
                return null;
            }
            // MB ise GB'a çevir
            if (isset($m[2]) && strtoupper($m[2]) === 'MB') {
                return round($value / 1024, 2);
            }

            return $value;
        }

        return null;
    }

    /** Metin "sınırsız" anlamına mı geliyor? */
    protected function isUnlimitedText(?string $text): bool
    {
        if ($text === null) {
            return false;
        }

        return (bool) preg_match('/s[ıi]n[ıi]rs[ıi]z|limitsiz|unlimited/iu', $text);
    }

    /** Hata ayıklama/izleme için ortak log noktası. */
    protected function log(string $message, array $context = []): void
    {
        Log::channel('stack')->info("[scraper:{$this->adapterName()}] {$message}", $context);
    }
}
