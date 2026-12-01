<?php

namespace App\Providers;

use App\Scraping\Adapters\TurkcellScraper;
use App\Scraping\Adapters\TurkTelekomScraper;
use App\Scraping\Adapters\VodafoneScraper;
use App\Scraping\ScraperRegistry;
use Illuminate\Support\ServiceProvider;

/**
 * Scraper kayıtlarını tek yerden yönetir.
 *
 * Yeni operatör eklemek için: adapter'ı yaz ve aşağıdaki register() listesine
 * bir satır ekle. Importer ve scheduler otomatik olarak yeni operatörü görür.
 */
class ScraperServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ScraperRegistry::class, function () {
            $registry = new ScraperRegistry();

            // --- Operatör adapter'ları ---
            $registry->register(new TurkTelekomScraper());
            $registry->register(new TurkcellScraper());
            $registry->register(new VodafoneScraper());

            return $registry;
        });
    }
}
