<?php

namespace App\Scraping;

use App\Scraping\Contracts\TariffScraper;

/**
 * operator slug -> scraper eşlemesini tutan basit kayıt.
 *
 * Yeni bir operatör eklemek için: adapter'ı yaz, ScraperServiceProvider'da
 * register() ile buraya ekle. Importer ve scheduler bu kaydı kullanır,
 * adapter'ların somut sınıflarını bilmek zorunda kalmaz.
 */
class ScraperRegistry
{
    /** @var array<string, TariffScraper> */
    private array $scrapers = [];

    public function register(TariffScraper $scraper): void
    {
        $this->scrapers[$scraper->operatorSlug()] = $scraper;
    }

    public function get(string $operatorSlug): ?TariffScraper
    {
        return $this->scrapers[$operatorSlug] ?? null;
    }

    public function has(string $operatorSlug): bool
    {
        return isset($this->scrapers[$operatorSlug]);
    }

    /** @return array<string, TariffScraper> */
    public function all(): array
    {
        return $this->scrapers;
    }
}
