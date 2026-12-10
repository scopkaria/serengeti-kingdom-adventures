<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// This is a modified copy of Laravel's public/index.php for cPanel hosting where
// public_html (the web-served document root) sits *beside* the app code — in
// ../serengeti-app — rather than containing it. Deployed by .cpanel.yml, which
// copies this file over public_html/index.php after syncing public/ into place.
// See public/index.php for the canonical, unmodified version used everywhere else.

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../serengeti-app/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../serengeti-app/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../serengeti-app/bootstrap/app.php';

$app->handleRequest(Request::capture());
