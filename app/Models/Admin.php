<?php

class Admin {
    private PDO $db;

    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function findByUsername(string $username): ?array {
        $stmt = $this->db->prepare("SELECT * FROM admin WHERE Username = ?");
        $stmt->execute([$username]);
        $result = $stmt->fetch();
        
        return $result ?: null;
    }

    public function findByUsernameOrEmail(string $identifier): ?array {
        $stmt = $this->db->prepare("SELECT * FROM admin WHERE Username = ? OR Email = ? LIMIT 1");
        $stmt->execute([$identifier, $identifier]);
        $result = $stmt->fetch();
        
        return $result ?: null;
    }
}