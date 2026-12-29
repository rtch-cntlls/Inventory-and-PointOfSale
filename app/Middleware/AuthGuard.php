<?php

declare(strict_types=1);

final class AuthGuard
{
    public static function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            session_start();
        }
    }

    public static function isAuthenticated(): bool
    {
        self::ensureSession();

        $userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
        return is_numeric($userId) && (int) $userId > 0;
    }

    public static function currentRole(): string
    {
        self::ensureSession();
        return strtolower((string) ($_SESSION['role'] ?? ''));
    }

    /**
     * @param string[] $allowedRoles Empty array means any logged-in user.
     */
    public static function enforce(array $allowedRoles = [], string $loginRoute = '/login'): void
    {
        if (!self::isAuthenticated()) {
            $requestedUri = (string) ($_SERVER['REQUEST_URI'] ?? '/dashboard');
            if (str_starts_with($requestedUri, '/') && !str_starts_with($requestedUri, '//')) {
                $_SESSION['intended_url'] = $requestedUri;
            }

            header('Location: ' . $loginRoute);
            exit;
        }

        if (!empty($allowedRoles)) {
            $role = self::currentRole();
            $normalized = array_map('strtolower', $allowedRoles);

            if (!in_array($role, $normalized, true)) {
                $helperPath = dirname(__DIR__) . '/Helpers/HttpError.php';
                if (!class_exists('HttpError', false) && is_file($helperPath)) {
                    require_once $helperPath;
                }

                if (class_exists('HttpError', false)) {
                    HttpError::render(403);
                }

                http_response_code(403);
                echo '403 Forbidden - You do not have permission to access this module.';
                exit;
            }
        }
    }
}
