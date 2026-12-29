<?php

declare(strict_types=1);

// Load database connection, access guard, error renderer, and required models.
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Middleware/AuthGuard.php';
require_once __DIR__ . '/../Helpers/HttpError.php';
require_once __DIR__ . '/../Models/Category.php';

// Enforce authentication and allow admin, manager, and cashier roles on the POS terminal.
AuthGuard::enforce(['admin', 'manager', 'cashier'], '/');

// Resolve current role and compute fine-grained POS permissions.
$currentRole     = strtolower((string) AuthGuard::currentRole());
$canUsePos       = in_array($currentRole, ['admin', 'manager', 'cashier'], true);
$canRecordCredit = in_array($currentRole, ['admin', 'manager', 'cashier'], true);

if (!$canUsePos) {
    HttpError::render(403);
}

// Constant-time CSRF verification for checkout POST submissions.
$verifyCsrf = static function (): bool {
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    $postedToken  = (string) ($_POST['csrf_token'] ?? '');
    return $sessionToken !== '' && $postedToken !== '' && hash_equals($sessionToken, $postedToken);
};

// Generate a short reference ID for server logs and safe user-facing error messages.
$makeErrorRef = static function (): string {
    return 'POS-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
};

// Load singleton store settings (id = 1) with safe defaults.
$loadStoreConfig = static function (PDO $pdo): array {
    $config = [
        'store_name'            => 'Store Portal',
        'store_tagline'         => 'Counter checkout & credit ledger',
        'receipt_prefix'        => 'RCP-',
        'credit_enabled'        => 1,
        'require_customer_name' => 1,
        'default_credit_days'   => 30,
        'max_credit_limit'      => 0.0,
    ];

    try {
        $cfgStmt = $pdo->query(
            "SELECT
                store_name,
                store_tagline,
                receipt_prefix,
                credit_enabled,
                require_customer_name,
                default_credit_days,
                max_credit_limit
             FROM store_settings
             WHERE id = 1
             LIMIT 1"
        );
        $cfgRow = $cfgStmt ? $cfgStmt->fetch(PDO::FETCH_ASSOC) : false;
        if ($cfgRow) {
            $storeName = trim((string) ($cfgRow['store_name'] ?? ''));
            if ($storeName !== '') {
                $config['store_name'] = $storeName;
            }
            $config['store_tagline'] = (string) ($cfgRow['store_tagline'] ?? '');

            $rawPrefix = strtoupper(trim((string) ($cfgRow['receipt_prefix'] ?? 'RCP-')));
            if ($rawPrefix !== '' && preg_match('/^[A-Z0-9_-]{1,12}$/', $rawPrefix)) {
                $config['receipt_prefix'] = $rawPrefix;
            }

            $config['credit_enabled']        = (int) ($cfgRow['credit_enabled'] ?? 1);
            $config['require_customer_name'] = (int) ($cfgRow['require_customer_name'] ?? 1);
            $config['default_credit_days']   = max(1, min(365, (int) ($cfgRow['default_credit_days'] ?? 30)));
            $config['max_credit_limit']      = max(0.0, (float) ($cfgRow['max_credit_limit'] ?? 0.0));
        }
    } catch (Throwable $e) {
        error_log('POS store_settings load warning: ' . $e->getMessage());
    }

    return $config;
};

// Initialize Category model with error handling.
$categoryModel = null;

try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException('Database connection is not initialized.');
    }

    $categoryModel = new Category($pdo);
} catch (Throwable $e) {
    $refId = $makeErrorRef();
    error_log("PosController init error [{$refId}]: " . $e->getMessage());
    HttpError::render(503, 'POS database connection is currently unavailable.', $refId);
}

// Pull and clear one-time flash messages from the session.
$flashSuccess = '';
$flashError   = '';

if (!empty($_SESSION['pos_flash_success'])) {
    $flashSuccess = (string) $_SESSION['pos_flash_success'];
    unset($_SESSION['pos_flash_success']);
}
if (!empty($_SESSION['pos_flash_error'])) {
    $flashError = (string) $_SESSION['pos_flash_error'];
    unset($_SESSION['pos_flash_error']);
}

// Handle POS checkout inside a guarded PDO transaction.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    if (!$verifyCsrf()) {
        HttpError::render(403, 'Invalid or expired form token. Please refresh and try again.');
    }

    $rawCart        = json_decode((string) ($_POST['cart_json'] ?? '[]'), true);
    $paymentMethod  = ($_POST['payment_method'] ?? 'cash') === 'credit' ? 'credit' : 'cash';
    $customerName   = trim((string) ($_POST['customer_name'] ?? ''));
    $amountTendered = max(0.0, (float) ($_POST['amount_tendered'] ?? 0));
    $cashierId      = isset($_SESSION['user_id'])
        ? (int) $_SESSION['user_id']
        : (isset($_SESSION['auth_user_id']) ? (int) $_SESSION['auth_user_id'] : null);

    if (!is_array($rawCart) || empty($rawCart)) {
        $_SESSION['pos_flash_error'] = 'Your cart is empty. Add at least one item before checkout.';
        header('Location: /pos');
        exit();
    }

    if ($paymentMethod === 'credit' && !$canRecordCredit) {
        HttpError::render(403);
    }

    // Aggregate quantities per product ID to prevent duplicate-line overselling.
    $requestedQty = [];
    foreach ($rawCart as $item) {
        if (!is_array($item)) {
            continue;
        }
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

        $storeConfig = $loadStoreConfig($pdo);

        if ($paymentMethod === 'credit') {
            if ($storeConfig['credit_enabled'] !== 1) {
                throw new RuntimeException('Credit / utang sales are currently disabled in Settings.');
            }
            if ($storeConfig['require_customer_name'] === 1 && $customerName === '') {
                throw new RuntimeException('Customer name is required for credit / debt sales.');
            }
        }

        // Lock product rows with FOR UPDATE so concurrent checkouts cannot oversell stock.
        $placeholders = implode(',', array_fill(0, count($requestedQty), '?'));
        $stmt = $pdo->prepare(
            "SELECT id, name, cost_price, unit_price, tax_rate, stock_qty
             FROM products
             WHERE id IN ($placeholders) AND is_active = 1
             FOR UPDATE"
        );
        $stmt->execute(array_keys($requestedQty));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $productsById = [];
        foreach ($rows as $row) {
            $productsById[(int) $row['id']] = $row;
        }

        $lineItems      = [];
        $subtotalAmount = 0.0;
        $taxAmount      = 0.0;
        $totalAmount    = 0.0;

        foreach ($requestedQty as $pid => $qty) {
            if (!isset($productsById[$pid])) {
                throw new RuntimeException('One of the products no longer exists or is inactive.');
            }

            $row       = $productsById[$pid];
            $available = (int) $row['stock_qty'];
            if ($qty > $available) {
                throw new RuntimeException("Insufficient stock for {$row['name']} ({$available} left).");
            }

            $costPrice = (float) $row['cost_price'];
            $unitPrice = (float) $row['unit_price'];
            $taxRate   = (float) $row['tax_rate'];

            $lineSubtotal = round($unitPrice * $qty, 2);
            $lineTax      = round($lineSubtotal * ($taxRate / 100), 2);
            $lineTotal    = round($lineSubtotal + $lineTax, 2);
            $lineProfit   = round($lineSubtotal - ($costPrice * $qty), 2);

            $subtotalAmount = round($subtotalAmount + $lineSubtotal, 2);
            $taxAmount      = round($taxAmount + $lineTax, 2);
            $totalAmount    = round($totalAmount + $lineTotal, 2);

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

        if ($paymentMethod === 'credit' && $storeConfig['max_credit_limit'] > 0 && $totalAmount > $storeConfig['max_credit_limit']) {
            throw new RuntimeException(
                'Order total exceeds the max credit limit of ₱' . number_format($storeConfig['max_credit_limit'], 2) . '.'
            );
        }

        // Reject partial cash tenders when a non-zero amount is provided.
        if ($paymentMethod === 'cash' && $amountTendered > 0 && $amountTendered < $totalAmount) {
            throw new RuntimeException('Cash received is less than the order total.');
        }

        // Generate next receipt number scoped to the configured prefix.
        $prefix      = $storeConfig['receipt_prefix'];
        $likePattern = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $prefix) . '%';
        $seqStmt     = $pdo->prepare(
            "SELECT receipt_no
             FROM sales
             WHERE receipt_no LIKE :pattern
             ORDER BY id DESC
             LIMIT 1
             FOR UPDATE"
        );
        $seqStmt->execute([':pattern' => $likePattern]);
        $lastReceipt = (string) ($seqStmt->fetchColumn() ?? '');

        $nextSeq = 1;
        if ($lastReceipt !== '' && str_starts_with($lastReceipt, $prefix)) {
            $suffix = substr($lastReceipt, strlen($prefix));
            if (preg_match('/(\d+)$/', $suffix, $m)) {
                $nextSeq = ((int) $m[1]) + 1;
            }
        }
        $receiptNo = $prefix . str_pad((string) $nextSeq, 6, '0', STR_PAD_LEFT);

        $paymentStatus     = $paymentMethod === 'credit' ? 'unpaid' : 'paid';
        $effectiveTendered = $paymentMethod === 'cash'
            ? ($amountTendered > 0 ? $amountTendered : $totalAmount)
            : 0.00;
        $changeDue         = $paymentMethod === 'cash'
            ? round(max(0.0, $effectiveTendered - $totalAmount), 2)
            : 0.00;

        // Insert sale header.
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

        // Prepare line-item, stock deduction, and inventory movement statements.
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

        // Create credit/debt header and line items when payment method is credit.
        if ($paymentMethod === 'credit') {
            $dueDate    = date('Y-m-d', strtotime('+' . $storeConfig['default_credit_days'] . ' days'));
            $insertDebt = $pdo->prepare(
                "INSERT INTO debts (
                    sale_id, customer_name, total_amount, paid_amount, balance_due, status, due_date
                ) VALUES (?, ?, ?, 0.00, ?, 'pending', ?)"
            );
            $insertDebt->execute([
                $saleId,
                $customerName !== '' ? $customerName : 'Walk-in Customer',
                $totalAmount,
                $totalAmount,
                $dueDate,
            ]);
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

            $_SESSION['pos_flash_success'] = 'Credit recorded (' . $receiptNo . ') for ' . ($customerName !== '' ? $customerName : 'Walk-in Customer') . ' — ₱' . number_format($totalAmount, 2);
        } else {
            $_SESSION['pos_flash_success'] = 'Receipt ' . $receiptNo . ' completed — ₱' . number_format($totalAmount, 2);
        }

        $pdo->commit();
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['pos_flash_error'] = $e->getMessage();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $refId = $makeErrorRef();
        error_log("POS checkout error [{$refId}]: " . $e->getMessage());
        $_SESSION['pos_flash_error'] = "Unable to complete checkout right now (Ref: {$refId}).";
    }

    header('Location: /pos');
    exit();
}

// Load active categories and filtered catalog items for the POS grid.
$categories       = [];
$products         = [];
$selectedCategory = trim((string) ($_GET['category'] ?? ''));
$search           = trim((string) ($_GET['search'] ?? ''));

try {
    $categories = $categoryModel->getAll();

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
        $like     = '%' . $search . '%';
        $sql     .= " AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ? OR p.brand LIKE ?)";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= " ORDER BY p.name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $refId = $makeErrorRef();
    error_log("POS catalog load error [{$refId}]: " . $e->getMessage());
    $flashError = "Unable to load POS catalog right now (Ref: {$refId}).";
}

// Load store branding & POS settings for the view.
$storeConfig = $loadStoreConfig($pdo);

// Render the POS terminal view.
$pageTitle = 'POS Terminal - ' . $storeConfig['store_name'];
require_once __DIR__ . '/../../resources/views/pages/pos/index.php';
