<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/Category.php';

$categoryModel = new Category($pdo);

$errors = [];
$categoryName = '';

$perPage     = 10;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$buildCategoryRedirect = static function (int $page): string {
    $query = http_build_query([
        'route' => 'category',
        'page'  => $page,
    ]);
    return '/category?' . $query;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['back'])) {
        header("Location: /inventory");
        exit();
    }

    if (isset($_POST['add'])) {
        $categoryName = trim((string) ($_POST['category'] ?? ''));
        $description  = trim((string) ($_POST['description'] ?? ''));
        $sortOrder    = (int) ($_POST['sort_order'] ?? 0);

        if ($categoryName === '') {
            $errors['category'] = "Category Name is required.";
        }

        if (empty($errors)) {
            try {
                if ($categoryModel->create(
                    $categoryName,
                    null,
                    $description !== '' ? $description : null,
                    null,
                    $sortOrder
                )) {
                    header("Location: " . $buildCategoryRedirect(1));
                    exit();
                }
                $errors['general'] = "Failed to save category to database.";
            } catch (PDOException $e) {
                if ((int) $e->getCode() === 23000) {
                    $errors['category'] = "That category already exists.";
                } else {
                    $errors['general'] = "Failed to save category to database.";
                }
            }
        }
    }

    if (isset($_POST['delete'])) {
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        if ($categoryId > 0) {
            try {
                $categoryModel->delete($categoryId);
            } catch (PDOException $e) {
                $errors['general'] = "Unable to delete category while referenced.";
            }

            $remainingTotal = $categoryModel->countAll();
            $maxPageAfter   = max(1, (int) ceil($remainingTotal / $perPage));
            $targetPage     = min($currentPage, $maxPageAfter);

            header("Location: " . $buildCategoryRedirect($targetPage));
            exit();
        }
    }
}

$totalCategories = $categoryModel->countAll();
$totalPages      = max(1, (int) ceil($totalCategories / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}

$offset     = ($currentPage - 1) * $perPage;
$categories = $categoryModel->getPaginated($perPage, $offset);

$pageTitle = "Category Management - Store Portal";
$contentView = realpath(__DIR__ . '/../../resources/views/pages/inventory/category.php');

require_once __DIR__ . '/../../resources/views/layouts/app.php';
