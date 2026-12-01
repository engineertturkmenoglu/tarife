<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Models\Profile;
use App\Onboarding\OnboardingProfile;
use App\Onboarding\ProfileMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mobil (webview) ilk açılış akışı.
 *
 * Wizard tamamen client-side (vanilla JS + localStorage); adım adım toplanan
 * cevaplar son adımda query string olarak /mobil/sonuc'a gönderilir. Eşleştirme
 * server tarafında (verinin olduğu yerde) yapılır. Kullanıcı giriş yapmışsa profil
 * ayrıca DB'ye işlenir (istatistik / reklam hedefleme / affiliate anlaşma verisi).
 */
class OnboardingController extends Controller
{
    public function __construct(private readonly ProfileMatcher $matcher) {}

    /** Onboarding sihirbazı (çatallanma + sorular). */
    public function index()
    {
        $operators = Operator::where('is_active', true)
            ->orderBy('name')
            ->get(['name', 'slug']);

        return view('mobile.onboarding', compact('operators'));
    }

    /**
     * Profile göre eşleşen tarifeler + (taşımada) tasarruf hesabı.
     * Yalnızca giriş yapmış kullanıcıya açıktır (auth middleware).
     */
    public function results(Request $request)
    {
        // Query'de cevap yoksa kayıtlı profili kullan (ör. /mobil/sonuc'a düz geliş).
        $profile = $request->filled('intent')
            ? OnboardingProfile::fromArray($request->all())
            : optional(Auth::user()->profile)->toOnboarding();

        // Profil yoksa (cevap da yok, kayıt da yok) → önce sihirbazı tamamlasın.
        if (! $profile) {
            return redirect()->route('mobile.onboarding');
        }

        // Yeni bir tamamlama geldiyse kalıcı kayda işle (upsert).
        if ($request->filled('intent')) {
            Profile::syncFromOnboarding(Auth::id(), $profile);
        }

        ['tariffs' => $tariffs, 'total' => $total, 'relaxed' => $relaxed] = $this->matcher->match($profile, 10);

        // Tasarruf: mevcut ödeme - önerilen tarife, yıllığa çevrili (yalnızca taşımada).
        $annualSavings = null;
        if ($profile->canShowSavings() && $tariffs->isNotEmpty()) {
            $best = (float) $tariffs->first()->effective_price;
            $diff = $profile->currentPayment - $best;
            $annualSavings = $diff > 0 ? (int) round($diff * 12) : null;
        }

        return view('mobile.results', [
            'profile' => $profile,
            'tariffs' => $tariffs,
            'total' => $total,
            'relaxed' => $relaxed,
            'annualSavings' => $annualSavings,
        ]);
    }

    /**
     * Profil Detay: kullanıcının kayıtlı profilini okunur biçimde gösterir.
     * Kaynak her zaman DB'dir (auth middleware). Profil yoksa "oluştur" durumu.
     */
    public function profile()
    {
        $stored = Auth::user()->profile;

        if (! $stored) {
            return view('mobile.profile', ['profile' => null, 'rows' => [], 'query' => null]);
        }

        $profile = $stored->toOnboarding();
        $operatorName = $profile->currentOperator
            ? Operator::where('slug', $profile->currentOperator)->value('name')
            : null;

        return view('mobile.profile', [
            'profile' => $profile,
            'rows' => $profile->describe($operatorName),
            'query' => $this->profileQuery($stored),
        ]);
    }

    /** Kayıtlı profili "Sonuçlar" linkine taşıyacak query string'e çevirir. */
    private function profileQuery(Profile $profile): string
    {
        $params = array_filter([
            'intent' => $profile->intent,
            'current_operator' => $profile->current_operator,
            'current_payment' => $profile->current_payment,
            'switch_reason' => $profile->switch_reason,
            'line_for' => $profile->line_for,
            'type' => $profile->type,
            'usage_data' => $profile->usage_data,
            'budget_max' => $profile->budget_max,
        ], fn ($v) => $v !== null && $v !== '');

        $params['flags'] = $profile->flags ?? [];

        return http_build_query($params);
    }
}
