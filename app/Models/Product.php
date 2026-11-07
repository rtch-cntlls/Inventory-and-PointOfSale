<?php

class Product {
    private PDO $db;

    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM product")->fetchColumn();
    }

    public function getFilteredProducts(string $category = '', string $search = '', string $dateFrom = '', string $dateTo = ''): array {
        $sql = "SELECT * FROM product WHERE 1=1";
        $params = [];

        if (!empty($category)) {
            $sql .= " AND Category = ?";
            $params[] = $category;
        }
        if (!empty($search)) {
            $sql .= " AND Name LIKE ?";
            $params[] = "%" . $search . "%";
        }
        if (!empty($dateFrom)) {
            $sql .= " AND DATE(Product_ID) >= ?";
            $params[] = $dateFrom;
        }
        if (!empty($dateTo)) {
            $sql .= " AND DATE(Product_ID) <= ?";
            $params[] = $dateTo;
        }

        $sql .= " ORDER BY Product_ID DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findByIdWithStats(int $id): ?array {
        $sql = "SELECT 
                    p.Product_ID, 
                    p.Name AS Product_Name, 
                    p.Stock AS Product_Stock, 
                    p.InStock, 
                    p.Price AS Product_Price, 
                    COALESCE(p.Cost_Price, 0) AS Cost_Price,
                    COALESCE(SUM(s.Qty_Sold), 0) AS Total_Quantity_Sold,
                    COALESCE(COUNT(d.Customer_Name), 0) AS Total_Debt_Count
                FROM product p
                LEFT JOIN sale_item s ON p.Product_ID = s.Product_ID
                LEFT JOIN debt d ON p.Product_ID = d.Product_ID
                WHERE p.Product_ID = ?
                GROUP BY p.Product_ID";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function addStockAndProfit(int $id, int $stockToAdd, float $profit): bool {
        $stmt = $this->db->prepare("UPDATE product SET Stock = Stock + ?, InStock = InStock + ?, Profit = Profit + ? WHERE Product_ID = ?");
        return $stmt->execute([$stockToAdd, $stockToAdd, $profit, $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM product WHERE Product_ID = ?");
        return $stmt->execute([$id]);
    }

    public function create(array $data): bool {
        $sql = "INSERT INTO product (Name, Category, Price, Cost_Price, Profit, Stock, InStock, Product_Img, Description) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['name'],
            $data['category'],
            $data['price'],
            $data['cost'],
            $data['profit'],
            $data['stock'],
            $data['stock'],
            $data['image'],
            $data['description']
        ]);
    }
}