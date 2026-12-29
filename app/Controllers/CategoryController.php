<?php

declare(strict_types=1);

// Load database connection, access guard, error renderer, and Category model.
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Middleware/AuthGuard.php';
require_once __DIR__ . '/../Helpers/HttpError.php';
require_once __DIR__ . '/../Models/Category.php';

// Enforce authentication and restrict category management to admin and manager roles.
AuthGuard::enforce(['admin', 'manager'], '/');

// Resolve current role and derive action-level permissions.
$currentRole      = AuthGuard::currentRole();
$canViewCategory  = in_array($currentRole, ['admin', 'manager'], true);
$canCreateCategory = in_array($currentRole, ['admin', 'manager'], true);
$canDeleteCategory = $currentRole === 'admin';

// Block unauthorized roles with the custom 403 view.
if (!$canViewCategory) {
    HttpError::render(403);
}

// Constant-time CSRF token verification for POST mutations.
$verifyCsrf = static function (): bool {
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    $postedToken  = (string) ($_POST['csrf_token'] ?? '');
    return $sessionToken !== '' && $postedToken !== '' && hash_equals($sessionToken, $postedToken);
};

// Generate a short reference ID for logs and safe user-facing messages.
$makeErrorRef = static function (): string {
    return 'CAT-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
};

// Run a callback inside a PDO transaction and safely roll back on failure.
$runInTransaction = static function (PDO $db, callable $callback) {
    $startedHere = false;

    if (!$db->inTransaction()) {
        $db->beginTransaction();
        $startedHere = true;
    }

    try {
        $result = $callback($db);
        if ($startedHere && $db->inTransaction()) {
            $db->commit();
        }
        return $result;
    } catch (Throwable $e) {
        if ($startedHere && $db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
};

// Initialize Category model with error handling.
$categoryModel = null;

try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException('Database connection is not initialized.');
    }

    $categoryModel = new Category($pdo);
} catch (Throwable $e) {
    $refId = $makeErrorRef();
    error_log("CategoryController init error [{$refId}]: " . $e->getMessage());
    HttpError::render(503, 'Category database connection is currently unavailable.', $refId);
}

$errors       = [];
$categoryName = '';
$description  = '';
$sortOrder    = 0;

$perPage     = 10;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

// Pull and clear one-time flash messages.
$flashSuccess = '';
if (!empty($_SESSION['category_flash_success'])) {
    $flashSuccess = (string) $_SESSION['category_flash_success'];
    unset($_SESSION['category_flash_success']);
}

$flashError = '';
if (!empty($_SESSION['category_flash_error'])) {
    $flashError = (string) $_SESSION['category_flash_error'];
    unset($_SESSION['category_flash_error']);
}

// Build clean /category redirect URLs preserving pagination.
$buildCategoryRedirect = static function (int $page): string {
    $page = max(1, $page);
    return $page > 1 ? '/category?page=' . $page : '/category';
};

// Handle POST actions with role checks, CSRF validation, and try/catch guards.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['back'])) {
        header('Location: /inventory');
        exit();
    }

    if (!$verifyCsrf()) {
        HttpError::render(403, 'Invalid or expired form token. Please refresh and try again.');
    }

    if (isset($_POST['add'])) {
        if (!$canCreateCategory) {
            HttpError::render(403);
        }

        $categoryName = trim((string) ($_POST['category'] ?? ''));
        $description  = trim((string) ($_POST['description'] ?? ''));
        $sortOrder    = (int) ($_POST['sort_order'] ?? 0);

        if ($categoryName === '') {
            $errors['category'] = 'Category Name is required.';
        }

        if (empty($errors)) {
            try {
                $created = $runInTransaction($pdo, static function () use ($categoryModel, $categoryName, $description, $sortOrder): bool {
                    return $categoryModel->create(
                        $categoryName,
                        null,
                        $description !== '' ? $description : null,
                        null,
                        $sortOrder
                    );
                });

                if ($created) {
                    $_SESSION['category_flash_success'] = "Added category \"{$categoryName}\".";
                    header('Location: ' . $buildCategoryRedirect(1));
                    exit();
                }

                $errors['general'] = 'Failed to save category to database.';
            } catch (PDOException $e) {
                if ((int) $e->getCode() === 23000) {
                    $errors['category'] = 'That category already exists.';
                } else {
                    $refId = $makeErrorRef();
                    error_log("Category create DB error [{$refId}]: " . $e->getMessage());
                    $errors['general'] = "Failed to save category to database (Ref: {$refId}).";
                }
            } catch (Throwable $e) {
                $refId = $makeErrorRef();
                error_log("Category create error [{$refId}]: " . $e->getMessage());
                $errors['general'] = "Unable to save category right now (Ref: {$refId}).";
            }
        }
    }

    if (isset($_POST['delete'])) {
        if (!$canDeleteCategory) {
            HttpError::render(403);
        }

        $categoryId = (int) ($_POST['category_id'] ?? 0);
        if ($categoryId > 0) {
            $targetPage = $currentPage;

            try {
                $runInTransaction($pdo, static function () use ($categoryModel, $categoryId, $perPage, $currentPage, &$targetPage): void {
                    $categoryModel->delete($categoryId);

                    $remainingTotal = $categoryModel->countAll();
                    $maxPageAfter   = max(1, (int) ceil($remainingTotal / $perPage));
                    $targetPage     = min($currentPage, $maxPageAfter);
                });

                $_SESSION['category_flash_success'] = 'Category deleted.';
            } catch (PDOException $e) {
                error_log('Category delete constraint error: ' . $e->getMessage());
                $_SESSION['category_flash_error'] = 'Unable to delete category while referenced by products.';
            } catch (Throwable $e) {
                $refId = $makeErrorRef();
                error_log("Category delete error [{$refId}]: " . $e->getMessage());
                $_SESSION['category_flash_error'] = "Unable to delete category right now (Ref: {$refId}).";
            }

            header('Location: ' . $buildCategoryRedirect($targetPage));
            exit();
        }
    }
}

// Fetch paginated categories with fallback handling if the query fails.
$totalCategories = 0;
$totalPages      = 1;
$categories      = [];

try {
    $totalCategories = $categoryModel->countAll();
    $totalPages      = max(1, (int) ceil($totalCategories / $perPage));
    if ($currentPage > $totalPages) {
        $currentPage = $totalPages;
    }

    $offset     = ($currentPage - 1) * $perPage;
    $categories = $categoryModel->getPaginated($perPage, $offset);
} catch (Throwable $e) {
    $refId = $makeErrorRef();
    error_log("Category list error [{$refId}]: " . $e->getMessage());
    $flashError = "Unable to load categories right now (Ref: {$refId}).";
}

// Render the category view inside the shared layout.
$pageTitle   = 'Category Management - Store Portal';
$contentView = realpath(__DIR__ . '/../../resources/views/pages/inventory/category.php');

if ($contentView === false || !is_file($contentView)) {
    HttpError::render(500, 'Category view is missing on the server.');
}

require_once __DIR__ . '/../../resources/views/layouts/app.php';
