<?php

class Category {
    private PDO $db;

    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    }

    public function getAll(): array {
        return $this->db->query(
            "SELECT id, name, slug, description, image_path, sort_order, is_active, created_at, updated_at
             FROM categories
             ORDER BY sort_order ASC, name ASC, id DESC"
        )->fetchAll();
    }

    public function create(string $name, ?string $slug = null, ?string $description = null, ?string $imagePath = null, int $sortOrder = 0): bool {
        $slug = $slug ?? strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));

        $stmt = $this->db->prepare(
            "INSERT INTO categories (name, slug, description, image_path, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?, 1)"
        );
        return $stmt->execute([$name, $slug, $description, $imagePath, $sortOrder]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM categories WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getPaginated(int $limit = 10, int $offset = 0): array {
        $limit  = max(1, $limit);
        $offset = max(0, $offset);

        $stmt = $this->db->prepare(
            "SELECT id, name, slug, description, image_path, sort_order, is_active, created_at, updated_at
             FROM categories
             ORDER BY created_at DESC, id DESC
             LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
