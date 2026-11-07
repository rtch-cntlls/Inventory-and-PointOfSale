<?php

class Admin {
    private PDO $db;

    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function findByUsername(string $username): ?array {
        $stmt = $this->db->prepare("SELECT * FROM admin WHERE Username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }

    public function findByUsernameOrEmail(string $identifier): ?array {
        $stmt = $this->db->prepare("SELECT * FROM admin WHERE Username = ? OR Email = ? LIMIT 1");
        $stmt->execute([$identifier, $identifier]);
        return $stmt->fetch() ?: null;
    }

    public function incrementLoginCount(int $id): bool {
        $stmt = $this->db->prepare("UPDATE admin SET Login_Count = Login_Count + 1, Date = NOW() WHERE ID = ?");
        return $stmt->execute([$id]);
    }
}