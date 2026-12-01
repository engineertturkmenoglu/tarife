<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Models\RawTariff;
use App\Models\Tariff;
use App\Models\TariffChange;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'operators' => Operator::count(),
            'operators_active' => Operator::where('is_active', true)->count(),
            'tariffs' => Tariff::count(),
            'published' => Tariff::where('is_published', true)->where('is_active', true)->count(),
            'pending' => Tariff::where('is_published', false)->where('is_active', true)->count(),
            'inactive' => Tariff::where('is_active', false)->count(),
            'raw' => RawTariff::count(),
        ];

        // Onay bekleyen son tarifeler
        $pendingTariffs = Tariff::with('operator')
            ->where('is_published', false)
            ->where('is_active', true)
            ->latest('last_scraped_at')
            ->limit(10)
            ->get();

        // Son fiyat/özellik değişiklikleri
        $recentChanges = TariffChange::with('tariff.operator')
            ->latest('changed_at')
            ->limit(15)
            ->get();

        return view('admin.dashboard', compact('stats', 'pendingTariffs', 'recentChanges'));
    }
}
