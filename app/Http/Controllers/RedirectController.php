<?php

namespace App\Http\Controllers;

use App\Models\Tariff;

class RedirectController extends Controller
{
    /**
     * Affiliate yönlendirmesi. Kullanıcı "Tarifeye Git" deyince buradan geçer;
     * ileride tıklama sayımı/komisyon takibi burada yapılır.
     */
    public function go(Tariff $tariff)
    {
        $url = $tariff->affiliate_url
            ?? $tariff->source_url
            ?? $tariff->operator->website_url;

        // TODO: tıklama kaydı (affiliate komisyon takibi) burada loglanacak

        return redirect()->away($url);
    }
}
