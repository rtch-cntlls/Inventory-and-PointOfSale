<?php

declare(strict_types=1);

// Load database connection, access guard, and HTTP error helper.
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Middleware/AuthGuard.php';
require_once __DIR__ . '/../Helpers/HttpError.php';

// Enforce authentication and allow admin, manager, and cashier roles.
AuthGuard::enforce(['admin', 'manager', 'cashier'], '/');

$currentRole      = AuthGuard::currentRole();
$canRecordPayment = in_array($currentRole, ['admin', 'manager', 'cashier'], true);
$canSettleDebt    = in_array($currentRole, ['admin', 'manager'], true);

// Generate a short reference ID for server logs and safe banners.
$makeErrorRef = static function (): string {
    return 'DBT-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
};

// Format currency values in compact Philippine Peso notation for KPI cards.
function formatDebtCompactPhp(float $amount, bool $withSign = false): string
{
    $sign = '';
    if ($amount < 0) {
        $sign = '-';
    } elseif ($withSign && $amount > 0) {
        $sign = '+';
    }

    $abs = abs($amount);
    if ($abs >= 1_000_000) {
        $compact = number_format($abs / 1_000_000, 2) . 'M';
    } elseif ($abs >= 1_000) {
        $compact = number_format($abs / 1_000, 1) . 'K';
    } else {
        $compact = number_format($abs, 2);
    }

    return $sign . '₱' . $compact;
}

// Format exact currency values in Philippine Peso for tooltips.
function formatDebtExactPhp(float $amount, bool $withSign = false): string
{
    $sign = '';
    if ($amount < 0) {
        $sign = '-';
    } elseif ($withSign && $amount > 0) {
        $sign = '+';
    }

    return $sign . '₱' . number_format(abs($amount), 2);
}

// Constant-time CSRF verification for POST mutations.
$verifyCsrf = static function (): bool {
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    $postedToken  = (string) ($_POST['csrf_token'] ?? '');
    return $sessionToken !== '' && $postedToken !== '' && hash_equals($sessionToken, $postedToken);
};

// Pull and clear one-time flash messages.
$flashSuccess = '';
$flashError   = '';

if (!empty($_SESSION['debtors_flash_success'])) {
    $flashSuccess = (string) $_SESSION['debtors_flash_success'];
    unset($_SESSION['debtors_flash_success']);
}
if (!empty($_SESSION['debtors_flash_error'])) {
    $flashError = (string) $_SESSION['debtors_flash_error'];
    unset($_SESSION['debtors_flash_error']);
}

// Handle payment recording and full settlement inside a guarded transaction.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$verifyCsrf()) {
        HttpError::render(403, 'Invalid or expired form token. Please refresh and try again.');
    }

    $action = (string) ($_POST['action'] ?? '');
    $debtId = (int) ($_POST['debt_id'] ?? 0);

    if ($debtId <= 0) {
        $_SESSION['debtors_flash_error'] = 'Invalid credit ledger record.';
        header('Location: /debtors');
        exit();
    }

    if ($action === 'record_payment' || $action === 'mark_paid') {
        if ($action === 'mark_paid' && !$canSettleDebt) {
            HttpError::render(403);
        }
        if ($action === 'record_payment' && !$canRecordPayment) {
            HttpError::render(403);
        }

        $paymentAmount = (float) ($_POST['payment_amount'] ?? 0);

        try {
            if (!isset($pdo) || !($pdo instanceof PDO)) {
                throw new RuntimeException('Database connection is not initialized.');
            }

            $pdo->beginTransaction();

            // Lock the debt row to prevent concurrent overpayments.
            $debtStmt = $pdo->prepare(
                "SELECT id, sale_id, customer_name, total_amount, paid_amount, balance_due, status
                 FROM debts
                 WHERE id = :id
                 FOR UPDATE"
            );
            $debtStmt->bindValue(':id', $debtId, PDO::PARAM_INT);
            $debtStmt->execute();
            $debt = $debtStmt->fetch(PDO::FETCH_ASSOC);

            if (!$debt) {
                throw new RuntimeException('Debt record not found.');
            }

            $currentBalance = round((float) $debt['balance_due'], 2);
            $currentPaid    = round((float) $debt['paid_amount'], 2);
            $totalAmount    = round((float) $debt['total_amount'], 2);

            if ($currentBalance <= 0.00 || $debt['status'] === 'paid') {
                throw new RuntimeException('This credit balance is already settled.');
            }

            $applied = $action === 'mark_paid'
                ? $currentBalance
                : round($paymentAmount, 2);

            if ($applied <= 0.00) {
                throw new RuntimeException('Enter a payment amount greater than ₱0.00.');
            }
            if ($applied > $currentBalance) {
                throw new RuntimeException('Payment cannot exceed the remaining balance of ₱' . number_format($currentBalance, 2) . '.');
            }

            $newPaid    = round($currentPaid + $applied, 2);
            $newBalance = round(max(0.0, $totalAmount - $newPaid), 2);
            $newStatus  = $newBalance <= 0.00 ? 'paid' : 'partial';

            $updateDebt = $pdo->prepare(
                "UPDATE debts
                 SET paid_amount = :paid_amount,
                     balance_due = :balance_due,
                     status = :status
                 WHERE id = :id"
            );
            $updateDebt->execute([
                ':paid_amount' => $newPaid,
                ':balance_due' => $newBalance,
                ':status'      => $newStatus,
                ':id'          => $debtId,
            ]);

            // Keep linked sale payment_status in sync when the credit ticket is settled.
            if (!empty($debt['sale_id'])) {
                $saleStatus = $newBalance <= 0.00 ? 'paid' : 'partial';
                $updateSale = $pdo->prepare(
                    "UPDATE sales
                     SET payment_status = :status
                     WHERE id = :sale_id"
                );
                $updateSale->execute([
                    ':status'  => $saleStatus,
                    ':sale_id' => (int) $debt['sale_id'],
                ]);
            }

            $pdo->commit();

            $customerLabel = (string) ($debt['customer_name'] ?? 'Customer');
            $_SESSION['debtors_flash_success'] = $newBalance <= 0.00
                ? "Settled credit balance for {$customerLabel} (₱" . number_format($applied, 2) . ').'
                : "Recorded ₱" . number_format($applied, 2) . " payment for {$customerLabel}. Remaining: ₱" . number_format($newBalance, 2) . '.';
        } catch (RuntimeException $e) {
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['debtors_flash_error'] = $e->getMessage();
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $refId = $makeErrorRef();
            error_log("Debtors payment error [{$refId}]: " . $e->getMessage());
            $_SESSION['debtors_flash_error'] = "Unable to record payment right now (Ref: {$refId}).";
        }

        header('Location: /debtors');
        exit();
    }
}

// Normalize and validate query filters.
$search       = trim((string) ($_GET['search'] ?? ''));
$statusFilter = strtolower(trim((string) ($_GET['status'] ?? 'all')));
if (!in_array($statusFilter, ['all', 'pending', 'partial', 'paid'], true)) {
    $statusFilter = 'all';
}

$dateFilter = trim((string) ($_GET['date'] ?? ''));
if ($dateFilter !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
    $dateFilter = '';
}

$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$summary = [
    'total_accounts'  => 0,
    'open_accounts'   => 0,
    'total_credit'    => 0.0,
    'total_collected' => 0.0,
    'balance_due'     => 0.0,
];

$debts         = [];
$debtItemsById = [];
$debtorCards   = [];
$storeName     = 'Store Portal';
$totalRows     = 0;
$totalPages    = 1;
$dbError       = false;
$errorRef      = '';

// Build WHERE clauses with unique named placeholders.
$where  = [];
$params = [];

if ($statusFilter !== 'all') {
    $where[]          = 'LOWER(d.status) = :status';
    $params['status'] = $statusFilter;
}

if ($dateFilter !== '') {
    $where[]             = 'DATE(s.sold_at) = :sold_date';
    $params['sold_date'] = $dateFilter;
}

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(d.customer_name LIKE :search_customer OR s.receipt_no LIKE :search_receipt)';
    $params['search_customer'] = $like;
    $params['search_receipt']  = $like;
}

$whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$bindParams = static function (PDOStatement $stmt, array $params): void {
    foreach ($params as $key => $val) {
        $stmt->bindValue(':' . $key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
};

try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException('Database connection is not initialized.');
    }

    // Load store name from singleton store_settings (id = 1) for dynamic page titles.
    try {
        $settingsStmt = $pdo->query("SELECT store_name FROM store_settings WHERE id = 1 LIMIT 1");
        $settingsRow  = $settingsStmt ? $settingsStmt->fetch(PDO::FETCH_ASSOC) : false;
        $configuredName = trim((string) ($settingsRow['store_name'] ?? ''));
        if ($configuredName !== '') {
            $storeName = $configuredName;
        }
    } catch (Throwable $e) {
        error_log('DebtorsController store_settings load warning: ' . $e->getMessage());
    }

    // Load KPI summary totals for the active filter set.
    $summarySql = "
        SELECT
            COUNT(*) AS total_accounts,
            SUM(CASE WHEN LOWER(d.status) <> 'paid' THEN 1 ELSE 0 END) AS open_accounts,
            COALESCE(SUM(d.total_amount), 0) AS total_credit,
            COALESCE(SUM(d.paid_amount), 0) AS total_collected,
            COALESCE(SUM(d.balance_due), 0) AS balance_due
        FROM debts d
        LEFT JOIN sales s ON s.id = d.sale_id
        {$whereSql}
    ";
    $summaryStmt = $pdo->prepare($summarySql);
    $bindParams($summaryStmt, $params);
    $summaryStmt->execute();
    $summaryRow = $summaryStmt->fetch(PDO::FETCH_ASSOC);
    if ($summaryRow) {
        $summary = [
            'total_accounts'  => (int) ($summaryRow['total_accounts'] ?? 0),
            'open_accounts'   => (int) ($summaryRow['open_accounts'] ?? 0),
            'total_credit'    => (float) ($summaryRow['total_credit'] ?? 0),
            'total_collected' => (float) ($summaryRow['total_collected'] ?? 0),
            'balance_due'     => (float) ($summaryRow['balance_due'] ?? 0),
        ];
    }

    // Count matching rows and clamp page bounds.
    $countSql = "
        SELECT COUNT(*)
        FROM debts d
        LEFT JOIN sales s ON s.id = d.sale_id
        {$whereSql}
    ";
    $countStmt = $pdo->prepare($countSql);
    $bindParams($countStmt, $params);
    $countStmt->execute();
    $totalRows  = (int) ($countStmt->fetchColumn() ?? 0);
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    if ($page > $totalPages) {
        $page   = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    // Fetch paginated credit records with linked receipt metadata.
    $listSql = "
        SELECT
            d.id,
            d.sale_id,
            d.customer_name,
            d.total_amount,
            d.paid_amount,
            d.balance_due,
            d.status,
            s.receipt_no,
            s.sold_at,
            (SELECT COUNT(*) FROM debt_items di WHERE di.debt_id = d.id) AS item_count
        FROM debts d
        LEFT JOIN sales s ON s.id = d.sale_id
        {$whereSql}
        ORDER BY FIELD(LOWER(d.status), 'pending', 'partial', 'paid'), d.id DESC
        LIMIT :limit OFFSET :offset
    ";
    $listStmt = $pdo->prepare($listSql);
    $bindParams($listStmt, $params);
    $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $debts = $listStmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch line items for the visible debt rows so the receipt/item breakdown modal has full details.
    if (!empty($debts)) {
        $ids          = array_map(static fn(array $row): int => (int) $row['id'], $debts);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $itemsStmt    = $pdo->prepare(
            "SELECT
                di.debt_id,
                di.qty,
                di.unit_price,
                di.line_total,
                p.name AS product_name,
                p.sku
             FROM debt_items di
             LEFT JOIN products p ON p.id = di.product_id
             WHERE di.debt_id IN ({$placeholders})
             ORDER BY di.id ASC"
        );
        $itemsStmt->execute($ids);
        foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $itemRow) {
            $did = (int) $itemRow['debt_id'];
            $debtItemsById[$did][] = $itemRow;
        }
    }
} catch (Throwable $e) {
    $dbError  = true;
    $errorRef = $makeErrorRef();
    error_log("DebtorsController query error [{$errorRef}]: " . $e->getMessage());
}

$totalAccounts  = (int) ($summary['total_accounts'] ?? 0);
$openAccounts   = (int) ($summary['open_accounts'] ?? 0);
$totalCredit    = (float) ($summary['total_credit'] ?? 0);
$totalCollected = (float) ($summary['total_collected'] ?? 0);
$balanceDue     = (float) ($summary['balance_due'] ?? 0);
$collectionPct  = $totalCredit > 0 ? ($totalCollected / $totalCredit) * 100 : 0.0;

// Build KPI summary cards matching the Sales History card contract.
$debtorCards = [
    [
        'label'       => 'Outstanding Balance',
        'icon'        => 'bi-exclamation-circle-fill',
        'icon_class'  => 'bg-danger-subtle text-danger',
        'value'       => formatDebtCompactPhp($balanceDue),
        'exact_value' => formatDebtExactPhp($balanceDue),
        'value_class' => $balanceDue > 0 ? 'text-danger' : 'text-dark',
        'meta'        => number_format($openAccounts) . ' open accounts',
        'meta_html'   => null,
    ],
    [
        'label'       => 'Total Credit Issued',
        'icon'        => 'bi-credit-card-2-front-fill',
        'icon_class'  => 'bg-primary-subtle text-primary',
        'value'       => formatDebtCompactPhp($totalCredit),
        'exact_value' => formatDebtExactPhp($totalCredit),
        'value_class' => 'text-dark',
        'meta'        => 'All POS credit tickets',
        'meta_html'   => null,
    ],
    [
        'label'       => 'Collected Payments',
        'icon'        => 'bi-check-circle-fill',
        'icon_class'  => 'bg-success-subtle text-success',
        'value'       => formatDebtCompactPhp($totalCollected),
        'exact_value' => formatDebtExactPhp($totalCollected),
        'value_class' => 'text-success',
        'meta'        => number_format($collectionPct, 1) . '% collected vs. issued',
        'meta_html'   => null,
    ],
    [
        'label'       => 'Total Accounts',
        'icon'        => 'bi-people-fill',
        'icon_class'  => 'bg-secondary-subtle text-dark',
        'value'       => number_format($totalAccounts),
        'exact_value' => number_format($totalAccounts) . ' credit accounts',
        'value_class' => 'text-dark',
        'meta'        => 'Includes settled tickets',
        'meta_html'   => null,
    ],
];

$pageTitle   = 'Debtors & Credit - ' . $storeName;
$contentView = realpath(__DIR__ . '/../../resources/views/pages/debtors/index.php');

if ($contentView === false || !is_file($contentView)) {
    $refId = $makeErrorRef();
    error_log("Debtors view missing [{$refId}]");
    HttpError::render(500, 'Debtors view could not be loaded.', $refId);
}

require_once __DIR__ . '/../../resources/views/layouts/app.php';
