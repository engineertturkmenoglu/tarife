<?php

namespace App\Http\Controllers;

use App\Models\Operator;
use App\Models\Tariff;

class OperatorController extends Controller
{
    /** Bir operatörün profili ve yayındaki tüm tarifeleri. */
    public function show(Operator $operator)
    {
        abort_unless($operator->is_active, 404);

        $tariffs = $operator->tariffs()
            ->visible()
            ->orderByRaw('effective_price IS NULL')
            ->orderBy('effective_price')
            ->get();

        // Özet istatistikler
        $stats = [
            'count' => $tariffs->count(),
            'cheapest' => $tariffs->min('effective_price'),
            'max_gb' => $tariffs->where('is_unlimited_data', false)->max('internet_gb'),
            'has_unlimited' => $tariffs->where('is_unlimited_data', true)->isNotEmpty(),
            'has_5g' => $tariffs->where('has_5g', true)->isNotEmpty(),
        ];

        return view('operators.show', compact('operator', 'tariffs', 'stats'));
    }
}
