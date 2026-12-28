<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/Product.php';
require_once __DIR__ . '/../Models/Category.php';

$productModel = new Product($pdo);
$categoryModel = new Category($pdo);

$errors = [];
$name = $sku = $barcode = $brand = $packSize = $description = '';
$categoryId = 0;
$unit = 'pc';
$price = $cost = 0.0;
$taxRate = 0.0;
$stock = 0;
$reorderLevel = 10;

$categories = $categoryModel->getAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['back'])) {
        header('Location: /inventory');
        exit();
    }

    if (isset($_POST['add'])) {
        $name         = trim((string) ($_POST['name'] ?? ''));
        $categoryId   = (int) ($_POST['category_id'] ?? $_POST['category'] ?? 0);
        $sku          = strtoupper(trim((string) ($_POST['sku'] ?? '')));
        $barcode      = trim((string) ($_POST['barcode'] ?? ''));
        $brand        = trim((string) ($_POST['brand'] ?? ''));
        $unit         = trim((string) ($_POST['unit'] ?? 'pc')) ?: 'pc';
        $packSize     = trim((string) ($_POST['pack_size'] ?? ''));
        $price        = (float) ($_POST['price'] ?? $_POST['unit_price'] ?? 0);
        $cost         = (float) ($_POST['cost'] ?? $_POST['cost_price'] ?? 0);
        $taxRate      = max(0.0, (float) ($_POST['tax_rate'] ?? 0));
        $stock        = (int) ($_POST['stock'] ?? $_POST['stock_qty'] ?? 0);
        $reorderLevel = max(0, (int) ($_POST['reorder_level'] ?? 10));
        $description  = trim((string) ($_POST['description'] ?? ''));
        $userId       = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

        if ($name === '') {
            $errors['name'] = 'Product name is required.';
        }
        if ($sku === '') {
            $slugPart = strtoupper(substr((string) preg_replace('/[^A-Za-z0-9]+/', '', $name), 0, 8));
            $sku = 'SKU-' . ($slugPart !== '' ? $slugPart : 'ITEM') . '-' . random_int(100, 999);
        }
        if ($categoryId <= 0) {
            $errors['category'] = 'Category is required.';
        }
        if ($price <= 0) {
            $errors['price'] = 'Valid Selling Price is required.';
        }
        if ($cost < 0) {
            $errors['cost'] = 'Cost Price cannot be negative.';
        }
        if ($stock < 0) {
            $errors['stock'] = 'Stock cannot be negative.';
        }

        $imageProduct = '';
        if (isset($_FILES['pimg']) && (int) ($_FILES['pimg']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $fileTmpPath = (string) $_FILES['pimg']['tmp_name'];
            $fileName = (string) $_FILES['pimg']['name'];
            $uploadDir = __DIR__ . '/../../public/images/products/uploads/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $safeBase = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($fileName));
            $newFileName = uniqid('prod_', true) . '_' . $safeBase;
            $destPath = $uploadDir . $newFileName;

            if (move_uploaded_file($fileTmpPath, $destPath)) {
                $imageProduct = $newFileName;
            } else {
                $errors['pimg'] = 'Failed to upload product image.';
            }
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $created = $productModel->create([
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
                    'product_img'   => $imageProduct !== '' ? $imageProduct : null,
                    'is_active'     => 1,
                ]);

                if (!$created) {
                    throw new RuntimeException('Failed to save product to database.');
                }

                $newProductId = (int) $pdo->lastInsertId();
                if ($stock > 0 && $newProductId > 0) {
                    $movement = $pdo->prepare(
                        "INSERT INTO inventory_movements (
                            product_id, user_id, movement_type, qty_delta, balance_after, unit_cost, reference_type, reference_id, notes
                        ) VALUES (?, ?, 'purchase', ?, ?, ?, 'initial_stock', ?, 'Opening stock')"
                    );
                    $movement->execute([$newProductId, $userId, $stock, $stock, $cost, $newProductId]);
                }

                $pdo->commit();

                $displayName = ucwords(strtolower($name));
                $_SESSION['inventory_flash_success'] = "Added \"{$displayName}\" to inventory.";
                header('Location: /inventory');
                exit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors['general'] = $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Add New Product - Store Portal';
$contentView = realpath(__DIR__ . '/../../resources/views/pages/inventory/create.php');

require_once __DIR__ . '/../../resources/views/layouts/app.php';
