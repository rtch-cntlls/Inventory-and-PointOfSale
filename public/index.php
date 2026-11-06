<?php

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/bootstrap/app.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');

if ($uri === '' || strtolower($uri) === 'index.php' || strtolower($uri) === 'public/index.php') {
    require_once BASE_PATH . '/resources/views/auth/login.php';
    exit();
}

$routes = require_once BASE_PATH . '/routes/web.php';

if (array_key_exists($uri, $routes)) {
    $target = $routes[$uri];
    
    if (is_callable($target)) {
        $target();
    } else {
        require_once BASE_PATH . '/' . $target;
    }
} else {
    http_response_code(404);
    echo "<h1>404 Page Not Found</h1><p>The requested route <code>/" . htmlspecialchars($uri) . "</code> does not exist.</p>";
}