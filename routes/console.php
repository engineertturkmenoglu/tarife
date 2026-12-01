<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Otomatik tarife güncelleme
|--------------------------------------------------------------------------
| Tüm operatörleri günde 2 kez çeker (sabah 06:00 ve akşam 18:00).
| Üst üste binmeyi engeller ve hatayı loglar — bir çalışma uzarsa
| ikincisi başlamaz. Sunucuda tek bir cron yeterli:
|   * * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1
*/
Schedule::command('tariffs:scrape')
    ->twiceDaily(6, 18)
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();
