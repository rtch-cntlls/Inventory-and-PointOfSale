<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Middleware/AuthGuard.php';
require_once __DIR__ . '/../Helpers/HttpError.php';

AuthGuard::enforce(['admin', 'manager'], '/');

$allowedRoles = ['admin', 'manager'];
$currentRole  = AuthGuard::currentRole();

if (!in_array($currentRole, $allowedRoles, true)) {
    HttpError::render(403);
}

$totalProducts     = 0;
$inventoryValue    = 0.0;
$totalSalesRevenue = 0.0;
$totalDebtors      = 0;
$totalCategories   = 0;
$recentSales       = [];
$recentProducts    = [];
$recentDebtors     = [];
$storeName         = 'Store Portal';
$dbError           = false;
$dbErrorRef        = null;

$growthWindows = [7, 15, 30];
$growthData = [
    'products'   => [],
    'revenue'    => [],
    'debtors'    => [],
    'categories' => [],
];
$chartSeries = [];

function computeWindowGrowth(PDO $pdo, string $sql, int $days): array
{
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'days_a'      => $days,
            'days_b'      => $days,
            'double_days' => $days * 2,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['current_val' => 0, 'previous_val' => 0];

        $current  = (float) ($row['current_val'] ?? 0);
        $previous = (float) ($row['previous_val'] ?? 0);

        if ($previous == 0.0) {
            if ($current == 0.0) {
                return ['percent' => 0.0, 'direction' => 'flat', 'label' => '0.0%'];
            }
            return ['percent' => 100.0, 'direction' => 'up', 'label' => 'New'];
        }

        $percent   = (($current - $previous) / abs($previous)) * 100;
        $direction = $percent > 0 ? 'up' : ($percent < 0 ? 'down' : 'flat');
        $sign      = $percent > 0 ? '+' : '';

        return [
            'percent'   => round($percent, 1),
            'direction' => $direction,
            'label'     => $sign . number_format($percent, 1) . '%',
        ];
    } catch (Throwable $e) {
        error_log('Dashboard growth window error (' . $days . 'd): ' . $e->getMessage());
        return ['percent' => 0.0, 'direction' => 'flat', 'label' => '0.0%'];
    }
}

function buildDailyChartSeries(PDO $pdo, int $days): array
{
    try {
        $startDate = (new DateTimeImmutable('today'))->modify('-' . ($days - 1) . ' days');
        $buckets = [];
        for ($i = 0; $i < $days; $i++) {
            $dt  = $startDate->modify('+' . $i . ' days');
            $key = $dt->format('Y-m-d');
            $buckets[$key] = [
                'date'           => $key,
                'label'          => $dt->format('M j'),
                'sales_revenue'  => 0.0,
                'products_added' => 0,
            ];
        }

        $fromSql = $startDate->format('Y-m-d 00:00:00');

        $salesStmt = $pdo->prepare("
            SELECT DATE(s.sold_at) AS day_key, COALESCE(SUM(si.line_total), 0) AS revenue
            FROM sale_items si
            JOIN sales s ON s.id = si.sale_id
            WHERE s.payment_status NOT IN ('voided', 'refunded')
              AND s.sold_at >= :from_date
            GROUP BY DATE(s.sold_at)
        ");
        $salesStmt->execute(['from_date' => $fromSql]);
        foreach ($salesStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = (string) ($row['day_key'] ?? '');
            if (isset($buckets[$key])) {
                $buckets[$key]['sales_revenue'] = (float) ($row['revenue'] ?? 0);
            }
        }

        $prodStmt = $pdo->prepare("
            SELECT DATE(created_at) AS day_key, COUNT(*) AS added_count
            FROM products
            WHERE created_at >= :from_date
            GROUP BY DATE(created_at)
        ");
        $prodStmt->execute(['from_date' => $fromSql]);
        foreach ($prodStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = (string) ($row['day_key'] ?? '');
            if (isset($buckets[$key])) {
                $buckets[$key]['products_added'] = (int) ($row['added_count'] ?? 0);
            }
        }

        return array_values($buckets);
    } catch (Throwable $e) {
        error_log('Dashboard chart series error (' . $days . 'd): ' . $e->getMessage());
        return [];
    }
}

function formatCompactStat(float $amount, string $prefix = ''): string
{
    $sign = $amount < 0 ? '-' : '';
    $abs  = abs($amount);

    if ($abs >= 1_000_000) {
        $formatted = number_format($abs / 1_000_000, 2) . 'M';
    } elseif ($abs >= 1_000) {
        $formatted = number_format($abs / 1_000, 1) . 'K';
    } else {
        $formatted = $prefix !== '' ? number_format($abs, 2) : number_format((int) round($abs));
    }

    return $sign . $prefix . $formatted;
}

function formatExactStat(float $amount, string $prefix = ''): string
{
    $sign      = $amount < 0 ? '-' : '';
    $abs       = abs($amount);
    $formatted = $prefix !== '' ? number_format($abs, 2) : number_format((int) round($abs));

    return $sign . $prefix . $formatted;
}

$sqlProductsGrowth = "
    SELECT
        COALESCE(SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL :days_a DAY) THEN 1 ELSE 0 END), 0) AS current_val,
        COALESCE(SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL :double_days DAY)
                           AND created_at < DATE_SUB(NOW(), INTERVAL :days_b DAY) THEN 1 ELSE 0 END), 0) AS previous_val
    FROM products
";

$sqlRevenueGrowth = "
    SELECT
        COALESCE(SUM(CASE WHEN s.sold_at >= DATE_SUB(NOW(), INTERVAL :days_a DAY) THEN si.line_total ELSE 0 END), 0) AS current_val,
        COALESCE(SUM(CASE WHEN s.sold_at >= DATE_SUB(NOW(), INTERVAL :double_days DAY)
                           AND s.sold_at < DATE_SUB(NOW(), INTERVAL :days_b DAY) THEN si.line_total ELSE 0 END), 0) AS previous_val
    FROM sale_items si
    JOIN sales s ON s.id = si.sale_id
    WHERE s.payment_status NOT IN ('voided', 'refunded')
";

$sqlDebtorsGrowth = "
    SELECT
        COALESCE(SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL :days_a DAY) THEN 1 ELSE 0 END), 0) AS current_val,
        COALESCE(SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL :double_days DAY)
                           AND created_at < DATE_SUB(NOW(), INTERVAL :days_b DAY) THEN 1 ELSE 0 END), 0) AS previous_val
    FROM debts
";

$sqlCategoriesGrowth = "
    SELECT
        COALESCE(SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL :days_a DAY) THEN 1 ELSE 0 END), 0) AS current_val,
        COALESCE(SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL :double_days DAY)
                           AND created_at < DATE_SUB(NOW(), INTERVAL :days_b DAY) THEN 1 ELSE 0 END), 0) AS previous_val
    FROM categories
";

try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException('Database connection is not initialized.');
    }

    // Load store name from singleton store_settings (id = 1) for dynamic page titles.
    try {
        $settingsStmt   = $pdo->query("SELECT store_name FROM store_settings WHERE id = 1 LIMIT 1");
        $settingsRow    = $settingsStmt ? $settingsStmt->fetch(PDO::FETCH_ASSOC) : false;
        $configuredName = trim((string) ($settingsRow['store_name'] ?? ''));
        if ($configuredName !== '') {
            $storeName = $configuredName;
        }
    } catch (Throwable $e) {
        error_log('DashboardController store_settings load warning: ' . $e->getMessage());
    }

    $totalProducts     = (int) ($pdo->query("SELECT COUNT(*) FROM products")->fetchColumn() ?? 0);
    $inventoryValue    = (float) ($pdo->query("SELECT COALESCE(SUM(unit_price * stock_qty), 0) FROM products")->fetchColumn() ?? 0);
    $totalSalesRevenue = (float) ($pdo->query("
        SELECT COALESCE(SUM(si.line_total), 0)
        FROM sale_items si
        JOIN sales s ON s.id = si.sale_id
        WHERE s.payment_status NOT IN ('voided', 'refunded')
    ")->fetchColumn() ?? 0);
    $totalDebtors      = (int) ($pdo->query("SELECT COUNT(*) FROM debts WHERE status IN ('pending', 'partial')")->fetchColumn() ?? 0);
    $totalCategories   = (int) ($pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn() ?? 0);

    foreach ($growthWindows as $days) {
        $growthData['products'][$days]   = computeWindowGrowth($pdo, $sqlProductsGrowth, $days);
        $growthData['revenue'][$days]    = computeWindowGrowth($pdo, $sqlRevenueGrowth, $days);
        $growthData['debtors'][$days]    = computeWindowGrowth($pdo, $sqlDebtorsGrowth, $days);
        $growthData['categories'][$days] = computeWindowGrowth($pdo, $sqlCategoriesGrowth, $days);
        $chartSeries[$days]              = buildDailyChartSeries($pdo, $days);
    }

    $stmtSales = $pdo->query("
        SELECT
            p.id AS product_id,
            p.name AS Product_Sold,
            p.product_img,
            si.unit_price AS Selling_Price,
            si.qty_sold AS Quantity_Sold,
            si.line_total AS Total_Amount,
            s.receipt_no,
            s.sold_at AS Date
        FROM sale_items si
        JOIN sales s ON s.id = si.sale_id
        JOIN products p ON p.id = si.product_id
        WHERE s.payment_status NOT IN ('voided', 'refunded')
        ORDER BY si.id DESC
        LIMIT 5
    ");
    $recentSales = $stmtSales->fetchAll(PDO::FETCH_ASSOC);

    $stmtProducts = $pdo->query("
        SELECT
            p.id AS Product_ID,
            p.name AS Product_Name,
            p.product_img,
            COALESCE(c.name, 'Uncategorized') AS Product_Category,
            p.unit_price AS Product_Price,
            p.stock_qty AS Product_Stock
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        ORDER BY p.id DESC
        LIMIT 3
    ");
    $recentProducts = $stmtProducts->fetchAll(PDO::FETCH_ASSOC);

    $stmtDebtors = $pdo->query("
        SELECT
            customer_name AS Customer_Name,
            balance_due AS Total_Amount,
            status,
            created_at AS Date
        FROM debts
        ORDER BY id DESC
        LIMIT 3
    ");
    $recentDebtors = $stmtDebtors->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $dbError    = true;
    $dbErrorRef = 'DSH-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    error_log("Dashboard controller error [{$dbErrorRef}]: " . $e->getMessage());

    $fallback = ['percent' => 0.0, 'direction' => 'flat', 'label' => '0.0%'];
    foreach ($growthWindows as $days) {
        $growthData['products'][$days]   = $fallback;
        $growthData['revenue'][$days]    = $fallback;
        $growthData['debtors'][$days]    = $fallback;
        $growthData['categories'][$days] = $fallback;
        $chartSeries[$days]              = [];
    }
}

$valueVsSales = [
    'inventory_value'     => $inventoryValue,
    'total_sales_revenue' => $totalSalesRevenue,
];

$canManageCatalog = in_array($currentRole, ['admin', 'manager'], true);
$canViewAdminMeta = $currentRole === 'admin';

$statCards = [
    [
        'title'       => 'Total Products',
        'value'       => formatCompactStat((float) $totalProducts),
        'exact_value' => formatExactStat((float) $totalProducts),
        'icon'        => 'bi-box-seam-fill',
        'color'       => 'primary',
        'subtitle'    => 'Items in inventory',
        'growth'      => $growthData['products'],
    ],
    [
        'title'       => 'Inventory Value',
        'value'       => formatCompactStat($inventoryValue, '₱'),
        'exact_value' => formatExactStat($inventoryValue, '₱'),
        'icon'        => 'bi-wallet-fill',
        'color'       => 'success',
        'subtitle'    => 'Sales velocity vs prior period',
        'growth'      => $growthData['revenue'],
    ],
    [
        'title'       => 'Total Debtors',
        'value'       => formatCompactStat((float) $totalDebtors),
        'exact_value' => formatExactStat((float) $totalDebtors),
        'icon'        => 'bi-credit-card-fill',
        'color'       => 'danger',
        'subtitle'    => 'Pending balances',
        'growth'      => $growthData['debtors'],
    ],
    [
        'title'       => 'Categories',
        'value'       => formatCompactStat((float) $totalCategories),
        'exact_value' => formatExactStat((float) $totalCategories),
        'icon'        => 'bi-grid-fill',
        'color'       => 'info',
        'subtitle'    => 'Product groups',
        'growth'      => $growthData['categories'],
    ],
];

$pageTitle   = 'Dashboard - ' . $storeName;
$contentView = realpath(__DIR__ . '/../../resources/views/pages/dashboard/index.php');

if ($contentView === false || !is_file($contentView)) {
    HttpError::render(500, 'Dashboard view is missing on the server.');
}

$layoutPath = __DIR__ . '/../../resources/views/layouts/app.php';
if (!is_file($layoutPath)) {
    HttpError::render(500, 'Application layout is missing on the server.');
}

require_once $layoutPath;
