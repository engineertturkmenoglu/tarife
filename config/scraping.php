<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Headless tarayıcı (Panther) için Selenium/Chrome adresi
    |--------------------------------------------------------------------------
    | Docker'daki chrome container'ı. Boşsa Panther yerel Chrome'u dener.
    */
    'selenium_url' => env('SELENIUM_URL'), // ör. http://chrome:4444/wd/hub

    /*
    |--------------------------------------------------------------------------
    | Operatör bazlı kaynak ayarları
    |--------------------------------------------------------------------------
    | api_url tanımlanırsa adapter gizli JSON API'den çeker; tanımlanmazsa
    | geliştirme fixture'ından okur (storage/app/fixtures/*.json).
    */
    'turk_telekom' => [
        'api_url' => env('TT_API_URL'),
        // Klasik server-render HTML; tarifeler .card.v2 kartlarında, ?page=N ile sayfalı (DomCrawler).
        'source_url' => 'https://bireysel.turktelekom.com.tr/mobil/yeni-musteri-tarife-ve-paketleri/faturali-tarifeler',
        // Faturasız: yalnızca "Ana Paketler" (ek/yardımcı paketler hariç). Fiyatlar dönem
        // bazlı (28/90/360 günlük) gelir; adapter aylığa normalize eder.
        'prepaid_url' => 'https://bireysel.turktelekom.com.tr/mobil/yeni-musteri-tarife-ve-paketleri/faturasiz-paketler?pcat=Ana%20Paketler',
    ],

    'turkcell' => [
        'api_url' => env('TURKCELL_API_URL'),
        // Next.js sayfası; tarife verisi gömülü __NEXT_DATA__ içinde gelir (canlı çekim).
        // Faturasız (hazır kart) aynı sayfanın ?paymentType=hazir-kart varyantıdır.
        'source_url' => 'https://www.turkcell.com.tr/trc/turkcellli-olmak/paket-secimi',
        'prepaid_url' => 'https://www.turkcell.com.tr/trc/turkcellli-olmak/paket-secimi?paymentType=hazir-kart',
    ],

    'vodafone' => [
        'api_url' => env('VODAFONE_API_URL'),
        // Next.js App Router sayfası; tarife verisi RSC akışında (self.__next_f) gelir (canlı çekim).
        'source_url' => 'https://www.vodafone.com.tr/numara-tasima-yeni-hat/tarifeler/MNP/postpaid/ALL',
        'prepaid_url' => 'https://www.vodafone.com.tr/numara-tasima-yeni-hat/tarifeler/MNP/prepaid/ALL',
    ],
];
