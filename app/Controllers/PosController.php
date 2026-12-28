<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/Category.php';

$categoryModel = new Category($pdo);
$categories = $categoryModel->getAll();

$flashSuccess = '';
$flashError = '';

if (!empty($_SESSION['pos_flash_success'])) {
    $flashSuccess = (string) $_SESSION['pos_flash_success'];
    unset($_SESSION['pos_flash_success']);
}
if (!empty($_SESSION['pos_flash_error'])) {
    $flashError = (string) $_SESSION['pos_flash_error'];
    unset($_SESSION['pos_flash_error']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $rawCart = json_decode((string) ($_POST['cart_json'] ?? '[]'), true);
    $paymentMethod = ($_POST['payment_method'] ?? 'cash') === 'credit' ? 'credit' : 'cash';
    $customerName = trim((string) ($_POST['customer_name'] ?? ''));
    $amountTendered = max(0.0, (float) ($_POST['amount_tendered'] ?? 0));
    $cashierId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

    if (!is_array($rawCart) || empty($rawCart)) {
        $_SESSION['pos_flash_error'] = 'Your cart is empty. Add at least one item before checkout.';
        header('Location: /pos');
        exit();
    }

    if ($paymentMethod === 'credit' && $customerName === '') {
        $_SESSION['pos_flash_error'] = 'Customer name is required for credit / debt sales.';
        header('Location: /pos');
        exit();
    }

    $requestedQty = [];
    foreach ($rawCart as $item) {
        $pid = (int) ($item['id'] ?? 0);
        $qty = (int) ($item['qty'] ?? 0);
        if ($pid > 0 && $qty > 0) {
            $requestedQty[$pid] = ($requestedQty[$pid] ?? 0) + $qty;
        }
    }

    if (empty($requestedQty)) {
        $_SESSION['pos_flash_error'] = 'Invalid cart items.';
        header('Location: /pos');
        exit();
    }

    try {
        $pdo->beginTransaction();

        $placeholders = implode(',', array_fill(0, count($requestedQty), '?'));
        $stmt = $pdo->prepare(
            "SELECT id, name, cost_price, unit_price, tax_rate, stock_qty
             FROM products
             WHERE id IN ($placeholders) AND is_active = 1
             FOR UPDATE"
        );
        $stmt->execute(array_keys($requestedQty));
        $rows = $stmt->fetchAll();

        $productsById = [];
        foreach ($rows as $row) {
            $productsById[(int) $row['id']] = $row;
        }

        $lineItems = [];
        $subtotalAmount = 0.0;
        $taxAmount = 0.0;
        $totalAmount = 0.0;

        foreach ($requestedQty as $pid => $qty) {
            if (!isset($productsById[$pid])) {
                throw new RuntimeException('One of the products no longer exists or is inactive.');
            }
            $row = $productsById[$pid];
            $available = (int) $row['stock_qty'];
            if ($qty > $available) {
                throw new RuntimeException("Insufficient stock for {$row['name']} ({$available} left).");
            }

            $costPrice = (float) $row['cost_price'];
            $unitPrice = (float) $row['unit_price'];
            $taxRate = (float) $row['tax_rate'];

            $lineSubtotal = round($unitPrice * $qty, 2);
            $lineTax = round($lineSubtotal * ($taxRate / 100), 2);
            $lineTotal = round($lineSubtotal + $lineTax, 2);
            $lineProfit = round($lineSubtotal - ($costPrice * $qty), 2);

            $subtotalAmount = round($subtotalAmount + $lineSubtotal, 2);
            $taxAmount = round($taxAmount + $lineTax, 2);
            $totalAmount = round($totalAmount + $lineTotal, 2);

            $lineItems[] = [
                'id'            => $pid,
                'qty'           => $qty,
                'cost_price'    => $costPrice,
                'unit_price'    => $unitPrice,
                'tax_amount'    => $lineTax,
                'line_total'    => $lineTotal,
                'line_profit'   => $lineProfit,
                'balance_after' => $available - $qty,
            ];
        }

        if ($paymentMethod === 'cash' && $amountTendered > 0 && $amountTendered < $totalAmount) {
            throw new RuntimeException('Cash received is less than the order total.');
        }

        $receiptNo = 'POS-' . date('YmdHis') . '-' . random_int(100, 999);
        $paymentStatus = $paymentMethod === 'credit' ? 'unpaid' : 'paid';
        $effectiveTendered = $paymentMethod === 'cash'
            ? ($amountTendered > 0 ? $amountTendered : $totalAmount)
            : 0.00;
        $changeDue = $paymentMethod === 'cash'
            ? round(max(0.0, $effectiveTendered - $totalAmount), 2)
            : 0.00;

        $insertSale = $pdo->prepare(
            "INSERT INTO sales (
                receipt_no, cashier_id, customer_name, payment_method, payment_status,
                subtotal_amount, discount_amount, tax_amount, total_amount,
                amount_tendered, change_due, sold_at
            ) VALUES (?, ?, ?, ?, ?, ?, 0.00, ?, ?, ?, ?, NOW())"
        );
        $insertSale->execute([
            $receiptNo,
            $cashierId,
            $customerName !== '' ? $customerName : null,
            $paymentMethod,
            $paymentStatus,
            $subtotalAmount,
            $taxAmount,
            $totalAmount,
            $effectiveTendered,
            $changeDue,
        ]);
        $saleId = (int) $pdo->lastInsertId();

        $insertSaleItem = $pdo->prepare(
            "INSERT INTO sale_items (
                sale_id, product_id, qty_sold, cost_price, unit_price,
                discount_amount, tax_amount, line_total, line_profit
            ) VALUES (?, ?, ?, ?, ?, 0.00, ?, ?, ?)"
        );
        $updateStock = $pdo->prepare(
            "UPDATE products
             SET stock_qty = stock_qty - ?
             WHERE id = ?"
        );
        $insertMovement = $pdo->prepare(
            "INSERT INTO inventory_movements (
                product_id, user_id, movement_type, qty_delta, balance_after,
                unit_cost, reference_type, reference_id
            ) VALUES (?, ?, ?, ?, ?, ?, 'sale', ?)"
        );

        $movementType = $paymentMethod === 'credit' ? 'credit_sale' : 'sale';

        foreach ($lineItems as $line) {
            $insertSaleItem->execute([
                $saleId,
                $line['id'],
                $line['qty'],
                $line['cost_price'],
                $line['unit_price'],
                $line['tax_amount'],
                $line['line_total'],
                $line['line_profit'],
            ]);
            $updateStock->execute([$line['qty'], $line['id']]);
            $insertMovement->execute([
                $line['id'],
                $cashierId,
                $movementType,
                -$line['qty'],
                $line['balance_after'],
                $line['cost_price'],
                $saleId,
            ]);
        }

        if ($paymentMethod === 'credit') {
            $insertDebt = $pdo->prepare(
                "INSERT INTO debts (
                    sale_id, customer_name, total_amount, paid_amount, balance_due, status
                ) VALUES (?, ?, ?, 0.00, ?, 'pending')"
            );
            $insertDebt->execute([$saleId, $customerName, $totalAmount, $totalAmount]);
            $debtId = (int) $pdo->lastInsertId();

            $insertDebtItem = $pdo->prepare(
                "INSERT INTO debt_items (debt_id, product_id, qty, unit_price, line_total)
                 VALUES (?, ?, ?, ?, ?)"
            );
            foreach ($lineItems as $line) {
                $insertDebtItem->execute([
                    $debtId,
                    $line['id'],
                    $line['qty'],
                    $line['unit_price'],
                    $line['line_total'],
                ]);
            }

            $_SESSION['pos_flash_success'] = 'Credit recorded (' . $receiptNo . ') for ' . $customerName . ' — ₱' . number_format($totalAmount, 2);
        } else {
            $_SESSION['pos_flash_success'] = 'Receipt ' . $receiptNo . ' completed — ₱' . number_format($totalAmount, 2);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['pos_flash_error'] = $e->getMessage();
    }

    header('Location: /pos');
    exit();
}

$selectedCategory = trim((string) ($_GET['category'] ?? ''));
$search = trim((string) ($_GET['search'] ?? ''));

$sql = "SELECT
            p.id,
            p.sku,
            p.barcode,
            p.name,
            p.brand,
            p.unit,
            p.pack_size,
            p.description,
            p.unit_price,
            p.stock_qty,
            p.reorder_level,
            p.product_img,
            c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.is_active = 1";
$params = [];

if ($selectedCategory !== '') {
    if (ctype_digit($selectedCategory)) {
        $sql .= " AND p.category_id = ?";
        $params[] = (int) $selectedCategory;
    } else {
        $sql .= " AND c.name = ?";
        $params[] = $selectedCategory;
    }
}
if ($search !== '') {
    $like = '%' . $search . '%';
    $sql .= " AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ? OR p.brand LIKE ?)";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= " ORDER BY p.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'POS Terminal - Store Portal';
require_once __DIR__ . '/../../resources/views/pages/pos/index.php';
