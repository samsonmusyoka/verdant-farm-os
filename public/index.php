<?php
declare(strict_types=1);

/**
 * Verdant Farm OS — front controller.
 * Every web and API request enters here. Static files are served directly
 * by the web server (or PHP's built-in server, see the cli-server guard).
 */
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $file = __DIR__ . $path;
    if ($path !== '/' && is_file($file)) {
        return false; // serve CSS, JS, video, posters and uploads verbatim
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\ErrorRenderer;
use App\Core\HttpException;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Router;
use App\Services\AnnouncementService;

// Publish scheduled announcements whose time has come (best effort, never blocks a request).
try {
    if (is_file(BASE_PATH . '/config/routes.php')) {
        AnnouncementService::publishDue();
    }
} catch (Throwable $e) {
    Logger::exception($e, ['job' => 'publishDue']);
}

$request = Request::capture();
Request::setInstance($request);

try {
    $routes = require BASE_PATH . '/config/routes.php';
    (new Router($routes))->dispatch($request);
} catch (HttpException $e) {
    ErrorRenderer::render($e, $request);
} catch (Throwable $e) {
    Logger::exception($e, ['path' => $request->path(), 'method' => $request->method()]);
    ErrorRenderer::render(new HttpException(500, 'An unexpected error occurred.'), $request);
}
