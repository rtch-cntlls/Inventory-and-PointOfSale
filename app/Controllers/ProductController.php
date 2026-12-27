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
$name = $category = $description = '';
$price = $cost = 0.0;
$stock = 0;

$categories = $categoryModel->getAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['back'])) {
        header('Location: /inventory');
        exit();
    }

    if (isset($_POST['add'])) {
        $name = trim((string) ($_POST['name'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? ''));
        $price = (float) ($_POST['price'] ?? 0);
        $cost = (float) ($_POST['cost'] ?? 0);
        $stock = (int) ($_POST['stock'] ?? 0);
        $description = trim((string) ($_POST['description'] ?? ''));
        if ($description === '') {
            $description = 'No description.';
        }

        if ($name === '') {
            $errors['name'] = 'Product name is required.';
        }
        if ($category === '') {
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

        $imageproduct = '';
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
                $imageproduct = $newFileName;
            } else {
                $errors['pimg'] = 'Failed to upload product image.';
            }
        }

        if (empty($errors)) {
            $profit = ($price - $cost) * $stock;

            $success = $productModel->create([
                'name'        => $name,
                'category'    => $category,
                'price'       => $price,
                'cost'        => $cost,
                'profit'      => $profit,
                'stock'       => $stock,
                'image'       => $imageproduct,
                'description' => $description,
            ]);

            if ($success) {
                $displayName = ucwords(strtolower($name));
                $_SESSION['inventory_flash_success'] = "Added \"{$displayName}\" to inventory.";
                header('Location: /inventory');
                exit();
            }

            $errors['general'] = 'Failed to save product to database.';
        }
    }
}

$pageTitle = 'Add New Product - Store Portal';
$contentView = realpath(__DIR__ . '/../../resources/views/pages/inventory/create.php');

require_once __DIR__ . '/../../resources/views/layouts/app.php';
