<?php

class Debt {
    private PDO $db;

    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM debts")->fetchColumn();
    }

    public function getRecent(int $limit = 3): array {
        $stmt = $this->db->prepare(
            "SELECT
                id,
                customer_name,
                total_amount,
                paid_amount,
                balance_due,
                status,
                created_at AS date
             FROM debts
             ORDER BY id DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
