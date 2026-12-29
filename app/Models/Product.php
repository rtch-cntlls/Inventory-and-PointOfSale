<?php

class Product {
    private PDO $db;

    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM products")->fetchColumn();
    }

    private function buildFilterQuery(
        string $category = '',
        string $search = '',
        string $dateFrom = '',
        string $dateTo = ''
    ): array {
        $where  = " WHERE 1=1";
        $params = [];

        if ($category !== '') {
            if (ctype_digit($category)) {
                $where .= " AND p.category_id = ?";
                $params[] = (int) $category;
            } else {
                $where .= " AND c.name = ?";
                $params[] = $category;
            }
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where .= " AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ? OR p.brand LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($dateFrom !== '') {
            $where .= " AND DATE(p.created_at) >= ?";
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where .= " AND DATE(p.created_at) <= ?";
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
        $sql = "SELECT COUNT(*)
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id" . $where;
        $stmt = $this->db->prepare($sql);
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
        $limit  = max(1, $limit);
        $offset = max(0, $offset);

        $sql = "SELECT
                    p.*,
                    c.name AS category_name
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id"
                . $where .
                " ORDER BY p.id DESC
                LIMIT ? OFFSET ?";

        $stmt = $this->db->prepare($sql);
        $index = 1;

        foreach ($params as $param) {
            $stmt->bindValue($index++, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }

        $stmt->bindValue($index++, $limit, PDO::PARAM_INT);
        $stmt->bindValue($index, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByIdWithStats(int $id): ?array {
        $sql = "SELECT
                    p.id,
                    p.category_id,
                    c.name AS category_name,
                    p.sku,
                    p.barcode,
                    p.name AS product_name,
                    p.brand,
                    p.unit,
                    p.pack_size,
                    p.description,
                    p.product_img,
                    p.stock_qty AS product_stock,
                    p.reorder_level,
                    p.cost_price,
                    p.unit_price AS product_price,
                    p.tax_rate,
                    p.is_active,
                    COALESCE(si.total_qty_sold, 0) AS total_quantity_sold,
                    COALESCE(si.total_revenue, 0) AS total_revenue,
                    COALESCE(si.total_profit, 0) AS total_profit,
                    COALESCE(di.total_debt_entries, 0) AS total_debt_count
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN (
                    SELECT
                        product_id,
                        SUM(qty_sold) AS total_qty_sold,
                        SUM(line_total) AS total_revenue,
                        SUM(line_profit) AS total_profit
                    FROM sale_items
                    GROUP BY product_id
                ) si ON si.product_id = p.id
                LEFT JOIN (
                    SELECT
                        product_id,
                        COUNT(*) AS total_debt_entries
                    FROM debt_items
                    GROUP BY product_id
                ) di ON di.product_id = p.id
                WHERE p.id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function getMovementSummary(int $productId): array {
        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS movement_count,
                COALESCE(SUM(CASE WHEN qty_delta > 0 THEN qty_delta ELSE 0 END), 0) AS total_in,
                COALESCE(SUM(CASE WHEN qty_delta < 0 THEN ABS(qty_delta) ELSE 0 END), 0) AS total_out,
                MAX(created_at) AS last_movement_at
             FROM inventory_movements
             WHERE product_id = ?"
        );
        $stmt->execute([$productId]);
        $row = $stmt->fetch();

        return [
            'movement_count'   => (int) ($row['movement_count'] ?? 0),
            'total_in'         => (int) ($row['total_in'] ?? 0),
            'total_out'        => (int) ($row['total_out'] ?? 0),
            'last_movement_at' => $row['last_movement_at'] ?? null,
        ];
    }

    public function getRecentMovements(int $productId, int $limit = 15): array {
        $limit = max(1, min(100, $limit));
        $stmt = $this->db->prepare(
            "SELECT
                m.id,
                m.movement_type,
                m.qty_delta,
                m.balance_after,
                m.unit_cost,
                m.reference_type,
                m.reference_id,
                m.notes,
                m.created_at,
                u.full_name AS actor_name,
                u.username AS actor_username
             FROM inventory_movements m
             LEFT JOIN users u ON u.id = m.user_id
             WHERE m.product_id = :product_id
             ORDER BY m.created_at DESC, m.id DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }


    public function addStockAndCost(int $id, int $stockToAdd, ?float $newCostPrice = null, ?int $userId = null, ?string $notes = null): bool {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "SELECT stock_qty, cost_price FROM products WHERE id = ? FOR UPDATE"
            );
            $stmt->execute([$id]);
            $product = $stmt->fetch();

            if (!$product) {
                $this->db->rollBack();
                return false;
            }

            $newStock = (int) $product['stock_qty'] + $stockToAdd;
            $costPrice = $newCostPrice ?? (float) $product['cost_price'];

            $update = $this->db->prepare(
                "UPDATE products
                 SET stock_qty = ?,
                     cost_price = ?
                 WHERE id = ?"
            );
            $update->execute([$newStock, $costPrice, $id]);

            $movement = $this->db->prepare(
                "INSERT INTO inventory_movements
                    (product_id, user_id, movement_type, qty_delta, balance_after, unit_cost, notes)
                 VALUES (?, ?, 'purchase', ?, ?, ?, ?)"
            );
            $movement->execute([$id, $userId, $stockToAdd, $newStock, $costPrice, $notes]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $data): bool {
        $sql = "UPDATE products
                SET category_id = ?,
                    sku = ?,
                    barcode = ?,
                    name = ?,
                    brand = ?,
                    description = ?,
                    unit = ?,
                    pack_size = ?,
                    cost_price = ?,
                    unit_price = ?,
                    tax_rate = ?,
                    stock_qty = ?,
                    reorder_level = ?,
                    product_img = ?,
                    is_active = ?
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['category_id'] ?? null,
            $data['sku'],
            $data['barcode'] ?? null,
            $data['name'],
            $data['brand'] ?? null,
            $data['description'] ?? null,
            $data['unit'] ?? 'pc',
            $data['pack_size'] ?? null,
            $data['cost_price'] ?? $data['cost'] ?? 0.00,
            $data['unit_price'] ?? $data['price'] ?? 0.00,
            $data['tax_rate'] ?? 0.00,
            $data['stock_qty'] ?? $data['stock'] ?? 0,
            $data['reorder_level'] ?? 10,
            $data['product_img'] ?? $data['image'] ?? null,
            $data['is_active'] ?? 1,
            $id,
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM products WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function create(array $data): bool {
        $sql = "INSERT INTO products (
                    category_id, sku, barcode, name, brand, description,
                    unit, pack_size, cost_price, unit_price, tax_rate,
                    stock_qty, reorder_level, product_img, is_active
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['category_id'] ?? null,
            $data['sku'],
            $data['barcode'] ?? null,
            $data['name'],
            $data['brand'] ?? null,
            $data['description'] ?? null,
            $data['unit'] ?? 'pc',
            $data['pack_size'] ?? null,
            $data['cost_price'] ?? $data['cost'] ?? 0.00,
            $data['unit_price'] ?? $data['price'] ?? 0.00,
            $data['tax_rate'] ?? 0.00,
            $data['stock_qty'] ?? $data['stock'] ?? 0,
            $data['reorder_level'] ?? 10,
            $data['product_img'] ?? $data['image'] ?? null,
            $data['is_active'] ?? 1,
        ]);
    }
}
