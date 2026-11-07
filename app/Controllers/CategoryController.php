<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/Category.php';

$categoryModel = new Category($pdo);

$errors = [];
$categoryName = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['back'])) {
        header("Location: /inventory");
        exit();
    }

    if (isset($_POST['add'])) {
        $categoryName = trim($_POST['category'] ?? '');

        if (empty($categoryName)) {
            $errors['category'] = "Category Name is required.";
        }

        $imageCategory = '';
        if (isset($_FILES['cimg']) && $_FILES['cimg']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['cimg']['tmp_name'];
            $fileName = $_FILES['cimg']['name'];
            $uploadDir = __DIR__ . '/../../public/uploads/';

            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $newFileName = uniqid('cat_') . '_' . basename($fileName);
            $destPath = $uploadDir . $newFileName;

            if (move_uploaded_file($fileTmpPath, $destPath)) {
                $imageCategory = $newFileName;
            } else {
                $errors['cimg'] = "Failed to upload category image.";
            }
        }

        if (empty($errors)) {
            $success = $categoryModel->create($categoryName, $imageCategory);
            if ($success) {
                header("Location: /inventory/categories");
                exit();
            } else {
                $errors['general'] = "Failed to save category to database.";
            }
        }
    }

    if (isset($_POST['delete'])) {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        if ($categoryId > 0) {
            $categoryModel->delete($categoryId);
            header("Location: /inventory/category");
            exit();
        }
    }
}

$categories = $categoryModel->getAll();

$pageTitle = "Category Management - Store Portal";
$contentView = realpath(__DIR__ . '/../../resources/views/pages/inventory/category.php');

require_once __DIR__ . '/../../resources/views/layouts/app.php';