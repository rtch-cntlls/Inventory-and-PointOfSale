<?php

declare(strict_types=1);

// Load database connection, access guard, error renderer, and required models.
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Middleware/AuthGuard.php';
require_once __DIR__ . '/../Helpers/HttpError.php';
require_once __DIR__ . '/../Models/Product.php';
require_once __DIR__ . '/../Models/Category.php';

// Require an authenticated admin or manager session before handling any request.
AuthGuard::enforce(['admin', 'manager'], '/');

// Resolve current role and compute fine-grained permissions for read/write actions.
$currentRole        = AuthGuard::currentRole();
$canViewInventory   = in_array($currentRole, ['admin', 'manager', 'cashier'], true);
$canEditCatalog     = in_array($currentRole, ['admin', 'manager'], true);
$canRestock         = in_array($currentRole, ['admin', 'manager'], true);
$canDeleteProducts  = $currentRole === 'admin';

// Block unauthorized roles with a 403 error view.
if (!$canViewInventory) {
    HttpError::render(403);
}

// Constant-time CSRF check for state-changing POST requests.
$verifyCsrf = static function (): bool {
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    $postedToken  = (string) ($_POST['csrf_token'] ?? '');
    return $sessionToken !== '' && $postedToken !== '' && hash_equals($sessionToken, $postedToken);
};

// Run a callback inside a PDO transaction and safely roll back on failure.
$runInTransaction = static function (PDO $db, callable $callback) {
    $startedHere = false;

    // Avoid calling beginTransaction() twice if a model already opened one.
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

// Generate a short correlation ID for server logs and safe user-facing references.
$makeErrorRef = static function (): string {
    return 'INV-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
};

// Initialize PDO-backed models with error handling.
$productModel  = null;
$categoryModel = null;
$storeName     = 'Store Portal';

try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException('Database connection is not initialized.');
    }

    // Load store name from singleton store_settings (id = 1) for dynamic page titles.
    try {
        $settingsStmt   = $pdo->query("SELECT store_name FROM store_settings WHERE id = 1 LIMIT 1");
        $settingsRow    = $settingsStmt ? $settingsStmt->fetch(PDO::FETCH_ASSOC) : false;
        $configuredName = trim((string) ($settingsRow['store_name'] ?? ''));
        if ($configuredName !== '') {
            $storeName = $configuredName;
        }
    } catch (Throwable $e) {
        error_log('InventoryController store_settings load warning: ' . $e->getMessage());
    }

    $productModel  = new Product($pdo);
    $categoryModel = new Category($pdo);
} catch (Throwable $e) {
    $refId = $makeErrorRef();
    error_log("InventoryController init error [{$refId}]: " . $e->getMessage());
    HttpError::render(503, 'Inventory database connection is currently unavailable.', $refId);
}

// Default view/modal state variables.
$product         = null;
$showModal       = false;
$sold            = 0;
$debt            = 0;
$movementSummary = [];
$movements       = [];

$editProduct   = null;
$showEditModal = false;
$editErrors    = [];

// Pull and clear one-time flash messages from the session.
$flashSuccess = '';
if (!empty($_SESSION['inventory_flash_success'])) {
    $flashSuccess = (string) $_SESSION['inventory_flash_success'];
    unset($_SESSION['inventory_flash_success']);
}

$flashError = '';
if (!empty($_SESSION['inventory_flash_error'])) {
    $flashError = (string) $_SESSION['inventory_flash_error'];
    unset($_SESSION['inventory_flash_error']);
}

// Pagination and filter parameters from query string.
$perPage     = 10;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$selectedCategory = trim((string) ($_GET['category'] ?? ''));
$search           = trim((string) ($_GET['search'] ?? ''));
$dateFrom         = trim((string) ($_GET['date_from'] ?? ''));
$dateTo           = trim((string) ($_GET['date_to'] ?? ''));

// Rebuild /inventory redirect URLs while preserving active filters and pagination.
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

// Handle single-product detail view.
if (isset($_GET['action']) && $_GET['action'] === 'show' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    try {
        $product = $productModel->findByIdWithStats($id);
        if (!$product) {
            header('Location: ' . $buildInventoryRedirect($currentPage));
            exit();
        }

        $movementSummary = $productModel->getMovementSummary($id);

        // Fetch opening stock & restock movements only (up to 200 rows so view pagination has full history).
        $moveStmt = $pdo->prepare(
            "SELECT
                im.id,
                im.product_id,
                im.user_id,
                im.movement_type,
                im.qty_delta,
                im.balance_after,
                im.unit_cost,
                im.reference_type,
                im.reference_id,
                im.notes,
                im.created_at,
                u.full_name AS actor_name,
                u.username AS actor_username
             FROM inventory_movements im
             LEFT JOIN users u ON u.id = im.user_id
             WHERE im.product_id = :product_id
               AND (
                   LOWER(im.movement_type) IN ('purchase', 'opening', 'opening_stock')
                   OR (
                       LOWER(im.movement_type) = 'adjustment'
                       AND (
                           LOWER(COALESCE(im.reference_type, '')) LIKE '%opening%'
                           OR LOWER(COALESCE(im.notes, '')) LIKE '%opening stock%'
                           OR LOWER(COALESCE(im.notes, '')) LIKE '%initial stock%'
                           OR LOWER(COALESCE(im.notes, '')) LIKE '%restock%'
                       )
                   )
               )
             ORDER BY im.created_at DESC, im.id DESC
             LIMIT 200"
        );
        $moveStmt->bindValue(':product_id', $id, PDO::PARAM_INT);
        $moveStmt->execute();
        $movements = $moveStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $refId = $makeErrorRef();
        error_log("Inventory show error [{$refId}]: " . $e->getMessage());
        HttpError::render(500, 'Unable to load product details right now.', $refId);
    }

    $productLabel = trim((string) ($product['name'] ?? ''));
    $pageTitle    = ($productLabel !== '' ? $productLabel . ' - ' : 'Product Details - ') . $storeName;
    $contentView  = realpath(__DIR__ . '/../../resources/views/pages/inventory/show.php');
    if ($contentView === false || !is_file($contentView)) {
        HttpError::render(500, 'Product detail view is missing.');
    }

    require_once __DIR__ . '/../../resources/views/layouts/app.php';
    exit();
}

// Handle product deletion (admin only) inside a transaction.
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    if (!$canDeleteProducts) {
        HttpError::render(403);
    }

    $productIdToDelete = (int) $_GET['id'];
    $maxPage           = $currentPage;

    try {
        $deleted = $runInTransaction($pdo, static function () use (
            $productModel,
            $productIdToDelete,
            $selectedCategory,
            $search,
            $dateFrom,
            $dateTo,
            $perPage,
            &$maxPage
        ): bool {
            // Confirm the product still exists before deleting.
            $existing = $productModel->findById($productIdToDelete);
            if (!$existing) {
                return false;
            }

            if (!$productModel->delete($productIdToDelete)) {
                return false;
            }

            // Recalculate the last valid page after removal.
            $remainingTotal = $productModel->countFilteredProducts($selectedCategory, $search, $dateFrom, $dateTo);
            $maxPage        = max(1, (int) ceil($remainingTotal / $perPage));
            return true;
        });

        if ($deleted) {
            $_SESSION['inventory_flash_success'] = 'Product deleted from inventory.';
        } else {
            $_SESSION['inventory_flash_error'] = 'Product was not found or could not be deleted.';
        }
    } catch (PDOException $e) {
        // Foreign key violations mean sales or debt records reference this item.
        error_log('Inventory delete constraint error: ' . $e->getMessage());
        $_SESSION['inventory_flash_error'] = 'Cannot delete product because it is referenced by existing sales or credit records.';
    } catch (Throwable $e) {
        $refId = $makeErrorRef();
        error_log("Inventory delete error [{$refId}]: " . $e->getMessage());
        $_SESSION['inventory_flash_error'] = "Unable to delete product right now (Ref: {$refId}).";
    }

    header('Location: ' . $buildInventoryRedirect(min($currentPage, $maxPage)));
    exit();
}

// Load product data for the edit modal (admin/manager only).
if (isset($_GET['id'], $_GET['action']) && $_GET['action'] === 'editModal') {
    if (!$canEditCatalog) {
        HttpError::render(403);
    }

    try {
        $editProduct   = $productModel->findById((int) $_GET['id']);
        $showEditModal = $editProduct !== null;
    } catch (Throwable $e) {
        error_log('Inventory editModal error: ' . $e->getMessage());
        $flashError = 'Unable to open product editor right now.';
    }
}

// Load product stats for the restock/summary modal.
if (isset($_GET['id'], $_GET['action']) && $_GET['action'] === 'productModal') {
    try {
        $product = $productModel->findByIdWithStats((int) $_GET['id']);
        if ($product) {
            $sold = $product['total_quantity_sold'] ?? 0;
            $debt = $product['total_debt_count'] ?? 0;
        }
    } catch (Throwable $e) {
        error_log('Inventory productModal error: ' . $e->getMessage());
        $flashError = 'Unable to load product summary right now.';
    }
}

// Handle product catalog update (POST + CSRF + role + MIME-checked upload + transaction).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    if (!$canEditCatalog) {
        HttpError::render(403);
    }

    if (!$verifyCsrf()) {
        HttpError::render(403, 'Invalid or expired form token. Please refresh and try again.');
    }

    $id = (int) ($_POST['id'] ?? 0);

    try {
        $existing = $productModel->findById($id);
        if (!$existing) {
            header('Location: ' . $buildInventoryRedirect($currentPage));
            exit();
        }

        // Normalize and validate submitted fields.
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

        // Handle optional product image upload with MIME verification.
        $previousImage   = (string) ($existing['product_img'] ?? '');
        $imageName       = $previousImage;
        $newUploadedFile = null;

        if (isset($_FILES['pimg']) && (int) ($_FILES['pimg']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../../public/images/products/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            $finfo        = new finfo(FILEINFO_MIME_TYPE);
            $mimeType     = $finfo->file((string) $_FILES['pimg']['tmp_name']);
            $allowedMimes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
                'image/gif'  => 'gif',
            ];

            if (!isset($allowedMimes[$mimeType])) {
                $editErrors['pimg'] = 'Only JPG, PNG, WEBP, or GIF images are allowed.';
            } else {
                $newFileName = uniqid('prod_', true) . '.' . $allowedMimes[$mimeType];
                $destPath    = $uploadDir . $newFileName;

                if (move_uploaded_file((string) $_FILES['pimg']['tmp_name'], $destPath)) {
                    $imageName       = $newFileName;
                    $newUploadedFile = $newFileName;
                } else {
                    $editErrors['pimg'] = 'Failed to upload product image.';
                }
            }
        }

        if (empty($editErrors)) {
            $payload = [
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
            ];

            // Commit the product update atomically before removing any replaced image.
            $updated = $runInTransaction($pdo, static function () use ($productModel, $id, $payload): bool {
                return $productModel->update($id, $payload);
            });

            if ($updated) {
                if ($newUploadedFile !== null && $previousImage !== '' && !str_contains($previousImage, '/')) {
                    $oldPath = __DIR__ . '/../../public/images/products/uploads/' . basename($previousImage);
                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }

                $displayName = ucwords(strtolower($name));
                $_SESSION['inventory_flash_success'] = "Updated \"{$displayName}\" details successfully.";
                header('Location: ' . $buildInventoryRedirect($currentPage));
                exit();
            }

            // Remove the newly uploaded file if the DB update failed.
            if ($newUploadedFile !== null) {
                $failedUpload = __DIR__ . '/../../public/images/products/uploads/' . basename($newUploadedFile);
                if (is_file($failedUpload)) {
                    @unlink($failedUpload);
                }
            }

            $editErrors['general'] = 'Failed to update product in database.';
        }

        // Re-open edit modal with submitted values and validation messages.
        $showEditModal = true;
        $editProduct   = array_merge($existing, [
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
    } catch (Throwable $e) {
        $refId = $makeErrorRef();
        error_log("Inventory update error [{$refId}]: " . $e->getMessage());
        $showEditModal         = true;
        $editErrors['general'] = "Unable to save changes right now (Ref: {$refId}).";
    }
}

// Handle stock restock & cost update (POST + CSRF + role).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    if (!$canRestock) {
        HttpError::render(403);
    }

    if (!$verifyCsrf()) {
        HttpError::render(403, 'Invalid or expired form token. Please refresh and try again.');
    }

    $id       = (int) ($_POST['id'] ?? 0);
    $newStock = trim((string) ($_POST['newStock'] ?? ''));

    try {
        if ($id <= 0 || $newStock === '' || !is_numeric($newStock) || (int) $newStock <= 0) {
            $showModal = true;
            $product   = $productModel->findByIdWithStats($id);
            if ($product) {
                $sold = $product['total_quantity_sold'] ?? 0;
                $debt = $product['total_debt_count'] ?? 0;
            }
            $flashError = 'Enter a valid stock quantity greater than zero.';
        } else {
            $newStockInt = (int) $newStock;
            $costRaw     = trim((string) ($_POST['cost'] ?? ''));
            $cost        = ($costRaw !== '' && is_numeric($costRaw) && (float) $costRaw >= 0)
                ? (float) $costRaw
                : null;
            $userId      = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

            // Product::addStockAndCost() already wraps SELECT ... FOR UPDATE, UPDATE, and INSERT in a transaction.
            $restocked = $productModel->addStockAndCost($id, $newStockInt, $cost, $userId, 'Stock restock');

            if ($restocked) {
                $existing     = $productModel->findById($id);
                $productLabel = $existing ? ucwords(strtolower((string) ($existing['name'] ?? 'product'))) : 'product';
                $_SESSION['inventory_flash_success'] = "Added {$newStockInt} units to \"{$productLabel}\".";
                header('Location: ' . $buildInventoryRedirect($currentPage));
                exit();
            }

            $flashError = 'Product could not be restocked.';
        }
    } catch (Throwable $e) {
        $refId = $makeErrorRef();
        error_log("Inventory restock error [{$refId}]: " . $e->getMessage());
        $flashError = "Unable to record stock adjustment right now (Ref: {$refId}).";
    }
}

// Fetch categories and paginated product rows for the main inventory table.
$categories    = [];
$totalProducts = 0;
$totalPages    = 1;
$products      = [];

try {
    $categories    = $categoryModel->getAll();
    $totalProducts = $productModel->countFilteredProducts($selectedCategory, $search, $dateFrom, $dateTo);
    $totalPages    = max(1, (int) ceil($totalProducts / $perPage));
    if ($currentPage > $totalPages) {
        $currentPage = $totalPages;
    }

    $offset   = ($currentPage - 1) * $perPage;
    $products = $productModel->getFilteredProducts($selectedCategory, $search, $dateFrom, $dateTo, $perPage, $offset);
} catch (Throwable $e) {
    $refId = $makeErrorRef();
    error_log("Inventory list error [{$refId}]: " . $e->getMessage());
    $flashError = "Some inventory records could not be loaded (Ref: {$refId}).";
}

// Render the inventory index inside the shared application layout.
$pageTitle   = 'Inventory Management - ' . $storeName;
$contentView = realpath(__DIR__ . '/../../resources/views/pages/inventory/index.php');

if ($contentView === false || !is_file($contentView)) {
    HttpError::render(500, 'Inventory view is missing on the server.');
}

require_once __DIR__ . '/../../resources/views/layouts/app.php';
