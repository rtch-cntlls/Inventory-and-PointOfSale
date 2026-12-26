<?php

require_once __DIR__ . '/../../config/database.php';

$totalProducts   = 0;
$totalRevenue    = 0.0;
$totalDebtors    = 0;
$totalCategories = 0;
$recentSales     = [];
$recentProducts  = [];
$recentDebtors   = [];
$dbError         = false;

$growthWindows = [7, 15, 30];
$growthData = [
    'products'   => [],
    'revenue'    => [],
    'debtors'    => [],
    'categories' => [],
];

function computeWindowGrowth(PDO $pdo, string $sql, int $days): array
{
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
}

$sqlProductsGrowth = "
    SELECT
        COALESCE(SUM(CASE WHEN Created_At >= DATE_SUB(NOW(), INTERVAL :days_a DAY) THEN 1 ELSE 0 END), 0) AS current_val,
        COALESCE(SUM(CASE WHEN Created_At >= DATE_SUB(NOW(), INTERVAL :double_days DAY)
                           AND Created_At < DATE_SUB(NOW(), INTERVAL :days_b DAY) THEN 1 ELSE 0 END), 0) AS previous_val
    FROM product
";

$sqlRevenueGrowth = "
    SELECT
        COALESCE(SUM(CASE WHEN s.Sale_Date >= DATE_SUB(NOW(), INTERVAL :days_a DAY) THEN si.Subtotal ELSE 0 END), 0) AS current_val,
        COALESCE(SUM(CASE WHEN s.Sale_Date >= DATE_SUB(NOW(), INTERVAL :double_days DAY)
                           AND s.Sale_Date < DATE_SUB(NOW(), INTERVAL :days_b DAY) THEN si.Subtotal ELSE 0 END), 0) AS previous_val
    FROM sale_item si
    JOIN sales s ON s.Sale_ID = si.Sale_id
";

$sqlDebtorsGrowth = "
    SELECT
        COALESCE(SUM(CASE WHEN Date >= DATE_SUB(NOW(), INTERVAL :days_a DAY) THEN 1 ELSE 0 END), 0) AS current_val,
        COALESCE(SUM(CASE WHEN Date >= DATE_SUB(NOW(), INTERVAL :double_days DAY)
                           AND Date < DATE_SUB(NOW(), INTERVAL :days_b DAY) THEN 1 ELSE 0 END), 0) AS previous_val
    FROM debt
";

$sqlCategoriesGrowth = "
    SELECT
        COALESCE(SUM(CASE WHEN Created_At >= DATE_SUB(NOW(), INTERVAL :days_a DAY) THEN 1 ELSE 0 END), 0) AS current_val,
        COALESCE(SUM(CASE WHEN Created_At >= DATE_SUB(NOW(), INTERVAL :double_days DAY)
                           AND Created_At < DATE_SUB(NOW(), INTERVAL :days_b DAY) THEN 1 ELSE 0 END), 0) AS previous_val
    FROM category
";

try {
    $totalProducts   = (int) ($pdo->query("SELECT COUNT(*) FROM product")->fetchColumn() ?? 0);
    $totalRevenue    = (float) ($pdo->query("SELECT COALESCE(SUM(Price * Stock), 0) FROM product")->fetchColumn() ?? 0);
    $totalDebtors    = (int) ($pdo->query("SELECT COUNT(*) FROM debt")->fetchColumn() ?? 0);
    $totalCategories = (int) ($pdo->query("SELECT COUNT(*) FROM category")->fetchColumn() ?? 0);

    foreach ($growthWindows as $days) {
        $growthData['products'][$days]   = computeWindowGrowth($pdo, $sqlProductsGrowth, $days);
        $growthData['revenue'][$days]    = computeWindowGrowth($pdo, $sqlRevenueGrowth, $days);
        $growthData['debtors'][$days]    = computeWindowGrowth($pdo, $sqlDebtorsGrowth, $days);
        $growthData['categories'][$days] = computeWindowGrowth($pdo, $sqlCategoriesGrowth, $days);
    }

    $stmtSales = $pdo->query("
        SELECT p.Name AS Product_Sold, si.Price AS Selling_Price, si.Qty_Sold AS Quantity_Sold, si.Subtotal AS Total_Amount
        FROM sale_item si
        JOIN product p ON si.Product_ID = p.Product_ID
        ORDER BY si.Sale_Item_ID DESC
        LIMIT 5
    ");
    $recentSales = $stmtSales->fetchAll();

    $stmtProducts = $pdo->query("
        SELECT Name AS Product_Name, Category AS Product_Category, Price AS Product_Price, Stock AS Product_Stock
        FROM product
        ORDER BY Product_ID DESC
        LIMIT 3
    ");
    $recentProducts = $stmtProducts->fetchAll();

    $stmtDebtors = $pdo->query("
        SELECT Customer_Name, Amount AS Total_Amount, Date
        FROM debt
        ORDER BY Debt_ID DESC
        LIMIT 3
    ");
    $recentDebtors = $stmtDebtors->fetchAll();
} catch (\PDOException $e) {
    $dbError = true;
    error_log('Dashboard query error: ' . $e->getMessage());
    $fallback = ['percent' => 0.0, 'direction' => 'flat', 'label' => '0.0%'];
    foreach ($growthWindows as $days) {
        $growthData['products'][$days]   = $fallback;
        $growthData['revenue'][$days]    = $fallback;
        $growthData['debtors'][$days]    = $fallback;
        $growthData['categories'][$days] = $fallback;
    }
}

$statCards = [
    [
        'title'    => 'Total Products',
        'value'    => number_format($totalProducts),
        'icon'     => 'bi-box-seam-fill',
        'color'    => 'primary',
        'subtitle' => 'Items in inventory',
        'href'     => '/inventory',
        'growth'   => $growthData['products'],
    ],
    [
        'title'    => 'Inventory Value',
        'value'    => '₱' . number_format($totalRevenue, 2),
        'icon'     => 'bi-wallet-fill',
        'color'    => 'success',
        'subtitle' => 'Sales velocity vs prior period',
        'href'     => '/sales',
        'growth'   => $growthData['revenue'],
    ],
    [
        'title'    => 'Total Debtors',
        'value'    => number_format($totalDebtors),
        'icon'     => 'bi-credit-card-fill',
        'color'    => 'danger',
        'subtitle' => 'Pending balances',
        'href'     => '/debt',
        'growth'   => $growthData['debtors'],
    ],
    [
        'title'    => 'Categories',
        'value'    => number_format($totalCategories),
        'icon'     => 'bi-grid-fill',
        'color'    => 'info',
        'subtitle' => 'Product groups',
        'href'     => '/categories',
        'growth'   => $growthData['categories'],
    ],
];

$pageTitle   = "Dashboard - Store Portal";
$contentView = realpath(__DIR__ . '/../../resources/views/pages/dashboard/index.php');

require_once __DIR__ . '/../../resources/views/layouts/app.php';
