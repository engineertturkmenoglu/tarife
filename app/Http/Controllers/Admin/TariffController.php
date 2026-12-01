<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Models\Tariff;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TariffController extends Controller
{
    /** Tarife listesi — durum / operatör / arama filtreleriyle. */
    public function index(Request $request)
    {
        $query = Tariff::with('operator');

        // Durum filtresi
        switch ($request->get('status')) {
            case 'pending':
                $query->where('is_published', false)->where('is_active', true);
                break;
            case 'published':
                $query->where('is_published', true)->where('is_active', true);
                break;
            case 'inactive':
                $query->where('is_active', false);
                break;
        }

        if ($operatorId = $request->get('operator')) {
            $query->where('operator_id', $operatorId);
        }

        if (in_array($request->get('type'), ['faturali', 'faturasiz'], true)) {
            $query->where('type', $request->get('type'));
        }

        if ($search = trim((string) $request->get('q'))) {
            $query->where('name', 'like', "%{$search}%");
        }

        $tariffs = $query->orderByDesc('is_active')
            ->orderBy('is_published')
            ->latest('last_scraped_at')
            ->paginate(20)
            ->withQueryString();

        $operators = Operator::orderBy('name')->get();

        // Operatör + tür ile filtreliyse (kenar menüsünden gelen sayfa) başlıkta
        // o sayfaya özel güncelle butonu ve son güncelleme saati gösterilir.
        $filterOperator = null;
        $lastScrapedAt = null;

        if ($operatorId && in_array($request->get('type'), ['faturali', 'faturasiz'], true)) {
            $filterOperator = $operators->firstWhere('id', (int) $operatorId);

            if ($filterOperator) {
                $last = $filterOperator->tariffs()
                    ->where('type', $request->get('type'))
                    ->max('last_scraped_at');
                $lastScrapedAt = $last ? Carbon::parse($last) : null;
            }
        }

        return view('admin.tariffs.index', compact('tariffs', 'operators', 'filterOperator', 'lastScrapedAt'));
    }

    /** Tek tarife düzenleme formu. */
    public function edit(Tariff $tariff)
    {
        $tariff->load('operator', 'changes');
        $operators = Operator::orderBy('name')->get();

        return view('admin.tariffs.edit', compact('tariff', 'operators'));
    }

    /** Tarife güncelle. */
    public function update(Request $request, Tariff $tariff)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:faturali,faturasiz'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'campaign_price' => ['nullable', 'numeric', 'min:0'],
            'campaign_months' => ['nullable', 'integer', 'min:0'],
            'price_with_commitment' => ['nullable', 'numeric', 'min:0'],
            'price_no_commitment' => ['nullable', 'numeric', 'min:0'],
            'internet_gb' => ['nullable', 'numeric', 'min:0'],
            'is_unlimited_data' => ['boolean'],
            'voice_minutes' => ['nullable', 'integer', 'min:0'],
            'is_unlimited_voice' => ['boolean'],
            'sms_count' => ['nullable', 'integer', 'min:0'],
            'is_unlimited_sms' => ['boolean'],
            'has_5g' => ['boolean'],
            'has_commitment' => ['boolean'],
            'commitment_months' => ['nullable', 'integer', 'min:0'],
            'affiliate_url' => ['nullable', 'url', 'max:1000'],
            'is_published' => ['boolean'],
        ]);

        // checkbox alanları gelmediğinde false kabul et
        foreach (['is_unlimited_data', 'is_unlimited_voice', 'is_unlimited_sms', 'has_5g', 'has_commitment', 'is_published'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        // Fiyat/GB metriklerini yeniden hesapla: ödenebilecek en düşük fiyat
        // (taahhütlü / kampanyalı / aylık / taahhütsüz arasından en küçüğü).
        $candidates = array_filter([
            $data['price_with_commitment'] ?? null,
            ($data['campaign_price'] ?? null) ?: null,
            $data['monthly_price'],
            $data['price_no_commitment'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
        $effective = $candidates === [] ? $data['monthly_price'] : min($candidates);
        $data['effective_price'] = $effective;
        $data['price_per_gb'] = (! $data['is_unlimited_data'] && $data['internet_gb'])
            ? round($effective / $data['internet_gb'], 2)
            : null;

        $tariff->update($data);

        return redirect()
            ->route('admin.tariffs.edit', $tariff)
            ->with('status', 'Tarife güncellendi.');
    }

    /** Yayın durumunu değiştir (onayla / yayından kaldır). */
    public function togglePublish(Tariff $tariff)
    {
        $tariff->update(['is_published' => ! $tariff->is_published]);

        $msg = $tariff->is_published ? 'Tarife yayınlandı.' : 'Tarife yayından kaldırıldı.';

        return back()->with('status', $msg);
    }

    /** Toplu yayınlama. */
    public function bulkPublish(Request $request)
    {
        $ids = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ])['ids'];

        $count = Tariff::whereIn('id', $ids)->update(['is_published' => true]);

        return back()->with('status', "{$count} tarife yayınlandı.");
    }

    public function destroy(Tariff $tariff)
    {
        $tariff->delete();

        return redirect()
            ->route('admin.tariffs.index')
            ->with('status', 'Tarife silindi.');
    }
}
