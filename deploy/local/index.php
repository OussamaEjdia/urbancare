<?php

use App\Http\Requests\Report\StoreReportRequest;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use UrbanCare\Container\RequireReportPhoto;
use UrbanCare\Container\ServiceRoutes;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../deploy/local/WebRuntime.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->bind(StoreReportRequest::class, RequireReportPhoto::class);
$app->make(Kernel::class)->prependMiddleware(ServiceRoutes::class);

$app->handleRequest(Request::capture());
