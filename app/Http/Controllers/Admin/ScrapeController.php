<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class ScrapeController extends Controller
{
    /** Admin panelinden manuel tarife çekimini tetikler. */
    public function run(Request $request)
    {
        $validated = $request->validate([
            'operator' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:faturali,faturasiz'],
        ]);

        $params = [];
        if (! empty($validated['operator'])) {
            $params['operator'] = $validated['operator'];
        }
        if (! empty($validated['type'])) {
            $params['--type'] = $validated['type'];
        }

        $exitCode = Artisan::call('tariffs:scrape', $params);
        $output = trim(Artisan::output());

        $msg = $exitCode === 0
            ? 'Tarife çekimi tamamlandı.'
            : 'Tarife çekimi hatayla bitti (logları kontrol edin).';

        return back()->with('status', $msg)->with('scrape_output', $output);
    }
}
