<?php

class Product {
    private PDO $db;

    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM product")->fetchColumn();
    }

    private function buildFilterQuery(
        string $category = '',
        string $search = '',
        string $dateFrom = '',
        string $dateTo = ''
    ): array {
        $where = " WHERE 1=1";
        $params = [];

        if ($category !== '') {
            $where .= " AND Category = ?";
            $params[] = $category;
        }
        if ($search !== '') {
            $where .= " AND Name LIKE ?";
            $params[] = "%" . $search . "%";
        }
        if ($dateFrom !== '') {
            $where .= " AND DATE(Created_At) >= ?";
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where .= " AND DATE(Created_At) <= ?";
            $params[] = $dateTo;
        }

        return [$where, $params];
    }

    public function countFilteredProducts(
        string $category = '',
        string $search = '',
        string $dateFrom = '',
        string $dateTo = ''
    ): int {
        [$where, $params] = $this->buildFilterQuery($category, $search, $dateFrom, $dateTo);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM product" . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getFilteredProducts(
        string $category = '',
        string $search = '',
        string $dateFrom = '',
        string $dateTo = '',
        int $limit = 10,
        int $offset = 0
    ): array {
        [$where, $params] = $this->buildFilterQuery($category, $search, $dateFrom, $dateTo);
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = "SELECT * FROM product" . $where . " ORDER BY Product_ID DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);

        foreach ($params as $index => $param) {
            $stmt->bindValue($index + 1, $param, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM product WHERE Product_ID = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByIdWithStats(int $id): ?array {
        $sql = "SELECT
                    p.Product_ID,
                    p.Name AS Product_Name,
                    p.Category,
                    p.Description,
                    p.Product_Img,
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

    public function update(int $id, array $data): bool {
        $sql = "UPDATE product
                SET Name = ?,
                    Category = ?,
                    Price = ?,
                    Cost_Price = ?,
                    Profit = ?,
                    Stock = ?,
                    Product_Img = ?,
                    Description = ?
                WHERE Product_ID = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['name'],
            $data['category'],
            $data['price'],
            $data['cost'],
            $data['profit'],
            $data['stock'],
            $data['image'],
            $data['description'],
            $id
        ]);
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
