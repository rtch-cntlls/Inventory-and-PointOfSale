<?php

class User
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByUsernameOrEmail(string $login): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, username, email, password_hash, full_name, role, is_active, login_count, last_login_at
            FROM users
            WHERE username = :username OR email = :email
            LIMIT 1
        ");
        $stmt->execute([
            'username' => $login,
            'email'    => $login,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, username, email, full_name, role, is_active, login_count, last_login_at
            FROM users
            WHERE id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function incrementLoginCount(int $id): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET login_count = login_count + 1,
                last_login_at = NOW()
            WHERE id = :id
        ");

        return $stmt->execute(['id' => $id]);
    }

    public function updatePasswordHash(int $id, string $passwordHash): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET password_hash = :password_hash
            WHERE id = :id
        ");

        return $stmt->execute([
            'id'            => $id,
            'password_hash' => $passwordHash,
        ]);
    }
}
