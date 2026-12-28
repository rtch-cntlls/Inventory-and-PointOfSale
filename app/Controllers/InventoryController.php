<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/Product.php';
require_once __DIR__ . '/../Models/Category.php';

$productModel = new Product($pdo);
$categoryModel = new Category($pdo);

$product = null;
$showModal = false;
$sold = 0;
$debt = 0;
$movementSummary = [];
$movements = [];

$editProduct = null;
$showEditModal = false;
$editErrors = [];

$flashSuccess = '';
if (!empty($_SESSION['inventory_flash_success'])) {
    $flashSuccess = (string) $_SESSION['inventory_flash_success'];
    unset($_SESSION['inventory_flash_success']);
}

$perPage = 10;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$selectedCategory = trim((string) ($_GET['category'] ?? ''));
$search = trim((string) ($_GET['search'] ?? ''));
$dateFrom = trim((string) ($_GET['date_from'] ?? ''));
$dateTo = trim((string) ($_GET['date_to'] ?? ''));

$buildInventoryRedirect = static function (int $page) use ($selectedCategory, $search, $dateFrom, $dateTo): string {
    $params = [];
    if ($selectedCategory !== '') {
        $params['category'] = $selectedCategory;
    }
    if ($search !== '') {
        $params['search'] = $search;
    }
    if ($dateFrom !== '') {
        $params['date_from'] = $dateFrom;
    }
    if ($dateTo !== '') {
        $params['date_to'] = $dateTo;
    }
    if ($page > 1) {
        $params['page'] = $page;
    }

    return '/inventory' . (!empty($params) ? '?' . http_build_query($params) : '');
};

if (isset($_GET['action']) && $_GET['action'] === 'show' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $product = $productModel->findByIdWithStats($id);

    if (!$product) {
        header('Location: ' . $buildInventoryRedirect($currentPage));
        exit();
    }

    $movementSummary = $productModel->getMovementSummary($id);
    $movements = $productModel->getRecentMovements($id, 15);

    $pageTitle = 'Product Details - Store Portal';
    $contentView = realpath(__DIR__ . '/../../resources/views/pages/inventory/show.php');
    require_once __DIR__ . '/../../resources/views/layouts/app.php';
    exit();
}

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $productIdToDelete = (int) $_GET['id'];
    try {
        if ($productModel->delete($productIdToDelete)) {
            $remainingTotal = $productModel->countFilteredProducts($selectedCategory, $search, $dateFrom, $dateTo);
            $maxPage = max(1, (int) ceil($remainingTotal / $perPage));
            $_SESSION['inventory_flash_success'] = 'Product deleted from inventory.';
            header('Location: ' . $buildInventoryRedirect(min($currentPage, $maxPage)));
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['inventory_flash_success'] = 'Cannot delete product because it is referenced by existing sales or credit records.';
        header('Location: ' . $buildInventoryRedirect($currentPage));
        exit();
    }
}

if (isset($_GET['id'], $_GET['action']) && $_GET['action'] === 'editModal') {
    $id = (int) $_GET['id'];
    $editProduct = $productModel->findById($id);
    if ($editProduct) {
        $showEditModal = true;
    }
}

if (isset($_GET['id'], $_GET['action']) && $_GET['action'] === 'productModal') {
    $id = (int) $_GET['id'];
    $product = $productModel->findByIdWithStats($id);
    if ($product) {
        $sold = $product['total_quantity_sold'] ?? 0;
        $debt = $product['total_debt_count'] ?? 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $existing = $productModel->findById($id);

    if (!$existing) {
        header('Location: ' . $buildInventoryRedirect($currentPage));
        exit();
    }

    $name         = trim((string) ($_POST['name'] ?? ''));
    $categoryId   = (int) ($_POST['category_id'] ?? $_POST['category'] ?? $existing['category_id'] ?? 0);
    $sku          = strtoupper(trim((string) ($_POST['sku'] ?? $existing['sku'] ?? '')));
    $barcode      = trim((string) ($_POST['barcode'] ?? $existing['barcode'] ?? ''));
    $brand        = trim((string) ($_POST['brand'] ?? $existing['brand'] ?? ''));
    $unit         = trim((string) ($_POST['unit'] ?? $existing['unit'] ?? 'pc')) ?: 'pc';
    $packSize     = trim((string) ($_POST['pack_size'] ?? $existing['pack_size'] ?? ''));
    $price        = (float) ($_POST['price'] ?? $_POST['unit_price'] ?? 0);
    $cost         = (float) ($_POST['cost'] ?? $_POST['cost_price'] ?? 0);
    $taxRate      = max(0.0, (float) ($_POST['tax_rate'] ?? $existing['tax_rate'] ?? 0));
    $stock        = max(0, (int) ($_POST['stock'] ?? $_POST['stock_qty'] ?? 0));
    $reorderLevel = max(0, (int) ($_POST['reorder_level'] ?? $existing['reorder_level'] ?? 10));
    $description  = trim((string) ($_POST['description'] ?? ''));
    $isActive     = isset($_POST['is_active']) ? (int) (bool) $_POST['is_active'] : (int) ($existing['is_active'] ?? 1);

    if ($name === '') {
        $editErrors['name'] = 'Product name is required.';
    }
    if ($sku === '') {
        $editErrors['sku'] = 'SKU is required.';
    }
    if ($categoryId <= 0) {
        $editErrors['category'] = 'Category is required.';
    }
    if ($price <= 0) {
        $editErrors['price'] = 'Valid selling price is required.';
    }
    if ($cost < 0) {
        $editErrors['cost'] = 'Cost price cannot be negative.';
    }

    $imageName = (string) ($existing['product_img'] ?? '');
    if (isset($_FILES['pimg']) && (int) ($_FILES['pimg']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../public/images/products/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $safeBase = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string) $_FILES['pimg']['name']));
        $newFileName = uniqid('prod_', true) . '_' . $safeBase;
        $destPath = $uploadDir . $newFileName;

        if (move_uploaded_file((string) $_FILES['pimg']['tmp_name'], $destPath)) {
            $imageName = $newFileName;
        } else {
            $editErrors['pimg'] = 'Failed to upload product image.';
        }
    }

    if (empty($editErrors)) {
        $updated = $productModel->update($id, [
            'category_id'   => $categoryId > 0 ? $categoryId : null,
            'sku'           => $sku,
            'barcode'       => $barcode !== '' ? $barcode : null,
            'name'          => $name,
            'brand'         => $brand !== '' ? $brand : null,
            'description'   => $description !== '' ? $description : null,
            'unit'          => $unit,
            'pack_size'     => $packSize !== '' ? $packSize : null,
            'cost_price'    => $cost,
            'unit_price'    => $price,
            'tax_rate'      => $taxRate,
            'stock_qty'     => $stock,
            'reorder_level' => $reorderLevel,
            'product_img'   => $imageName !== '' ? $imageName : null,
            'is_active'     => $isActive,
        ]);

        if ($updated) {
            $displayName = ucwords(strtolower($name));
            $_SESSION['inventory_flash_success'] = "Updated \"{$displayName}\" details successfully.";
            header('Location: ' . $buildInventoryRedirect($currentPage));
            exit();
        }
        $editErrors['general'] = 'Failed to update product in database.';
    }

    $showEditModal = true;
    $editProduct = array_merge($existing, [
        'name'          => $name,
        'category_id'   => $categoryId,
        'sku'           => $sku,
        'barcode'       => $barcode,
        'brand'         => $brand,
        'unit'          => $unit,
        'pack_size'     => $packSize,
        'unit_price'    => $price,
        'cost_price'    => $cost,
        'tax_rate'      => $taxRate,
        'stock_qty'     => $stock,
        'reorder_level' => $reorderLevel,
        'description'   => $description,
        'is_active'     => $isActive,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $newStock = trim((string) ($_POST['newStock'] ?? ''));

    if ($newStock === '' || !is_numeric($newStock) || (int) $newStock <= 0) {
        $showModal = true;
        $product = $productModel->findByIdWithStats($id);
        if ($product) {
            $sold = $product['total_quantity_sold'] ?? 0;
            $debt = $product['total_debt_count'] ?? 0;
        }
    } else {
        $newStockInt = (int) $newStock;
        $cost = isset($_POST['cost']) && $_POST['cost'] !== '' ? (float) $_POST['cost'] : null;
        $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

        if ($productModel->addStockAndCost($id, $newStockInt, $cost, $userId, 'Stock restock')) {
            $existing = $productModel->findById($id);
            $productLabel = $existing ? ucwords(strtolower((string) ($existing['name'] ?? 'product'))) : 'product';
            $_SESSION['inventory_flash_success'] = "Added {$newStockInt} units to \"{$productLabel}\".";
            header('Location: ' . $buildInventoryRedirect($currentPage));
            exit();
        }
    }
}

$categories = $categoryModel->getAll();
$totalProducts = $productModel->countFilteredProducts($selectedCategory, $search, $dateFrom, $dateTo);
$totalPages = max(1, (int) ceil($totalProducts / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}

$offset = ($currentPage - 1) * $perPage;
$products = $productModel->getFilteredProducts($selectedCategory, $search, $dateFrom, $dateTo, $perPage, $offset);

$pageTitle = 'Inventory Management - Store Portal';
$contentView = realpath(__DIR__ . '/../../resources/views/pages/inventory/index.php');

require_once __DIR__ . '/../../resources/views/layouts/app.php';
