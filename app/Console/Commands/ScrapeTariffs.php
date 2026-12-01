<?php

namespace App\Console\Commands;

use App\Models\Operator;
use App\Scraping\Exceptions\ScraperException;
use App\Scraping\ScraperRegistry;
use App\Scraping\TariffImporter;
use Illuminate\Console\Command;
use Throwable;

/**
 * Operatör tarifelerini çeker ve veritabanına işler.
 *
 *   php artisan tariffs:scrape                 (tüm aktif operatörler)
 *   php artisan tariffs:scrape turk-telekom    (tek operatör)
 *
 * Scheduler bunu günde 1-2 kez çağırır. Bir operatör hata verirse loglanır
 * ve diğerlerine devam edilir — tek arıza tüm güncellemeyi durdurmaz.
 */
class ScrapeTariffs extends Command
{
    protected $signature = 'tariffs:scrape
        {operator? : Tek bir operatör slug\'ı}
        {--type= : Yalnızca bu türü çek (faturali|faturasiz)}';

    protected $description = 'Operatör tarifelerini çekip günceller';

    public function handle(ScraperRegistry $registry, TariffImporter $importer): int
    {
        $type = $this->option('type') ?: null;

        if ($type !== null && ! in_array($type, ['faturali', 'faturasiz'], true)) {
            $this->error("Geçersiz tür: {$type}. 'faturali' veya 'faturasiz' olmalı.");

            return self::FAILURE;
        }

        $operators = $this->resolveOperators($this->argument('operator'));

        if ($operators->isEmpty()) {
            $this->warn('İşlenecek operatör bulunamadı.');

            return self::SUCCESS;
        }

        $hadError = false;

        foreach ($operators as $operator) {
            $scraper = $registry->get($operator->slug);

            if (! $scraper) {
                $this->warn("» {$operator->name}: kayıtlı adapter yok, atlanıyor.");
                continue;
            }

            $this->line("» {$operator->name}" . ($type ? " ({$type})" : '') . ' çekiliyor...');

            try {
                $result = $importer->import($operator, $scraper, $type);

                $this->info(sprintf(
                    '  ✓ %d tarife | %d yeni | %d değişti | %d pasiflendi',
                    $result['fetched'], $result['created'],
                    $result['changed'], $result['deactivated'],
                ));
            } catch (ScraperException $e) {
                $hadError = true;
                $this->error("  ✗ Çekme hatası: {$e->getMessage()}");
            } catch (Throwable $e) {
                $hadError = true;
                $this->error("  ✗ Beklenmeyen hata: {$e->getMessage()}");
                report($e);
            }
        }

        return $hadError ? self::FAILURE : self::SUCCESS;
    }

    private function resolveOperators(?string $slug)
    {
        $query = Operator::where('is_active', true);

        if ($slug) {
            $query->where('slug', $slug);
        }

        return $query->get();
    }
}
