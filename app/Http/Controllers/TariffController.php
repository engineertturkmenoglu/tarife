<?php

namespace App\Http\Controllers;

use App\Models\Operator;
use App\Models\Tariff;
use App\Ranking\RankingEngine;
use Illuminate\Http\Request;

class TariffController extends Controller
{
    public function __construct(private readonly RankingEngine $engine) {}

    /** Tek bir tarifenin tüm detayları. */
    public function show(Tariff $tariff)
    {
        // Yalnızca yayında ve aktif tarifeler herkese açık
        abort_unless($tariff->is_published && $tariff->is_active, 404);

        $tariff->load('operator');

        // Fiyat/özellik değişiklik geçmişi (en yeni önce)
        $history = $tariff->changes()->latest('changed_at')->limit(10)->get();

        // Bu tarifenin yer aldığı "en" listeleri ve kaçıncı sırada olduğu
        $badges = $this->rankingBadges($tariff);

        // Aynı operatörün benzer fiyatlı diğer tarifeleri
        $related = Tariff::with('operator')->visible()
            ->where('operator_id', $tariff->operator_id)
            ->where('id', '!=', $tariff->id)
            ->orderByRaw('ABS(effective_price - ?) asc', [$tariff->effective_price])
            ->limit(4)
            ->get();

        return view('tariffs.show', compact('tariff', 'history', 'badges', 'related'));
    }

    /**
     * Tarifenin ilk 10'a girdiği "en" listelerini ve sırasını bulur.
     *
     * @return array<int,array{key:string,title:string,position:int}>
     */
    private function rankingBadges(Tariff $tariff): array
    {
        $badges = [];

        foreach ($this->engine->definitions() as $key => $def) {
            $ranked = $this->engine->rank($key, 10);
            $position = $ranked->search(fn ($t) => $t->id === $tariff->id);

            if ($position !== false) {
                $badges[] = [
                    'key' => $key,
                    'title' => $def['title'],
                    'position' => $position + 1,
                ];
            }
        }

        return $badges;
    }

    /** Kullanıcının kriterlerine göre süzülebilen tüm tarife listesi. */
    public function index(Request $request)
    {
        $query = Tariff::query()->with('operator')->visible();

        // --- Filtreler ---
        if ($request->filled('operator')) {
            $query->whereHas('operator', fn ($q) => $q->where('slug', $request->string('operator')));
        }

        if (in_array($request->input('type'), ['faturali', 'faturasiz'], true)) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('min_gb')) {
            // "Sınırsız" tarifeler her GB eşiğini geçer
            $minGb = (float) $request->input('min_gb');
            $query->where(fn ($q) => $q
                ->where('is_unlimited_data', true)
                ->orWhere('internet_gb', '>=', $minGb));
        }

        if ($request->filled('max_price')) {
            $query->where('effective_price', '<=', (float) $request->input('max_price'));
        }

        if ($request->boolean('has_5g')) {
            $query->where('has_5g', true);
        }

        if ($request->boolean('no_commitment')) {
            $query->where('has_commitment', false);
        }

        // --- Sıralama ---
        [$sortField, $sortDir] = $this->resolveSort($request->input('sort'));
        $query->orderByRaw("$sortField IS NULL")->orderBy($sortField, $sortDir);

        $tariffs = $query->paginate(15)->withQueryString();
        $operators = Operator::where('is_active', true)->orderBy('name')->get();

        return view('tariffs.index', compact('tariffs', 'operators'));
    }

    /** İzin verilen sıralama seçenekleri (alan + yön). */
    private function resolveSort(?string $sort): array
    {
        return match ($sort) {
            'price_desc' => ['effective_price', 'desc'],
            'gb_desc' => ['internet_gb', 'desc'],
            'per_gb_asc' => ['price_per_gb', 'asc'],
            default => ['effective_price', 'asc'], // varsayılan: en ucuz
        };
    }
}
