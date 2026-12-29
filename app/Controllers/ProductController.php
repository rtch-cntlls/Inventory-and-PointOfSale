<?php

declare(strict_types=1);

// Load database connection, access guard, error renderer, and models.
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Middleware/AuthGuard.php';
require_once __DIR__ . '/../Helpers/HttpError.php';
require_once __DIR__ . '/../Models/Product.php';
require_once __DIR__ . '/../Models/Category.php';

// Enforce authentication and restrict product creation to admin and manager roles.
AuthGuard::enforce(['admin', 'manager'], '/');

// Resolve current role and action permissions.
$currentRole      = AuthGuard::currentRole();
$canCreateProduct = in_array($currentRole, ['admin', 'manager'], true);

if (!$canCreateProduct) {
    HttpError::render(403);
}

// Constant-time CSRF token check for POST submissions.
$verifyCsrf = static function (): bool {
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    $postedToken  = (string) ($_POST['csrf_token'] ?? '');
    return $sessionToken !== '' && $postedToken !== '' && hash_equals($sessionToken, $postedToken);
};

// Generate a short reference ID for logs and user-safe error messages.
$makeErrorRef = static function (): string {
    return 'PRD-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
};

// Initialize models with error handling.
$productModel  = null;
$categoryModel = null;

try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException('Database connection is not initialized.');
    }

    $productModel  = new Product($pdo);
    $categoryModel = new Category($pdo);
} catch (Throwable $e) {
    $refId = $makeErrorRef();
    error_log("ProductCreateController init error [{$refId}]: " . $e->getMessage());
    HttpError::render(503, 'Inventory database connection is currently unavailable.', $refId);
}

// Load store-level defaults from `store_settings` (id = 1).
$storeDefaults = [
    'tax_rate_pct'        => 0.0,
    'low_stock_threshold' => 10,
];

try {
    $settingsStmt = $pdo->query(
        "SELECT tax_rate_pct, low_stock_threshold
         FROM store_settings
         WHERE id = 1
         LIMIT 1"
    );
    $settingsRow = $settingsStmt ? $settingsStmt->fetch(PDO::FETCH_ASSOC) : false;
    if ($settingsRow) {
        $storeDefaults['tax_rate_pct']        = max(0.0, min(100.0, (float) ($settingsRow['tax_rate_pct'] ?? 0.0)));
        $storeDefaults['low_stock_threshold'] = max(0, (int) ($settingsRow['low_stock_threshold'] ?? 10));
    }
} catch (Throwable $e) {
    $refId = $makeErrorRef();
    error_log("ProductCreateController settings load error [{$refId}]: " . $e->getMessage());
}

// Form defaults and validation state (seeded from store_settings).
$errors       = [];
$name         = '';
$sku          = '';
$barcode      = '';
$brand        = '';
$packSize     = '';
$description  = '';
$categoryId   = 0;
$unit         = 'pc';
$price        = 0.0;
$cost         = 0.0;
$taxRate      = $storeDefaults['tax_rate_pct'];
$stock        = 0;
$reorderLevel = $storeDefaults['low_stock_threshold'];

// Load categories for the form selector.
$categories = [];
try {
    $categories = $categoryModel->getAll();
} catch (Throwable $e) {
    $refId = $makeErrorRef();
    error_log("ProductCreateController category load error [{$refId}]: " . $e->getMessage());
    $errors['general'] = "Unable to load product categories right now (Ref: {$refId}).";
}

// Handle POST requests (back navigation or new product creation).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['back'])) {
        header('Location: /inventory');
        exit();
    }

    if (!$verifyCsrf()) {
        HttpError::render(403, 'Invalid or expired form token. Please refresh and try again.');
    }

    if (isset($_POST['add'])) {
        // Normalize and validate submitted fields.
        $name         = trim((string) ($_POST['name'] ?? ''));
        $categoryId   = (int) ($_POST['category_id'] ?? $_POST['category'] ?? 0);
        $sku          = strtoupper(trim((string) ($_POST['sku'] ?? '')));
        $barcode      = trim((string) ($_POST['barcode'] ?? ''));
        $brand        = trim((string) ($_POST['brand'] ?? ''));
        $unit         = trim((string) ($_POST['unit'] ?? 'pc')) ?: 'pc';
        $packSize     = trim((string) ($_POST['pack_size'] ?? ''));
        $price        = (float) ($_POST['price'] ?? $_POST['unit_price'] ?? 0);
        $cost         = (float) ($_POST['cost'] ?? $_POST['cost_price'] ?? 0);
        $rawTax       = isset($_POST['tax_rate']) && $_POST['tax_rate'] !== ''
            ? (float) $_POST['tax_rate']
            : $storeDefaults['tax_rate_pct'];
        $taxRate      = round(max(0.0, min(100.0, $rawTax)), 2);
        $stock        = (int) ($_POST['stock'] ?? $_POST['stock_qty'] ?? 0);
        $reorderLevel = isset($_POST['reorder_level']) && $_POST['reorder_level'] !== ''
            ? max(0, (int) $_POST['reorder_level'])
            : $storeDefaults['low_stock_threshold'];
        $description  = trim((string) ($_POST['description'] ?? ''));
        $userId       = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

        if ($name === '') {
            $errors['name'] = 'Product name is required.';
        }
        if ($sku === '') {
            $slugPart = strtoupper(substr((string) preg_replace('/[^A-Za-z0-9]+/', '', $name), 0, 8));
            $sku      = 'SKU-' . ($slugPart !== '' ? $slugPart : 'ITEM') . '-' . random_int(100, 999);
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

        // Validate and move optional product image using real MIME detection.
        $imageProduct = '';
        $uploadDir    = __DIR__ . '/../../public/images/products/uploads/';
        $destPath     = '';

        if (isset($_FILES['pimg']) && (int) ($_FILES['pimg']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            try {
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
                    throw new RuntimeException('Unable to create upload directory.');
                }

                $fileTmpPath  = (string) $_FILES['pimg']['tmp_name'];
                $finfo        = new finfo(FILEINFO_MIME_TYPE);
                $mimeType     = $finfo->file($fileTmpPath);
                $allowedMimes = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                    'image/gif'  => 'gif',
                ];

                if (!isset($allowedMimes[$mimeType])) {
                    $errors['pimg'] = 'Only JPG, PNG, WEBP, or GIF images are allowed.';
                } else {
                    $newFileName = uniqid('prod_', true) . '.' . $allowedMimes[$mimeType];
                    $destPath    = $uploadDir . $newFileName;

                    if (move_uploaded_file($fileTmpPath, $destPath)) {
                        $imageProduct = $newFileName;
                    } else {
                        $errors['pimg'] = 'Failed to upload product image.';
                    }
                }
            } catch (Throwable $e) {
                error_log('Product image upload error: ' . $e->getMessage());
                $errors['pimg'] = 'Failed to process product image.';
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
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($destPath !== '' && is_file($destPath)) {
                    @unlink($destPath);
                }

                if ((int) $e->getCode() === 23000) {
                    $errors['sku'] = 'A product with this SKU or barcode already exists.';
                } else {
                    $refId = $makeErrorRef();
                    error_log("Product create DB error [{$refId}]: " . $e->getMessage());
                    $errors['general'] = "Unable to save product right now (Ref: {$refId}).";
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($destPath !== '' && is_file($destPath)) {
                    @unlink($destPath);
                }

                $refId = $makeErrorRef();
                error_log("Product create error [{$refId}]: " . $e->getMessage());
                $errors['general'] = "Unable to save product right now (Ref: {$refId}).";
            }
        }
    }
}

// Render the create view inside the shared layout.
$pageTitle   = 'Add New Product - Store Portal';
$contentView = realpath(__DIR__ . '/../../resources/views/pages/inventory/create.php');

if ($contentView === false || !is_file($contentView)) {
    HttpError::render(500, 'Product create view is missing on the server.');
}

require_once __DIR__ . '/../../resources/views/layouts/app.php';
