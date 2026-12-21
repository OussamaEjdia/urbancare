<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Database\Seeders\PresentationDemoSeeder;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('urbancare:demo-seed', function () {
    require_once database_path('seeders/PresentationDemoSeeder.php');
    $this->call('db:seed', [
        '--class' => PresentationDemoSeeder::class,
        '--force' => true,
        '--no-interaction' => true,
    ]);
})->purpose('Create or refresh the local UrbanCare presentation demo data');

Artisan::command('urbancare:demo-reset', function () {
    require_once database_path('seeders/PresentationDemoSeeder.php');
    app(PresentationDemoSeeder::class)->reset();
})->purpose('Remove only the UrbanCare presentation demo extension');
