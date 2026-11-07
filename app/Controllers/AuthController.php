<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/Admin.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = [];
$oldUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login'])) {
        $user = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $oldUsername = $user;

        if (empty($user)) {
            $error['username'] = "Username or Email is required.";
        }
        if (empty($password)) {
            $error['password'] = "Password is required.";
        }

        if (empty($error)) {
            $adminModel = new Admin($pdo);
            $admin = $adminModel->findByUsernameOrEmail($user);

            if ($admin && $password === $admin['Password']) {
                $adminModel->incrementLoginCount($admin['ID']);

                $_SESSION['admin_id'] = $admin['ID'];
                $_SESSION['username'] = $admin['Username'];
                $_SESSION['fullname'] = $admin['FullName'];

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

