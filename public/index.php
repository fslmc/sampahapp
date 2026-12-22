<?php

declare(strict_types=1);

// Allow PHP's built-in server to serve static assets when invoked with public/index.php as router script.
if (PHP_SAPI === 'cli-server') {
    $requestedFile = __DIR__ . (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if (is_file($requestedFile)) {
        return false;
    }
}

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/Core/Autoloader.php';

use App\Core\Auth;
use App\Core\Autoloader;
use App\Core\Env;
use App\Core\Router;
use App\Core\View;

$autoloader = new Autoloader();
$autoloader->addNamespace('App', BASE_PATH . '/app');
$autoloader->register();

Env::load(BASE_PATH . '/.env');
Auth::startSession();

/** @var array<string, mixed> $appConfig */
$appConfig = require BASE_PATH . '/config/app.php';

date_default_timezone_set((string) (Env::get('APP_TIMEZONE') ?: ($appConfig['timezone'] ?? 'Asia/Jakarta')));

// Load layout helper functions (render_site_header, render_site_footer, e).
require BASE_PATH . '/app/Views/layouts/main.php';

$view = new View(BASE_PATH . '/app/Views', $appConfig);
$router = new Router($view);

$registerRoutes = require BASE_PATH . '/config/routes.php';
$registerRoutes($router);

$requestMethod = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');

$router->dispatch($requestMethod, $requestUri);
