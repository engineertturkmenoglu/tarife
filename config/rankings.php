<?php

/*
|--------------------------------------------------------------------------
| "Enler" tanımları
|--------------------------------------------------------------------------
| Her giriş bir "en" listesidir: metrik (sort) + yön + filtreler.
| Yeni bir "en" eklemek için buraya bir blok eklemek yeterli — kod yazılmaz.
|
| filters: [alan, operatör, değer]
|   operatörler: =, !=, >, <, >=, <=, contains (json dizi içinde arar), not_null
| sort: [alan, 'asc'|'desc']
| unlimited_first: sınırsız internetli tarifeler listenin başına alınsın mı
*/

return [
    'en-ucuz' => [
        'title' => 'En Ucuz Tarifeler',
        'description' => 'Aylık ödeyeceğin tutara göre en uygun tarifeler.',
        'sort' => ['effective_price', 'asc'],
        'filters' => [],
    ],

    'gb-basina-en-ucuz' => [
        'title' => 'GB Başına En Ucuz',
        'description' => '1 GB internetin en hesaplı olduğu tarifeler (en adil kıyas).',
        'sort' => ['price_per_gb', 'asc'],
        'filters' => [
            ['price_per_gb', 'not_null', null],
        ],
    ],

    'en-cok-internet' => [
        'title' => 'En Çok İnternet Veren',
        'description' => 'GB olarak en bol internet sunan tarifeler.',
        'sort' => ['internet_gb', 'desc'],
        'filters' => [],
        'unlimited_first' => true,
    ],

    'en-cok-dakika' => [
        'title' => 'En Çok Dakika Veren',
        'description' => 'Konuşma süresi en yüksek tarifeler.',
        'sort' => ['voice_minutes', 'desc'],
        'filters' => [],
    ],

    'ogrenciye-en-uygun' => [
        'title' => 'Öğrenciye En Uygun',
        'description' => 'Öğrencilere yönelik, GB başına en hesaplı tarifeler.',
        'sort' => ['price_per_gb', 'asc'],
        'filters' => [
            ['target_audience', 'contains', 'ogrenci'],
        ],
    ],

    'gence-ozel' => [
        'title' => 'Gençlere Özel',
        'description' => '18-25 yaş tarifeleri arasında en iyiler.',
        'sort' => ['price_per_gb', 'asc'],
        'filters' => [
            ['target_audience', 'contains', 'genc'],
        ],
    ],

    'taahhutsuz-en-iyi' => [
        'title' => 'Taahhütsüz En İyi',
        'description' => 'Taahhüt istemeyen, GB başına en uygun tarifeler.',
        'sort' => ['price_per_gb', 'asc'],
        'filters' => [
            ['has_commitment', '=', false],
        ],
    ],

    '5g-en-uygun' => [
        'title' => '5G En Uygun',
        'description' => '5G destekli tarifeler arasında en hesaplısı.',
        'sort' => ['effective_price', 'asc'],
        'filters' => [
            ['has_5g', '=', true],
        ],
    ],
];
