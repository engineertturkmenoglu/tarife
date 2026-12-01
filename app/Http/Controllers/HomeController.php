<?php

namespace App\Http\Controllers;

use App\Ranking\RankingEngine;

class HomeController extends Controller
{
    public function __construct(private readonly RankingEngine $engine) {}

    /** Ana sayfa: tüm "enler" listelerinin ilk birkaç tarifesi. */
    public function index()
    {
        $rankings = collect($this->engine->definitions())
            ->map(fn ($def, $key) => [
                'key' => $key,
                'title' => $def['title'],
                'description' => $def['description'] ?? null,
                'tariffs' => $this->engine->rank($key, 3),
            ])
            ->filter(fn ($r) => $r['tariffs']->isNotEmpty())
            ->values();

        return view('home', compact('rankings'));
    }

    /** Tek bir "en" listesinin tamamı. */
    public function ranking(string $key)
    {
        $meta = $this->engine->meta($key);
        abort_unless($meta, 404);

        $tariffs = $this->engine->rank($key, 20);

        return view('ranking', compact('meta', 'tariffs'));
    }
}
