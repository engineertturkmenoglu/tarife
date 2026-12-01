<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Models\Tariff;
use App\Ranking\RankingEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mobil (webview) tarife kataloğu — desktop /tarifeler'in mobil dildeki karşılığı.
 *
 * Onboarding'i atlayan ya da alt menüden "Tarifeler" sekmesine gelen kullanıcı için.
 * Giriş gerektirmez; chip tabanlı süzme + sıralama.
 */
class TariffController extends Controller
{
    public function __construct(private readonly RankingEngine $engine) {}

    public function index(Request $request)
    {
        $query = Tariff::query()->with('operator')->visible();

        if ($request->filled('operator')) {
            $query->whereHas('operator', fn ($q) => $q->where('slug', $request->string('operator')));
        }

        if (in_array($request->input('type'), ['faturali', 'faturasiz'], true)) {
            $query->where('type', $request->input('type'));
        }

        if ($request->boolean('has_5g')) {
            $query->where('has_5g', true);
        }

        if ($request->boolean('no_commitment')) {
            $query->where('has_commitment', false);
        }

        [$sortField, $sortDir] = $this->resolveSort($request->input('sort'));
        $query->orderByRaw("$sortField IS NULL")->orderBy($sortField, $sortDir)->orderBy('id');

        $tariffs = $query->paginate(12)->withQueryString();

        $favIds = Auth::check() ? Auth::user()->favorites()->pluck('tariffs.id')->all() : [];

        // Sonsuz kaydırma: sonraki sayfaları yalnızca kart HTML'i olarak döndür.
        if ($request->boolean('partial')) {
            return response()->json([
                'html' => view('mobile.partials.tariff-items', compact('tariffs', 'favIds'))->render(),
                'hasMore' => $tariffs->hasMorePages(),
                'nextPage' => $tariffs->currentPage() + 1,
            ]);
        }

        $operators = Operator::where('is_active', true)->orderBy('name')->get(['name', 'slug']);

        return view('mobile.tariffs', compact('tariffs', 'operators', 'favIds'));
    }

    /** Tek bir tarifenin mobil detay sayfası. */
    public function show(Tariff $tariff)
    {
        abort_unless($tariff->is_published && $tariff->is_active, 404);

        $tariff->load('operator');

        $badges = $this->rankingBadges($tariff);

        $related = Tariff::with('operator')->visible()
            ->where('operator_id', $tariff->operator_id)
            ->where('id', '!=', $tariff->id)
            ->orderByRaw('ABS(effective_price - ?) asc', [$tariff->effective_price])
            ->limit(4)
            ->get();

        $faved = Auth::check() && Auth::user()->favorites()->where('tariffs.id', $tariff->id)->exists();

        return view('mobile.tariff-show', compact('tariff', 'badges', 'related', 'faved'));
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
            $position = $this->engine->rank($key, 10)->search(fn ($t) => $t->id === $tariff->id);

            if ($position !== false) {
                $badges[] = ['key' => $key, 'title' => $def['title'], 'position' => $position + 1];
            }
        }

        return $badges;
    }

    /** İzin verilen sıralama seçenekleri (alan + yön). */
    private function resolveSort(?string $sort): array
    {
        return match ($sort) {
            'gb_desc' => ['internet_gb', 'desc'],
            'per_gb_asc' => ['price_per_gb', 'asc'],
            default => ['effective_price', 'asc'], // varsayılan: en ucuz
        };
    }
}
