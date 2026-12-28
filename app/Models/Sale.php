<?php

class Sale {
    private PDO $db;

    public function __construct(PDO $pdo) {
        $this->db = $pdo;
    }

    public function getTotalRevenue(): float {
        $stmt = $this->db->query(
            "SELECT COALESCE(SUM(total_amount), 0)
             FROM sales
             WHERE payment_status NOT IN ('voided', 'refunded')"
        );
        return (float) $stmt->fetchColumn();
    }

    public function getRecentSales(int $limit = 5): array {
        $sql = "SELECT
                    s.id AS sale_id,
                    s.receipt_no,
                    p.name AS product_sold,
                    si.unit_price AS selling_price,
                    si.qty_sold AS quantity_sold,
                    si.line_total AS total_amount,
                    si.line_profit,
                    s.payment_method,
                    s.payment_status,
                    s.sold_at AS date
                FROM sale_items si
                JOIN sales s ON si.sale_id = s.id
                JOIN products p ON si.product_id = p.id
                ORDER BY s.sold_at DESC, s.id DESC
                LIMIT ?";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
