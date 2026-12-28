<?php

require_once __DIR__ . '/../../config/database.php';

$search         = trim((string) ($_GET['search'] ?? ''));
$paymentFilter  = strtolower(trim((string) ($_GET['payment'] ?? '')));
$statusFilter   = strtolower(trim((string) ($_GET['status'] ?? '')));
$rangeDays      = (int) ($_GET['range'] ?? 30);
if (!in_array($rangeDays, [7, 15, 30, 90, 0], true)) {
    $rangeDays = 30;
}

$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$summary = [
    'gross_revenue'  => 0.0,
    'gross_profit'   => 0.0,
    'order_count'    => 0,
    'units_sold'     => 0,
    'cash_revenue'   => 0.0,
    'credit_revenue' => 0.0,
];

$salesRows   = [];
$totalRows   = 0;
$totalPages  = 1;
$dbError     = false;
$salesCards  = [];

function formatSalesCompactPhp(float $amount, bool $withSign = false): string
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

function formatSalesExactPhp(float $amount, bool $withSign = false): string
{
    $sign = '';
    if ($amount < 0) {
        $sign = '-';
    } elseif ($withSign && $amount > 0) {
        $sign = '+';
    }

    return $sign . '₱' . number_format(abs($amount), 2);
}

$where  = [];
$params = [];

if ($rangeDays > 0) {
    $where[] = 's.sold_at >= DATE_SUB(NOW(), INTERVAL :range_days DAY)';
    $params['range_days'] = $rangeDays;
}

if ($paymentFilter !== '' && $paymentFilter !== 'all') {
    $where[] = 'LOWER(s.payment_method) = :payment_method';
    $params['payment_method'] = $paymentFilter;
}

if ($statusFilter !== '' && $statusFilter !== 'all') {
    $where[] = 'LOWER(s.payment_status) = :payment_status';
    $params['payment_status'] = $statusFilter;
} else {
    $where[] = "s.payment_status NOT IN ('voided', 'refunded')";
}

if ($search !== '') {
    $where[] = '(p.name LIKE :search OR p.sku LIKE :search OR s.receipt_no LIKE :search OR s.customer_name LIKE :search)';
    $params['search'] = '%' . $search . '%';
}

$whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

try {
    $summarySql = "
        SELECT
            COALESCE(SUM(si.line_total), 0) AS gross_revenue,
            COALESCE(SUM(si.line_total - (COALESCE(p.cost_price, 0) * si.qty_sold)), 0) AS gross_profit,
            COUNT(DISTINCT s.id) AS order_count,
            COALESCE(SUM(si.qty_sold), 0) AS units_sold,
            COALESCE(SUM(CASE WHEN LOWER(s.payment_method) = 'cash' THEN si.line_total ELSE 0 END), 0) AS cash_revenue,
            COALESCE(SUM(CASE WHEN LOWER(s.payment_method) = 'credit' THEN si.line_total ELSE 0 END), 0) AS credit_revenue
        FROM sale_items si
        JOIN sales s ON s.id = si.sale_id
        JOIN products p ON p.id = si.product_id
        {$whereSql}
    ";
    $summaryStmt = $pdo->prepare($summarySql);
    $summaryStmt->execute($params);
    $summaryRow = $summaryStmt->fetch(PDO::FETCH_ASSOC);
    if ($summaryRow) {
        $summary = [
            'gross_revenue'  => (float) ($summaryRow['gross_revenue'] ?? 0),
            'gross_profit'   => (float) ($summaryRow['gross_profit'] ?? 0),
            'order_count'    => (int) ($summaryRow['order_count'] ?? 0),
            'units_sold'     => (int) ($summaryRow['units_sold'] ?? 0),
            'cash_revenue'   => (float) ($summaryRow['cash_revenue'] ?? 0),
            'credit_revenue' => (float) ($summaryRow['credit_revenue'] ?? 0),
        ];
    }

    $countSql = "
        SELECT COUNT(*)
        FROM sale_items si
        JOIN sales s ON s.id = si.sale_id
        JOIN products p ON p.id = si.product_id
        {$whereSql}
    ";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalRows  = (int) ($countStmt->fetchColumn() ?? 0);
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    if ($page > $totalPages) {
        $page   = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    $listSql = "
        SELECT
            si.id AS item_id,
            s.id AS sale_id,
            s.receipt_no,
            s.sold_at,
            s.payment_method,
            s.payment_status,
            s.customer_name,
            p.id AS product_id,
            p.name AS product_name,
            p.sku,
            p.product_img,
            COALESCE(p.unit, 'pc') AS unit,
            si.qty_sold,
            si.unit_price,
            si.line_total,
            (si.line_total - (COALESCE(p.cost_price, 0) * si.qty_sold)) AS line_profit
        FROM sale_items si
        JOIN sales s ON s.id = si.sale_id
        JOIN products p ON p.id = si.product_id
        {$whereSql}
        ORDER BY s.sold_at DESC, si.id DESC
        LIMIT :limit OFFSET :offset
    ";
    $listStmt = $pdo->prepare($listSql);
    foreach ($params as $key => $val) {
        $type = is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $listStmt->bindValue(':' . $key, $val, $type);
    }
    $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $salesRows = $listStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\PDOException $e) {
    $dbError = true;
    error_log('Sales history query error: ' . $e->getMessage());
}

$grossRev    = (float) ($summary['gross_revenue'] ?? 0);
$grossProfit = (float) ($summary['gross_profit'] ?? 0);
$orderCount  = (int) ($summary['order_count'] ?? 0);
$unitsSold   = (int) ($summary['units_sold'] ?? 0);
$cashRev     = (float) ($summary['cash_revenue'] ?? 0);
$creditRev   = (float) ($summary['credit_revenue'] ?? 0);
$marginPct   = $grossRev > 0 ? ($grossProfit / $grossRev) * 100 : 0.0;

$salesCards = [
    [
        'label'        => 'Gross Revenue',
        'icon'         => 'bi-layout-sidebar-inset-reverse',
        'icon_class'   => 'bg-primary-subtle text-primary',
        'value'        => formatSalesCompactPhp($grossRev),
        'exact_value'  => formatSalesExactPhp($grossRev),
        'value_class'  => 'text-dark',
        'meta'         => number_format($orderCount) . ' orders · ' . number_format($unitsSold) . ' units',
        'meta_html'    => null,
        'tooltip_sign' => false,
    ],
    [
        'label'        => 'Realized Gross Profit',
        'icon'         => 'bi-bar-chart-fill',
        'icon_class'   => 'bg-success-subtle text-success',
        'value'        => formatSalesCompactPhp($grossProfit, true),
        'exact_value'  => formatSalesExactPhp($grossProfit, true),
        'value_class'  => $grossProfit >= 0 ? 'text-success' : 'text-danger',
        'meta'         => number_format($marginPct, 1) . '% margin vs. cost',
        'meta_html'    => null,
        'tooltip_sign' => true,
    ],
    [
        'label'        => 'Cash Sales',
        'icon'         => 'bi-wallet-fill',
        'icon_class'   => 'bg-secondary-subtle text-dark',
        'value'        => formatSalesCompactPhp($cashRev),
        'exact_value'  => formatSalesExactPhp($cashRev),
        'value_class'  => 'text-dark',
        'meta'         => 'Settled immediately at counter',
        'meta_html'    => null,
        'tooltip_sign' => false,
    ],
    [
        'label'        => 'Credit Sales',
        'icon'         => 'bi-credit-card-fill',
        'icon_class'   => 'bg-danger-subtle text-danger',
        'value'        => formatSalesCompactPhp($creditRev),
        'exact_value'  => formatSalesExactPhp($creditRev),
        'value_class'  => 'text-dark',
        'meta'         => null,
        'meta_html'    => 'Tracked in <a href="/debtors" class="text-decoration-none fw-medium text-dark">Debtors &amp; Credit</a>',
        'tooltip_sign' => false,
    ],
];

$pageTitle   = 'Sales History - Store Portal';
$contentView = realpath(__DIR__ . '/../../resources/views/pages/sales/index.php');

require_once __DIR__ . '/../../resources/views/layouts/app.php';
