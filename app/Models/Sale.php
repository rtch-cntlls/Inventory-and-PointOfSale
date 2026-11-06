<?php

class Sale {
    private PDO $db;

    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function getTotalRevenue(): float {
        $result = $this->db->query("SELECT SUM(Subtotal) FROM sale_item")->fetchColumn();
        return (float) ($result ?? 0.00);
    }

    public function getRecentSales(int $limit = 5): array {
        $sql = "SELECT p.Name AS Product_Sold, si.Price AS Selling_Price, si.Qty_Sold AS Quantity_Sold, si.Subtotal AS Total_Amount, s.Sale_Date AS Date 
                FROM sale_item si
                JOIN sales s ON si.Sale_id = s.Sale_ID
                JOIN product p ON si.Product_ID = p.Product_ID
                ORDER BY s.Sale_Date DESC LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}