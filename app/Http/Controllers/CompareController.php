<?php

namespace App\Http\Controllers;

use App\Models\Tariff;
use Illuminate\Http\Request;

class CompareController extends Controller
{
    /** Aynı anda karşılaştırılabilecek en fazla tarife. */
    private const MAX = 4;

    /**
     * Seçilen tarifeleri yan yana karşılaştırır.
     * ids hem "1,2,3" hem de ids[]=1&ids[]=2 biçimini kabul eder.
     */
    public function index(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids')))
            ->merge((array) $request->query('id'))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->unique()
            ->take(self::MAX)
            ->values();

        $tariffs = $ids->isEmpty()
            ? collect()
            : Tariff::with('operator')->visible()->whereIn('id', $ids)->get()
                ->sortBy(fn ($t) => $ids->search($t->id))
                ->values();

        // Satır bazlı karşılaştırma için özellik tanımları
        $rows = $this->featureRows();

        return view('compare', compact('tariffs', 'rows'));
    }

    /**
     * Karşılaştırma tablosunun satırları: etiket + her tarifeden değeri çıkaran kapatma.
     * En iyi değeri vurgulamak için 'best' yönü de taşınır (min/max/null).
     */
    private function featureRows(): array
    {
        $fmtPrice = fn ($v) => $v === null ? '—' : number_format((float) $v, 2, ',', '.') . ' ₺';

        return [
            ['label' => 'Aylık ücret', 'best' => 'min',
                'value' => fn (Tariff $t) => $t->effective_price,
                'display' => function (Tariff $t) use ($fmtPrice) {
                    $note = $t->hasCommitmentPair()
                        ? ' (taahhütlü' . ($t->commitment_months ? ", {$t->commitment_months} ay" : '') . ')'
                        : ($t->campaign_price ? " (ilk {$t->campaign_months} ay)" : '');

                    return $fmtPrice($t->effective_price) . $note;
                }],

            ['label' => 'Taahhütsüz fiyat', 'best' => 'min',
                'value' => fn (Tariff $t) => $t->price_no_commitment,
                'display' => fn (Tariff $t) => $t->price_no_commitment !== null
                    ? $fmtPrice($t->price_no_commitment) : '—'],

            ['label' => 'İnternet', 'best' => 'max',
                'value' => fn (Tariff $t) => $t->is_unlimited_data ? INF : (float) $t->internet_gb,
                'display' => fn (Tariff $t) => $t->is_unlimited_data
                    ? 'Sınırsız' : rtrim(rtrim((string) $t->internet_gb, '0'), '.') . ' GB'],

            ['label' => '₺ / GB', 'best' => 'min',
                'value' => fn (Tariff $t) => $t->price_per_gb,
                'display' => fn (Tariff $t) => $t->price_per_gb
                    ? number_format($t->price_per_gb, 2, ',', '.') . ' ₺' : '—'],

            ['label' => 'Dakika', 'best' => 'max',
                'value' => fn (Tariff $t) => $t->is_unlimited_voice ? INF : $t->voice_minutes,
                'display' => fn (Tariff $t) => $t->is_unlimited_voice
                    ? 'Sınırsız' : ($t->voice_minutes ? number_format($t->voice_minutes) . ' dk' : '—')],

            ['label' => 'SMS', 'best' => 'max',
                'value' => fn (Tariff $t) => $t->is_unlimited_sms ? INF : $t->sms_count,
                'display' => fn (Tariff $t) => $t->is_unlimited_sms
                    ? 'Sınırsız' : ($t->sms_count ? number_format($t->sms_count) : '—')],

            ['label' => '5G', 'best' => null,
                'value' => fn (Tariff $t) => $t->has_5g,
                'display' => fn (Tariff $t) => $t->has_5g ? '✓' : '—'],

            ['label' => 'Taahhüt', 'best' => null,
                'value' => fn (Tariff $t) => $t->has_commitment,
                'display' => fn (Tariff $t) => $t->has_commitment
                    ? ($t->commitment_months ? "{$t->commitment_months} ay" : 'Var') : 'Yok'],

            ['label' => 'Tip', 'best' => null,
                'value' => fn (Tariff $t) => $t->type,
                'display' => fn (Tariff $t) => $t->type === 'faturasiz' ? 'Faturasız' : 'Faturalı'],
        ];
    }
}
