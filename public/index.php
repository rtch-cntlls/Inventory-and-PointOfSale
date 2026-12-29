<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/bootstrap/app.php';
require_once BASE_PATH . '/app/Middleware/AuthGuard.php';
require_once BASE_PATH . '/app/Helpers/HttpError.php';

set_exception_handler(static function (Throwable $e): void {
    $refId = 'ERR-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    error_log("Unhandled exception [{$refId}]: " . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    $code = $e instanceof PDOException ? 503 : 500;
    HttpError::render($code, null, $refId);
});

AuthGuard::ensureSession();

$uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = trim($uri, '/');

if ($uri === '' || strtolower($uri) === 'index.php' || strtolower($uri) === 'public/index.php') {
    if (AuthGuard::isAuthenticated()) {
        header('Location: /dashboard');
        exit();
    }

    require_once BASE_PATH . '/resources/views/auth/login.php';
    exit();
}

$routeConfig = require_once BASE_PATH . '/routes/web.php';
$routes = is_array($routeConfig['routes'] ?? null) ? $routeConfig['routes'] : $routeConfig;

if (!array_key_exists($uri, $routes)) {
    error_log("404 route miss for URI '/{$uri}'");
    HttpError::render(404);
}


$entry = $routes[$uri];

if (is_array($entry)) {
    $target       = $entry['path'] ?? null;
    $requiresAuth = (bool) ($entry['auth'] ?? true);
    $allowedRoles = is_array($entry['roles'] ?? null) ? $entry['roles'] : [];
} else {
    $target       = $entry;
    $requiresAuth = !in_array($uri, ['login', 'logout'], true);
    $allowedRoles = [];
}

if ($uri === 'login' && AuthGuard::isAuthenticated()) {
    header('Location: /dashboard');
    exit();
}

if ($requiresAuth) {
    AuthGuard::enforce($allowedRoles, '/');
}

if (is_callable($target)) {
    $target();
    exit();
}

$targetRel   = ltrim((string) $target, '/');
$projectRoot = realpath(BASE_PATH);
$fullPath    = realpath(BASE_PATH . '/' . $targetRel);

if (
    $targetRel === ''
    || $projectRoot === false
    || $fullPath === false
    || !str_starts_with($fullPath, $projectRoot . DIRECTORY_SEPARATOR)
    || !is_file($fullPath)
) {
    $refId = 'RTE-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    error_log("Route target missing [{$refId}] for URI '/{$uri}' -> '{$targetRel}'");
    HttpError::render(
        500,
        'This route is currently misconfigured on the server. Please notify your administrator.',
        $refId
    );
}

require_once $fullPath;
