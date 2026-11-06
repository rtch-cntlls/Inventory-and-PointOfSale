<?php

require_once __DIR__ . '/../../config/database.php';

try {
    $totalProducts = $pdo->query("SELECT COUNT(*) FROM product")->fetchColumn() ?? 0;
    $totalRevenue = $pdo->query("SELECT SUM(Price * Stock) FROM product")->fetchColumn() ?? 0; // Adjust if using sales table
    $totalDebtors = $pdo->query("SELECT COUNT(*) FROM debt")->fetchColumn() ?? 0;
    $totalCategories = $pdo->query("SELECT COUNT(*) FROM category")->fetchColumn() ?? 0;

    $stmtSales = $pdo->query("SELECT p.Name AS Product_Sold, si.Price AS Selling_Price, si.Qty_Sold AS Quantity_Sold, si.Subtotal AS Total_Amount 
                              FROM sale_item si JOIN product p ON si.Product_ID = p.Product_ID ORDER BY si.Sale_Item_ID DESC LIMIT 5");
    $recentSales = $stmtSales->fetchAll();

    $stmtProducts = $pdo->query("SELECT Name AS Product_Name, Category AS Product_Category, Price AS Product_Price, Stock AS Product_Stock FROM product ORDER BY Product_ID DESC LIMIT 3");
    $recentProducts = $stmtProducts->fetchAll();

    $stmtDebtors = $pdo->query("SELECT Customer_Name, Amount AS Total_Amount, Date FROM debt ORDER BY Debt_ID DESC LIMIT 3");
    $recentDebtors = $stmtDebtors->fetchAll();

} catch (\PDOException $e) {
    $totalProducts = $totalRevenue = $totalDebtors = $totalCategories = 0;
    $recentSales = $recentProducts = $recentDebtors = [];
}

$pageTitle = "Dashboard - Store Portal";
$contentView = realpath(__DIR__ . '/../../resources/views/pages/dashboard/index.php');

require_once __DIR__ . '/../../resources/views/layouts/app.php';