<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$admin = [
    'full_name' => 'Store Admin',
    'username'  => 'admin',
    'email'     => 'admin@storeportal.local',
    'password'  => 'admin123',
    'role'      => 'admin',
    'is_active' => 1,
];

$passwordHash = password_hash($admin['password'], PASSWORD_DEFAULT);
if ($passwordHash === false) {
    fwrite(STDERR, "Failed to generate password hash.\n");
    exit(1);
}

$sql = "
    INSERT INTO `users` (
        `full_name`,
        `username`,
        `email`,
        `password_hash`,
        `role`,
        `is_active`
    ) VALUES (
        :full_name,
        :username,
        :email,
        :password_hash,
        :role,
        :is_active
    )
    ON DUPLICATE KEY UPDATE
        `full_name`     = VALUES(`full_name`),
        `email`         = VALUES(`email`),
        `password_hash` = VALUES(`password_hash`),
        `role`          = VALUES(`role`),
        `is_active`     = VALUES(`is_active`)
";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'full_name'     => $admin['full_name'],
        'username'      => $admin['username'],
        'email'         => $admin['email'],
        'password_hash' => $passwordHash,
        'role'          => $admin['role'],
        'is_active'     => $admin['is_active'],
    ]);

    echo "Admin user seeded successfully (username: {$admin['username']}).\n";
} catch (\PDOException $e) {
    fwrite(STDERR, "Seeder failed: " . $e->getMessage() . "\n");
    exit(1);
}
