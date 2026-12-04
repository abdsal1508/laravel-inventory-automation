<?php

use App\Services\CatalogSync;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('catalog:sync', function (CatalogSync $sync) {
    $url = config('services.catalog_url');
    if (!$url) {
        $this->error('CATALOG_URL is required');
        return 1;
    }
    $this->info('Records processed: '.$sync->run($url, (string) config('services.catalog_token')));
    return 0;
});
Schedule::command('catalog:sync')->everyFifteenMinutes()->withoutOverlapping();
