<?php

declare(strict_types=1);

require_once __DIR__ . '/../Middleware/AuthGuard.php';

AuthGuard::ensureSession();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');
    $sessionToken   = (string) ($_SESSION['csrf_token'] ?? '');

    if ($sessionToken !== '' && hash_equals($sessionToken, $submittedToken)) {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'] ?: '/',
                    'domain'   => $params['domain'] ?: '',
                    'secure'   => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]
            );
        }

        session_destroy();
    }
}

header('Location: /');
exit();
