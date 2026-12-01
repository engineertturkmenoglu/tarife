<?php

namespace App\Scraping\Contracts;

use App\Scraping\DTO\ScrapedTariff;

/**
 * Her operatör scraper'ının uyması gereken sözleşme.
 *
 * Tek sorumluluğu: ilgili operatörün tarifelerini çekip ScrapedTariff dizisi
 * döndürmek. Veritabanı, normalize, change-detection burada DEĞİL — onlar
 * importer'ın işi. Bu sayede adapter'lar yalın ve test edilebilir kalır.
 */
interface TariffScraper
{
    /** Bu adapter'ın bağlı olduğu operatörün slug'ı (operators.slug ile eşleşir). */
    public function operatorSlug(): string;

    /** Loglarda/raw_tariffs.adapter alanında görünecek benzersiz ad. */
    public function adapterName(): string;

    /**
     * Operatörün tarifelerini çeker.
     *
     * @param  string|null  $type  Yalnızca bu türü çek (faturali|faturasiz).
     *                             null ise tüm türler çekilir.
     * @return ScrapedTariff[]
     *
     * @throws \App\Scraping\Exceptions\ScraperException Çekme başarısız olursa
     */
    public function fetch(?string $type = null): array;
}
