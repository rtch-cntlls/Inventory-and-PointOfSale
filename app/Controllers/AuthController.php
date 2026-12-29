<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Helpers/HttpError.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = [];
$oldUsername = '';
$allowedRoles = ['admin', 'manager', 'cashier'];

$roleRedirects = [
    'admin'   => '/dashboard',
    'manager' => '/dashboard',
    'cashier' => '/pos',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $user        = trim((string) ($_POST['username'] ?? ''));
    $password    = (string) ($_POST['password'] ?? '');
    $oldUsername = $user;

    if ($user === '') {
        $error['username'] = 'Please enter your username or email address.';
    }
    if ($password === '') {
        $error['password'] = 'Please enter your password.';
    }

    if (empty($error)) {
        try {
            if (!isset($pdo) || !($pdo instanceof PDO)) {
                throw new RuntimeException('Database connection is not initialized.');
            }

            $userModel = new User($pdo);
            $account   = $userModel->findByUsernameOrEmail($user);

            $hash     = (string) ($account['password_hash'] ?? '');
            $isActive = (int) ($account['is_active'] ?? 0) === 1;
            $role     = strtolower(trim((string) ($account['role'] ?? '')));

            $hasAllowedRole  = in_array($role, $allowedRoles, true);
            $isValidPassword = $account !== null
                && $isActive
                && $hasAllowedRole
                && $hash !== ''
                && password_verify($password, $hash);

            if ($isValidPassword) {
                if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    if ($newHash !== false && method_exists($userModel, 'updatePasswordHash')) {
                        $userModel->updatePasswordHash((int) $account['id'], $newHash);
                    }
                }

                $userModel->incrementLoginCount((int) $account['id']);

                session_regenerate_id(true);
                $_SESSION['user_id']     = (int) $account['id'];
                $_SESSION['username']    = (string) $account['username'];
                $_SESSION['full_name']   = (string) $account['full_name'];
                $_SESSION['role']        = $role;
                $_SESSION['login_count'] = (int) ($account['login_count'] ?? 0) + 1;

                $_SESSION['admin_id'] = (int) $account['id'];
                $_SESSION['fullname'] = (string) $account['full_name'];

                $redirectTo = $roleRedirects[$role] ?? '/dashboard';
                $intended   = (string) ($_SESSION['intended_url'] ?? '');
                unset($_SESSION['intended_url']);

                if (
                    $intended !== ''
                    && str_starts_with($intended, '/')
                    && !str_starts_with($intended, '//')
                    && !preg_match('#^/(login|logout|index\.php)#i', $intended)
                ) {
                    $redirectTo = $intended;
                }

                header('Location: ' . $redirectTo);
                exit();
            }

            if ($account !== null && !$isActive) {
                $error['general'] = 'This account is currently disabled. Please contact your store administrator.';
            } elseif ($account !== null && !$hasAllowedRole) {
                $error['general'] = 'Your account role does not have portal sign-in access.';
            } else {
                $error['general'] = 'We could not sign you in. Check your username, email, and password and try again.';
            }
        } catch (PDOException $e) {
            $refId = 'AUTH-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
            error_log("AuthController DB error [{$refId}]: " . $e->getMessage());
            $error['general'] = "Sign-in is temporarily unavailable due to a database issue (Ref: {$refId}).";
        } catch (Throwable $e) {
            $refId = 'AUTH-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
            error_log("AuthController error [{$refId}]: " . $e->getMessage());
            $error['general'] = "Something went wrong while signing you in (Ref: {$refId}). Please try again.";
        }
    }
}

$pageTitle   = 'Login - Store Portal';
$contentView = realpath(__DIR__ . '/../../resources/views/pages/auth/login.php');
