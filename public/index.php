<?php
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));
define('KASSI_PRIVATE', dirname(__DIR__, 2).'/kassi');
chdir(dirname(__DIR__));
if (! is_file(KASSI_PRIVATE.'/.env')) {
    http_response_code(503);
    exit;
}
if (file_exists($maintenance = KASSI_PRIVATE.'/storage/framework/maintenance.php')) {
    require $maintenance;
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->useEnvironmentPath(KASSI_PRIVATE);
$app->useStoragePath(KASSI_PRIVATE.'/storage');
$app->handleRequest(Request::capture());
