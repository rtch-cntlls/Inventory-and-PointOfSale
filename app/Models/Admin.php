<?php

class User {
    private PDO $db;

    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function findByUsername(string $username): ?array {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }

    public function findByUsernameOrEmail(string $identifier): ?array {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1"
        );
        $stmt->execute([$identifier, $identifier]);
        return $stmt->fetch() ?: null;
    }

    public function incrementLoginCount(int $id): bool {
        $stmt = $this->db->prepare(
            "UPDATE users
             SET login_count = login_count + 1,
                 last_login_at = NOW()
             WHERE id = ?"
        );
        return $stmt->execute([$id]);
    }
}
