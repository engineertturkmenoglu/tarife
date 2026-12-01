<?php

namespace App\Ranking;

use App\Models\Tariff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * config/rankings.php'deki "en" tanımlarını çalıştıran motor.
 *
 * Her tanım = metrik + yön + filtre. Motor bunu yalnızca yayında ve aktif
 * tarifeler üzerinde uygular. Yeni bir "en" eklemek için config'e satır eklemek
 * yeterlidir; bu sınıf değişmez.
 */
class RankingEngine
{
    /** Filtrelerde izin verilen alanlar — SQL injection / hatalı alan koruması. */
    private const ALLOWED_FIELDS = [
        'effective_price', 'price_per_gb', 'monthly_price', 'campaign_price',
        'internet_gb', 'is_unlimited_data', 'voice_minutes', 'sms_count',
        'has_5g', 'has_commitment', 'type', 'min_age', 'max_age', 'target_audience',
    ];

    /** @return array<string,array> Tüm "en" tanımları (anahtar => meta). */
    public function definitions(): array
    {
        return config('rankings', []);
    }

    /** Tek bir "en"in meta verisi (başlık, açıklama). */
    public function meta(string $key): ?array
    {
        $def = config("rankings.$key");

        return $def ? ['key' => $key] + $def : null;
    }

    /**
     * Bir "en" listesini hesaplar.
     *
     * @return Collection<int,Tariff>
     */
    public function rank(string $key, int $limit = 10): Collection
    {
        $def = config("rankings.$key");

        if (! $def) {
            throw new InvalidArgumentException("Tanımsız sıralama: {$key}");
        }

        $query = Tariff::query()->with('operator')->visible();

        $this->applyFilters($query, $def['filters'] ?? []);
        $this->applySort($query, $def['sort'] ?? ['effective_price', 'asc'], $def['unlimited_first'] ?? false);

        return $query->limit($limit)->get();
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        foreach ($filters as [$field, $operator, $value]) {
            $this->guardField($field);

            match ($operator) {
                '=', '!=', '>', '<', '>=', '<=' => $query->where($field, $operator, $value),
                'not_null' => $query->whereNotNull($field),
                'contains' => $query->whereJsonContains($field, $value),
                default => throw new InvalidArgumentException("Geçersiz operatör: {$operator}"),
            };
        }
    }

    private function applySort(Builder $query, array $sort, bool $unlimitedFirst): void
    {
        [$field, $direction] = $sort;
        $this->guardField($field);
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        // "En çok internet" gibi listelerde sınırsızlar en tepede olmalı
        if ($unlimitedFirst) {
            $query->orderBy('is_unlimited_data', 'desc');
        }

        // Sıralama metriği null olan tarifeler (ör. ₺/GB hesaplanamayan sınırsızlar)
        // ilgili "en"de en sona düşsün
        $query->orderByRaw("$field IS NULL")
            ->orderBy($field, $direction);
    }

    private function guardField(string $field): void
    {
        if (! in_array($field, self::ALLOWED_FIELDS, true)) {
            throw new InvalidArgumentException("İzin verilmeyen alan: {$field}");
        }
    }
}
