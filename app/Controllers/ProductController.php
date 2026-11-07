<?php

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
        header("Location: /inventory");
        exit();
    }

    if (isset($_POST['add'])) {
        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $cost = floatval($_POST['cost'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        if (empty($description)) {
            $description = "No description.";
        }

        if (empty($name)) $errors['name'] = "Product name is required.";
        if (empty($category)) $errors['category'] = "Category is required.";
        if ($price <= 0) $errors['price'] = "Valid Selling Price is required.";
        if ($cost < 0) $errors['cost'] = "Cost Price cannot be negative.";
        if ($stock < 0) $errors['stock'] = "Stock cannot be negative.";

        $imageproduct = '';
        if (isset($_FILES['pimg']) && $_FILES['pimg']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['pimg']['tmp_name'];
            $fileName = $_FILES['pimg']['name'];
            $uploadDir = __DIR__ . '/../../public/uploads/';
            
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $newFileName = uniqid('prod_') . '_' . basename($fileName);
            $destPath = $uploadDir . $newFileName;

            if (move_uploaded_file($fileTmpPath, $destPath)) {
                $imageproduct = $newFileName;
            } else {
                $errors['pimg'] = "Failed to upload product image.";
            }
        }

        if (empty($errors)) {
            $profit = ($price - $cost) * $stock;
            
            $success = $productModel->create([
                'name' => $name,
                'category' => $category,
                'price' => $price,
                'cost' => $cost,
                'profit' => $profit,
                'stock' => $stock,
                'image' => $imageproduct,
                'description' => $description
            ]);

            if ($success) {
                header("Location: /inventory");
                exit();
            } else {
                $errors['general'] = "Failed to save product to database.";
            }
        }
    }
}

$pageTitle = "Add New Product - Store Portal";
$contentView = realpath(__DIR__ . '/../../resources/views/pages/inventory/create.php');

require_once __DIR__ . '/../../resources/views/layouts/app.php';