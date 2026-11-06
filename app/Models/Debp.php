<?php

class Debt {
    private PDO $db;

    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM debt")->fetchColumn();
    }

    public function getRecent(int $limit = 3): array {
        $stmt = $this->db->prepare("SELECT Customer_Name, Amount AS Total_Amount, Date FROM debt ORDER BY Debt_ID DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}