<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/bootstrap/app.php';
require_once BASE_PATH . '/app/Middleware/AuthGuard.php';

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
    http_response_code(404);
    echo "<h1>404 Page Not Found</h1><p>The requested route <code>/" . htmlspecialchars($uri, ENT_QUOTES, 'UTF-8') . "</code> does not exist.</p>";
    exit();
}

$entry = $routes[$uri];

if (is_array($entry)) {
    $target       = $entry['path'] ?? null;
    $requiresAuth = (bool) ($entry['auth'] ?? true);
    $allowedRoles = is_array($entry['roles'] ?? null) ? $entry['roles'] : [];
} else {
    $target       = $entry;
    $requiresAuth = ($uri !== 'login');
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

$targetRel = ltrim((string) $target, '/');
$projectRoot = realpath(BASE_PATH);
$fullPath = realpath(BASE_PATH . '/' . $targetRel);

if (
    $targetRel === ''
    || $projectRoot === false
    || $fullPath === false
    || !str_starts_with($fullPath, $projectRoot . DIRECTORY_SEPARATOR)
    || !is_file($fullPath)
) {
    http_response_code(500);
    echo 'Route target missing.';
    exit();
}

require_once $fullPath;
