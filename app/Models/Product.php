<?php
// app/Models/Product.php

class Product {
    private PDO $db;

    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM product")->fetchColumn();
    }

    public function getRecent(int $limit = 3): array {
        $stmt = $this->db->prepare("SELECT Product_ID, Name, Category, Price, Stock, Product_Img FROM product ORDER BY Product_ID DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAll(): array {
        return $this->db->query("SELECT * FROM product ORDER BY Product_ID DESC")->fetchAll();
    }
}