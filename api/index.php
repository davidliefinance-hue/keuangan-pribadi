<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';
$storage = sys_get_temp_dir().'/keuangan-pribadi';

foreach (['app/private', 'app/public', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
    $path = $storage.'/'.$directory;
    if (! is_dir($path) && ! mkdir($path, 0700, true) && ! is_dir($path)) {
        throw new RuntimeException('Could not create Laravel runtime storage.');
    }
}

$app->useStoragePath($storage);
$app->booted(fn () => $app['url']->forceScheme('https'));
$app->handleRequest(Request::capture());
