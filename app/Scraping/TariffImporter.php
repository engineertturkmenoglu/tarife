<?php

namespace App\Scraping;

use App\Models\Operator;
use App\Models\RawTariff;
use App\Models\Tariff;
use App\Models\TariffChange;
use App\Scraping\Contracts\TariffScraper;
use App\Scraping\DTO\ScrapedTariff;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Bir adapter'ın çıktısını veritabanına işleyen orchestrator.
 *
 * Akış (planımızdaki veri akışının kod karşılığı):
 *   1) adapter->fetch() ile ScrapedTariff[] al
 *   2) her tarife için ham veriyi raw_tariffs'e yaz (hash ile değişti mi bak)
 *   3) normalize edip tariffs'e upsert et (operator_id + external_id ile eşle)
 *   4) değişen alanları tariff_changes'e kaydet (fiyat geçmişi)
 *   5) bu turda görülmeyen tarifeleri is_active=false yap (operatörden kalkmış)
 *
 * Yeni kayıtlar is_published=false gelir → admin onayından sonra yayına çıkar.
 */
class TariffImporter
{
    /** Fiyat geçmişi için izlenen alanlar. */
    private const TRACKED_FIELDS = [
        'monthly_price', 'campaign_price', 'campaign_months',
        'price_with_commitment', 'price_no_commitment',
        'internet_gb', 'is_unlimited_data',
        'voice_minutes', 'sms_count',
        'has_5g', 'has_commitment',
    ];

    public function __construct(
        private readonly TariffNormalizer $normalizer,
    ) {}

    /**
     * @param  string|null  $type  Yalnızca bu türü (faturali|faturasiz) içe aktar.
     *                             null ise tüm türler işlenir.
     * @return array{operator:string,fetched:int,changed:int,created:int,deactivated:int}
     */
    public function import(Operator $operator, TariffScraper $scraper, ?string $type = null): array
    {
        $now = Carbon::now();
        $scraped = $scraper->fetch($type);

        // Güvenlik ağı: adapter tipe göre filtrelese de, yanlış sayfadan sızan
        // bir kayıt diğer segmenti bozmasın diye burada tipe göre süzeriz.
        if ($type !== null) {
            $scraped = array_values(array_filter($scraped, fn (ScrapedTariff $i) => $i->type === $type));
        }

        $seenExternalIds = [];
        $created = 0;
        $changed = 0;

        foreach ($scraped as $item) {
            /** @var ScrapedTariff $item */
            $seenExternalIds[] = $item->externalId;

            $this->storeRaw($operator, $scraper, $item, $now);

            $result = $this->upsertTariff($operator, $item, $now);
            $created += $result['created'] ? 1 : 0;
            $changed += $result['changed'] ? 1 : 0;
        }

        $deactivated = $this->deactivateMissing($operator, $seenExternalIds, $type);

        Log::info('[importer] tamamlandı', [
            'operator' => $operator->slug,
            'type' => $type ?? 'all',
            'fetched' => count($scraped),
            'created' => $created,
            'changed' => $changed,
            'deactivated' => $deactivated,
        ]);

        return [
            'operator' => $operator->slug,
            'fetched' => count($scraped),
            'changed' => $changed,
            'created' => $created,
            'deactivated' => $deactivated,
        ];
    }

    /**
     * Ham veriyi raw_tariffs'e yazar. Aynı hash zaten varsa tekrar yazmaz
     * (gürültüyü önler), yalnızca yeni/değişmiş ham veriyi saklar.
     */
    private function storeRaw(Operator $operator, TariffScraper $scraper, ScrapedTariff $item, Carbon $now): void
    {
        $hash = $item->fingerprint();

        $exists = RawTariff::where('operator_id', $operator->id)
            ->where('external_id', $item->externalId)
            ->where('hash', $hash)
            ->exists();

        if ($exists) {
            return;
        }

        RawTariff::create([
            'operator_id' => $operator->id,
            'adapter' => $scraper->adapterName(),
            'external_id' => $item->externalId,
            'payload' => $item->toPayload(),
            'hash' => $hash,
            'processed' => true,
            'scraped_at' => $now,
        ]);
    }

    /**
     * @return array{created:bool,changed:bool}
     */
    private function upsertTariff(Operator $operator, ScrapedTariff $item, Carbon $now): array
    {
        return DB::transaction(function () use ($operator, $item, $now) {
            $fields = $this->normalizer->normalize($item);

            $tariff = Tariff::where('operator_id', $operator->id)
                ->where('external_id', $item->externalId)
                ->first();

            if (! $tariff) {
                Tariff::create(array_merge($fields, [
                    'operator_id' => $operator->id,
                    'is_active' => true,
                    'is_published' => false,           // yeni tarife → admin onayı bekler
                    'last_scraped_at' => $now,
                ]));

                return ['created' => true, 'changed' => false];
            }

            // Var olan tarife: değişen izlenen alanları geçmişe yaz
            $changedFields = $this->recordChanges($tariff, $fields, $now);

            $tariff->fill($fields);
            $tariff->is_active = true;
            $tariff->last_scraped_at = $now;
            $tariff->save();

            return ['created' => false, 'changed' => $changedFields > 0];
        });
    }

    /**
     * İzlenen alanlardaki değişiklikleri tariff_changes'e kaydeder.
     *
     * @return int değişen alan sayısı
     */
    private function recordChanges(Tariff $tariff, array $newFields, Carbon $now): int
    {
        $count = 0;

        foreach (self::TRACKED_FIELDS as $field) {
            if (! array_key_exists($field, $newFields)) {
                continue;
            }

            $old = $tariff->getAttribute($field);
            $new = $newFields[$field];

            if ($this->normalize($old) === $this->normalize($new)) {
                continue;
            }

            TariffChange::create([
                'tariff_id' => $tariff->id,
                'field' => $field,
                'old_value' => $this->stringify($old),
                'new_value' => $this->stringify($new),
                'changed_at' => $now,
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Bu turda görülmeyen (operatörden kalkmış) tarifeleri pasifleştirir.
     * Silmeyiz — geçmiş ve linkler korunsun diye sadece is_active=false yaparız.
     *
     * $type verildiyse yalnızca o türü tarar: faturalı çekiminde faturasız
     * tarifelerin yanlışlıkla pasifleştirilmesini önler (kritik!).
     */
    private function deactivateMissing(Operator $operator, array $seenExternalIds, ?string $type = null): int
    {
        $query = Tariff::where('operator_id', $operator->id)->where('is_active', true);

        if ($type !== null) {
            $query->where('type', $type);
        }

        if (! empty($seenExternalIds)) {
            $query->whereNotIn('external_id', $seenExternalIds);
        }

        return $query->update(['is_active' => false]);
    }

    /** Karşılaştırma için değerleri tip-bağımsız hâle getirir (1 vs "1" vs 1.0). */
    private function normalize(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_numeric($value)) {
            return (string) (float) $value;
        }

        return (string) $value;
    }

    private function stringify(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return (string) $value;
    }
}
