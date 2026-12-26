<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/Product.php';
require_once __DIR__ . '/../Models/Category.php';

$productModel = new Product($pdo);
$categoryModel = new Category($pdo);

$product = null;
$showModal = false;
$sold = 0;
$debt = 0;

if (isset($_GET['action']) && $_GET['action'] === 'show' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $product = $productModel->findByIdWithStats($id);
    
    if (!$product) {
        header("Location: /inventory");
        exit();
    }

    $pageTitle = "Product Details - Store Portal";
    $contentView = realpath(__DIR__ . '/../../resources/views/pages/inventory/show.php');
    require_once __DIR__ . '/../../resources/views/layouts/app.php';
    exit();
}

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $productIdToDelete = (int)$_GET['id'];
    if ($productModel->delete($productIdToDelete)) {
        header("Location: /inventory");
        exit();
    }
}

if (isset($_GET['id']) && isset($_GET['action']) && $_GET['action'] === 'productModal') {
    $id = (int)$_GET['id'];
    $product = $productModel->findByIdWithStats($id);
    if ($product) {
        $sold = $product['Total_Quantity_Sold'] ?? 0;
        $debt = $product['Total_Debt_Count'] ?? 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id = (int)($_POST['id'] ?? 0);
    $newStock = trim($_POST['newStock'] ?? '');

    if ($newStock === '' || !is_numeric($newStock) || (int)$newStock < 0) {
        $showModal = true;
        $product = $productModel->findByIdWithStats($id);
        if ($product) {
            $sold = $product['Total_Quantity_Sold'] ?? 0;
            $debt = $product['Total_Debt_Count'] ?? 0;
        }
    } else {
        $newStockInt = (int)$newStock;
        $price = (float)($_POST['price'] ?? 0);
        $cost = (float)($_POST['cost'] ?? 0);
        $currentStock = (int)($_POST['stock'] ?? 0);
        
        $totalNewStock = $currentStock + $newStockInt;
        $profit = ($price - $cost) * $totalNewStock;

        if ($productModel->addStockAndProfit($id, $newStockInt, $profit)) {
            header("Location: /inventory");
            exit();
        }
    }
}

$categories = $categoryModel->getAll();
$selectedCategory = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

$products = $productModel->getFilteredProducts($selectedCategory, $search, $dateFrom, $dateTo);

$pageTitle = "Inventory Management - Store Portal";
$contentView = realpath(__DIR__ . '/../../resources/views/pages/inventory/index.php');

require_once __DIR__ . '/../../resources/views/layouts/app.php';