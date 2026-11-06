<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/Admin.php';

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

            if ($admin && password_verify($password, $admin['Password'])) {
                $_SESSION['username'] = $admin['Username'];
                header("Location: /dashboard");
                exit();
            } else {
                $error['general'] = "Invalid credentials provided.";
            }
        }
    }
}