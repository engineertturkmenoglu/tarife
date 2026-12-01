<?php

namespace App\Onboarding;

use App\Models\Operator;
use App\Models\Tariff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Onboarding profilini yayındaki tarifeler üzerinde bir sorguya çevirir.
 *
 * Mantık RankingEngine'e benzer (filtre + sıralama) ama config tabanlı "enler"
 * yerine kullanıcı profiline göre DİNAMİK çalışır ve sonuç boş kalmasın diye
 * KADEMELİ GEVŞETME yapar: tüm tercihlerle eşleşme azsa, en az kritik tercihten
 * başlayarak filtreleri tek tek bırakır.
 */
class ProfileMatcher
{
    /** Bu sayıdan az sonuç kalırsa filtreleri gevşetmeye başla. */
    private const MIN_RESULTS = 3;

    /** Gevşetme sırası: baştakiler önce bırakılır (en az kritik → en kritik). */
    private const DROP_ORDER = ['genc', 'ogrenci', 'usage', '5g', 'taahhutsuz', 'budget'];

    /** İnsan-okunur etiketler (sonuç ekranında "şu tercihini biraz esnettik" notu için). */
    private const LABELS = [
        'genc' => 'gençlere özel olma',
        'ogrenci' => 'öğrenciye özel olma',
        'usage' => 'internet miktarı',
        '5g' => '5G şartı',
        'taahhutsuz' => 'taahhütsüz olma',
        'budget' => 'bütçe sınırı',
    ];

    /**
     * @return array{tariffs: Collection<int,Tariff>, total: int, relaxed: list<string>}
     */
    public function match(OnboardingProfile $profile, int $limit = 10): array
    {
        $optional = $this->optionalFilters($profile);
        $active = array_keys($optional);

        // Sonuç yeterli olana (ya da bırakılacak filtre kalmayana) dek gevşet.
        while (true) {
            $count = $this->baseQuery($profile, $optional, $active)->count();

            if ($count >= self::MIN_RESULTS) {
                break;
            }

            $next = collect(self::DROP_ORDER)->first(fn ($k) => in_array($k, $active, true));
            if ($next === null) {
                break; // bırakılacak opsiyonel filtre kalmadı; eldekiyle devam
            }
            $active = array_values(array_diff($active, [$next]));
        }

        $tariffs = $this->baseQuery($profile, $optional, $active)
            ->limit($limit)
            ->get();

        $relaxed = array_values(array_map(
            fn ($k) => self::LABELS[$k] ?? $k,
            array_diff(array_keys($optional), $active),
        ));

        return [
            'tariffs' => $tariffs,
            'total' => $tariffs->count(),
            'relaxed' => $relaxed,
        ];
    }

    /**
     * Zorunlu filtreler (asla gevşetilmez) + aktif opsiyonel filtreler + sıralama.
     *
     * @param  array<string,callable(Builder):void>  $optional
     * @param  list<string>  $active
     */
    private function baseQuery(OnboardingProfile $profile, array $optional, array $active): Builder
    {
        $query = Tariff::query()->with('operator')->visible();

        // --- Zorunlu (senaryonun çekirdeği) ---
        // Taşıma: kullanıcının mevcut operatörünü gösterme (zaten orada).
        if ($profile->isTasima() && $profile->currentOperator) {
            $operatorId = Operator::where('slug', $profile->currentOperator)->value('id');
            if ($operatorId) {
                $query->where('operator_id', '!=', $operatorId);
            }
        }

        // Faturalı / faturasız tercihi (null = farketmez).
        if ($profile->type !== null) {
            $query->where('type', $profile->type);
        }

        // --- Opsiyonel (gerekirse gevşetilir) ---
        foreach ($active as $key) {
            $optional[$key]($query);
        }

        $this->applySort($query, $profile);

        return $query;
    }

    /**
     * Profilden türeyen, gerektiğinde bırakılabilir filtreler.
     *
     * @return array<string,callable(Builder):void>
     */
    private function optionalFilters(OnboardingProfile $profile): array
    {
        $filters = [];

        if ($min = $profile->minInternetGb()) {
            $filters['usage'] = fn (Builder $q) => $q->where(
                fn (Builder $w) => $w->where('internet_gb', '>=', $min)->orWhere('is_unlimited_data', true)
            );
        }

        if ($profile->budgetMax) {
            $filters['budget'] = fn (Builder $q) => $q->where('effective_price', '<=', $profile->budgetMax);
        }

        if ($profile->hasFlag('5g')) {
            $filters['5g'] = fn (Builder $q) => $q->where('has_5g', true);
        }

        if ($profile->hasFlag('taahhutsuz')) {
            $filters['taahhutsuz'] = fn (Builder $q) => $q->where('has_commitment', false);
        }

        if ($profile->hasFlag('ogrenci')) {
            $filters['ogrenci'] = fn (Builder $q) => $q->whereJsonContains('target_audience', 'ogrenci');
        }

        if ($profile->hasFlag('genc')) {
            $filters['genc'] = fn (Builder $q) => $q->whereJsonContains('target_audience', 'genc');
        }

        return $filters;
    }

    /**
     * Birincil sıralama metriği:
     *  - Taşıma: kullanıcının "neden taşıyorum?" cevabı belirler.
     *  - Yeni hat: kullanım profili belirler (çok veri → en bol internet, aksi → ₺/GB).
     */
    private function applySort(Builder $query, OnboardingProfile $profile): void
    {
        [$field, $direction, $unlimitedFirst] = $this->primarySort($profile);

        if ($unlimitedFirst) {
            $query->orderBy('is_unlimited_data', 'desc');
        }

        // Metrik null olan tarifeler (ör. ₺/GB hesaplanamayan sınırsızlar) en sona.
        $query->orderByRaw("$field IS NULL")
            ->orderBy($field, $direction)
            ->orderBy('effective_price', 'asc'); // eşitlik bozucu: ucuz olan öne
    }

    /** @return array{0:string,1:string,2:bool} [alan, yön, sınırsız_başta] */
    private function primarySort(OnboardingProfile $profile): array
    {
        if ($profile->isTasima()) {
            return match ($profile->switchReason) {
                'internet' => ['internet_gb', 'desc', true],
                'dakika' => ['voice_minutes', 'desc', false],
                'ucuz', '5g' => ['effective_price', 'asc', false],
                default => ['price_per_gb', 'asc', false],
            };
        }

        // Yeni hat
        return match ($profile->usageData) {
            'sinirsiz', 'yuksek' => ['internet_gb', 'desc', true],
            default => ['price_per_gb', 'asc', false],
        };
    }
}
