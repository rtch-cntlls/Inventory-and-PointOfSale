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
        return $this->db->query(
            "SELECT Category_ID, Category_Name, Created_At
             FROM category
             ORDER BY Created_At DESC, Category_ID DESC"
        )->fetchAll();
    }

    public function create(string $name): bool {
        $stmt = $this->db->prepare(
            "INSERT INTO category (Category_Name, Created_At) VALUES (?, NOW())"
        );
        return $stmt->execute([$name]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM category WHERE Category_ID = ?");
        return $stmt->execute([$id]);
    }

    public function getPaginated(int $limit = 10, int $offset = 0): array {
        $limit  = max(1, $limit);
        $offset = max(0, $offset);

        $stmt = $this->db->prepare(
            "SELECT Category_ID, Category_Name, Created_At
            FROM category
            ORDER BY Created_At DESC, Category_ID DESC
            LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

}
