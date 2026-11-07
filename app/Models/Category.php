<?php

class Category {
    private PDO $db;

    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM category")->fetchColumn();
    }

    public function getAll(): array {
        return $this->db->query("SELECT * FROM category ORDER BY Category_ID DESC")->fetchAll();
    }

    public function create(string $name): bool {
        $stmt = $this->db->prepare("INSERT INTO category (Category_Name) VALUES (?)");
        return $stmt->execute([$name]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM category WHERE Category_ID = ?");
        return $stmt->execute([$id]);
    }
}