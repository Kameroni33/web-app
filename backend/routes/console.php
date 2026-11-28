<?php

use App\Money\ExchangeRates;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('money:fetch-rates {--days=14 : How many days back to fetch}', function (ExchangeRates $rates) {
    $saved = $rates->fetch((int) $this->option('days'));
    $this->info("Saved {$saved} exchange rates.");
})->purpose('Download USD/CAD rates from the Bank of Canada');

// The Bank of Canada publishes each business day around 16:30 Eastern.
Schedule::command('money:fetch-rates')->dailyAt('22:00')->withoutOverlapping();
