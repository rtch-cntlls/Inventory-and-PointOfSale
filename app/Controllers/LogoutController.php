<?php

declare(strict_types=1);

// Load AuthGuard and optional HTTP error renderer for guarded session teardown.
require_once __DIR__ . '/../Middleware/AuthGuard.php';
$httpErrorPath = __DIR__ . '/../Helpers/HttpError.php';
if (is_file($httpErrorPath)) {
    require_once $httpErrorPath;
}

// Generate a short reference ID for server logs so failures stay traceable without leaking internals.
$makeErrorRef = static function (): string {
    try {
        return 'LGO-' . strtoupper(bin2hex(random_bytes(4)));
    } catch (Throwable $e) {
        return 'LGO-' . strtoupper(substr(md5((string) microtime(true)), 0, 8));
    }
};

try {
    AuthGuard::ensureSession();

    // Require POST + constant-time CSRF token verification to prevent logout CSRF.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $submittedToken = (string) ($_POST['csrf_token'] ?? '');
        $sessionToken   = (string) ($_SESSION['csrf_token'] ?? '');

        if ($sessionToken !== '' && hash_equals($sessionToken, $submittedToken)) {
            // Clear session superglobal before tearing down cookies and storage.
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                $cookieCleared = setcookie(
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

                if (!$cookieCleared) {
                    error_log('Logout warning: failed to expire session cookie.');
                }
            }

            if (session_status() === PHP_SESSION_ACTIVE && !session_destroy()) {
                throw new RuntimeException('session_destroy() returned false.');
            }
        }
    }
} catch (Throwable $e) {
    $refId = $makeErrorRef();
    error_log("Logout error [{$refId}]: " . $e->getMessage());

    // Best-effort local state wipe so a failed destroy does not keep an active array.
    $_SESSION = [];

    if (!headers_sent() && class_exists('HttpError')) {
        HttpError::render(500, 'Unable to complete sign-out cleanly.', $refId);
    }
}

if (!headers_sent()) {
    header('Location: /');
}
exit();
