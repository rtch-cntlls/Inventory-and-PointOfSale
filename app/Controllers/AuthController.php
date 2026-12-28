<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/User.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = [];
$oldUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login'])) {
        $user = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $oldUsername = $user;

        if ($user === '') {
            $error['username'] = "Username or Email is required.";
        }
        if ($password === '') {
            $error['password'] = "Password is required.";
        }

        if (empty($error)) {
            $userModel = new User($pdo);
            $account = $userModel->findByUsernameOrEmail($user);

            $hash = (string) ($account['password_hash'] ?? '');
            $isValidPassword = $account !== null
                && (int) ($account['is_active'] ?? 1) === 1
                && $hash !== ''
                && password_verify($password, $hash);

            if ($isValidPassword) {
                $userModel->incrementLoginCount((int) $account['id']);

                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $account['id'];
                $_SESSION['username'] = (string) $account['username'];
                $_SESSION['full_name'] = (string) $account['full_name'];
                $_SESSION['role'] = (string) ($account['role'] ?? 'cashier');

                // Backward compatibility if any view still reads legacy keys
                $_SESSION['admin_id'] = (int) $account['id'];
                $_SESSION['fullname'] = (string) $account['full_name'];

                header("Location: /dashboard");
                exit();
            } else {
                $error['general'] = "Invalid username/email or password provided.";
            }
        }
    }
}

$pageTitle = "Login - Store Portal";
$contentView = realpath(__DIR__ . '/../../resources/views/pages/auth/login.php');
