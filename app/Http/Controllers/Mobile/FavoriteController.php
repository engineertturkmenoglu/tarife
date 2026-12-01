<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Tariff;
use Illuminate\Support\Facades\Auth;

/**
 * Mobil favoriler — kullanıcının kaydettiği tarifeler. Giriş gerektirir (auth).
 */
class FavoriteController extends Controller
{
    /** Favori tarifeler listesi. */
    public function index()
    {
        $tariffs = Auth::user()->favorites()
            ->with('operator')
            ->orderByPivot('created_at', 'desc')
            ->get();

        $favIds = $tariffs->pluck('id')->all();

        return view('mobile.favorites', compact('tariffs', 'favIds'));
    }

    /** Bir tarifeyi favoriye ekle/çıkar (AJAX). */
    public function toggle(Tariff $tariff)
    {
        $result = Auth::user()->favorites()->toggle($tariff->id);

        return response()->json([
            'favorited' => in_array($tariff->id, $result['attached'], true),
        ]);
    }
}
