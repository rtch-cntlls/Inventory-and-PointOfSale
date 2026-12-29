<?php
// Resolve role-based permissions with a session fallback for safe partial rendering.
$viewRole          = strtolower((string) ($_SESSION['role'] ?? ''));
$canEditCatalog    = $canEditCatalog ?? in_array($viewRole, ['admin', 'manager'], true);
$canRestock        = $canRestock ?? in_array($viewRole, ['admin', 'manager'], true);
$canDeleteProducts = $canDeleteProducts ?? ($viewRole === 'admin');

// Ensure a CSRF token is available for delete actions.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['csrf_token'];

// Shared inventory navigation and filter bar.
include_once __DIR__ . '/../../partials/inventory-nav.php';
include_once __DIR__ . '/../../pages/inventory/includes/filter.php';

// Normalize pagination metadata safely.
$totalProducts = (int) ($totalProducts ?? (is_array($products ?? null) ? count($products) : 0));
$perPage       = max(1, (int) ($perPage ?? 10));
$currentPage   = max(1, (int) ($currentPage ?? 1));
$totalPages    = max(1, (int) ($totalPages ?? 1));
$offset        = max(0, (int) ($offset ?? 0));
$showingFrom   = $totalProducts > 0 ? ($offset + 1) : 0;
$showingTo     = $totalProducts > 0 ? min($totalProducts, $offset + count($products ?? [])) : 0;

// Build pagination URLs while stripping modal/action parameters.
$buildPageUrl = static function (int $page): string {
    $params = $_GET;
    unset($params['id'], $params['action']);
    $params['page'] = $page;
    return '/inventory?' . http_build_query($params);
};

$windowStart = max(1, $currentPage - 2);
$windowEnd   = min($totalPages, $currentPage + 2);
?>

<!-- Success flash alert -->
<?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success border rounded-3 d-flex align-items-center justify-content-between gap-3 px-4 py-3 mb-3 inventory-alert-success js-inventory-alert"
         role="alert">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="inventory-alert-icon rounded-2 d-flex align-items-center justify-content-center flex-shrink-0">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <div class="small fw-medium text-dark mb-0">
                <?php echo htmlspecialchars((string) $flashSuccess, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </div>
        <button type="button"
                class="btn-close shadow-none flex-shrink-0"
                data-bs-dismiss="alert"
                aria-label="Dismiss alert"></button>
    </div>
<?php endif; ?>

<!-- Error flash alert (surfaces DB/validation/restock/delete failures) -->
<?php if (!empty($flashError)): ?>
    <div class="alert alert-danger border rounded-3 d-flex align-items-center justify-content-between gap-3 px-4 py-3 mb-3 js-inventory-alert"
         role="alert">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="inventory-alert-icon rounded-2 d-flex align-items-center justify-content-center flex-shrink-0">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
            <div class="small fw-medium text-dark mb-0">
                <?php echo htmlspecialchars((string) $flashError, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </div>
        <button type="button"
                class="btn-close shadow-none flex-shrink-0"
                data-bs-dismiss="alert"
                aria-label="Dismiss alert"></button>
    </div>
<?php endif; ?>

<!-- Main Inventory Card -->
<div class="card widget-card border rounded-3 bg-white overflow-hidden"
     data-invalid-stock="<?php echo (!empty($showModal) && $product === null) ? '1' : '0'; ?>">
    <div class="card-header widget-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="widget-icon rounded-3 d-flex align-items-center justify-content-center">
                <i class="bi bi-box-seam-fill"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h5 class="widget-title fw-semibold text-dark mb-0">
                        Product Inventory
                    </h5>
                    <span class="badge widget-count rounded-pill fw-medium tabular-nums">
                        <?php echo $totalProducts; ?> items
                    </span>
                </div>
                <p class="widget-subtitle text-muted mb-0">
                    Manage pricing, stock levels, and product availability
                </p>
            </div>
        </div>
    </div>

    <div class="card-body p-0">
        <?php if (!empty($products)): ?>
            <!-- Desktop Table View -->
            <div class="table-responsive inventory-scroll d-none d-md-block">
                <table class="table widget-table align-middle mb-0">
                    <thead class="sticky-top">
                        <tr>
                            <th class="ps-4">SKU</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th class="text-end">Unit Price</th>
                            <th class="text-end">Stock</th>
                            <th class="text-center">Status</th>
                            <th class="pe-4 text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $row): ?>
                            <?php
                            $productId    = (int) ($row['id'] ?? 0);
                            $sku          = (string) ($row['sku'] ?? ('PD-' . $productId));
                            $barcode      = trim((string) ($row['barcode'] ?? ''));
                            $brand        = trim((string) ($row['brand'] ?? ''));
                            $unit         = (string) ($row['unit'] ?? 'pc');
                            $packSize     = trim((string) ($row['pack_size'] ?? ''));
                            $productName  = ucwords(strtolower((string) ($row['name'] ?? '')));
                            $category     = (string) ($row['category_name'] ?? 'Uncategorized');
                            $price        = (float) ($row['unit_price'] ?? 0);
                            $stock        = (int) ($row['stock_qty'] ?? 0);
                            $reorderLevel = (int) ($row['reorder_level'] ?? 10);
                            $isActive     = (int) ($row['is_active'] ?? 1) === 1;
                            $initial      = strtoupper(mb_substr(trim($productName), 0, 1)) ?: 'P';

                            $isOut       = ($stock <= 0);
                            $isLow       = (!$isOut && $stock <= $reorderLevel);
                            $statusClass = !$isActive ? 'is-out' : ($isOut ? 'is-out' : ($isLow ? 'is-low' : 'is-active'));
                            $statusIcon  = !$isActive
                                ? 'bi-slash-circle-fill'
                                : ($isOut ? 'bi-exclamation-circle-fill' : ($isLow ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill'));
                            $statusText  = !$isActive ? 'Inactive' : ($isOut ? 'Out of Stock' : ($isLow ? 'Low Stock' : 'In Stock'));

                            $metaParts   = array_filter([$brand, $packSize]);
                            $hasRowMenus = $canRestock || $canEditCatalog || $canDeleteProducts;
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="inventory-sku text-muted fw-medium tabular-nums">
                                        <?php echo htmlspecialchars($sku, ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <?php if ($barcode !== ''): ?>
                                        <div class="small text-muted tabular-nums">
                                            <?php echo htmlspecialchars($barcode, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="widget-avatar widget-avatar-indigo rounded-2 d-flex align-items-center justify-content-center fw-semibold flex-shrink-0">
                                            <?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="widget-primary-text fw-medium text-dark text-truncate">
                                                <?php echo htmlspecialchars($productName, ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                            <?php if (!empty($metaParts)): ?>
                                                <div class="small text-muted text-truncate">
                                                    <?php echo htmlspecialchars(implode(' · ', $metaParts), ENT_QUOTES, 'UTF-8'); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge widget-pill rounded-pill fw-medium">
                                        <?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <span class="widget-emphasis-text fw-semibold text-dark tabular-nums text-nowrap">
                                        ₱<?php echo number_format($price, 2); ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <span class="fw-medium tabular-nums <?php echo $isOut ? 'text-danger' : ($isLow ? 'text-warning-emphasis' : 'text-dark'); ?>">
                                        <?php echo number_format($stock); ?> <?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill fw-semibold d-inline-flex align-items-center gap-1 px-2 py-1 inventory-status <?php echo $statusClass; ?>">
                                        <i class="bi <?php echo $statusIcon; ?>"></i>
                                        <?php echo $statusText; ?>
                                    </span>
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <a href="/inventory?id=<?php echo $productId; ?>&action=show"
                                           class="btn btn-sm btn-primary border-0 rounded-3 px-3 py-1 fw-medium d-inline-flex align-items-center gap-1 inv-tip"
                                           data-tip="View product details"
                                           aria-label="View product details">
                                            <i class="bi bi-eye"></i>
                                            <span>View</span>
                                        </a>

                                        <?php if ($hasRowMenus): ?>
                                            <div class="dropdown position-static">
                                                <button type="button"
                                                        class="btn inventory-more rounded-3 px-2 py-1 inv-tip"
                                                        data-tip="More actions"
                                                        data-bs-toggle="dropdown"
                                                        data-bs-boundary="viewport"
                                                        data-bs-popper-config='{"strategy":"fixed"}'
                                                        aria-expanded="false"
                                                        aria-label="More actions">
                                                    <i class="bi bi-three-dots-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end filter-menu rounded-3 p-2 inventory-action-menu">
                                                    <?php if ($canRestock): ?>
                                                        <li>
                                                            <a class="dropdown-item filter-option rounded-3 d-flex align-items-center gap-2"
                                                               href="/inventory?id=<?php echo $productId; ?>&action=productModal">
                                                                <i class="bi bi-plus-circle text-dark"></i>
                                                                <span>Add Stock</span>
                                                            </a>
                                                        </li>
                                                    <?php endif; ?>
                                                    <?php if ($canEditCatalog): ?>
                                                        <li>
                                                            <a class="dropdown-item filter-option rounded-3 d-flex align-items-center gap-2"
                                                               href="/inventory?id=<?php echo $productId; ?>&action=editModal">
                                                                <i class="bi bi-pencil text-dark"></i>
                                                                <span>Edit Product</span>
                                                            </a>
                                                        </li>
                                                    <?php endif; ?>
                                                    <?php if ($canDeleteProducts): ?>
                                                        <li>
                                                            <button type="button"
                                                                    class="dropdown-item filter-option inventory-menu-danger rounded-3 d-flex align-items-center gap-2 js-delete-product"
                                                                    data-product-id="<?php echo $productId; ?>"
                                                                    data-product-name="<?php echo htmlspecialchars($productName, ENT_QUOTES, 'UTF-8'); ?>"
                                                                    data-csrf-token="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                                                <i class="bi bi-trash-fill"></i>
                                                                <span>Delete Product</span>
                                                            </button>
                                                        </li>
                                                    <?php endif; ?>
                                                </ul>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="inventory-mobile-list d-md-none p-3 d-flex flex-column gap-3">
                <?php foreach ($products as $row): ?>
                    <?php
                    $productId    = (int) ($row['id'] ?? 0);
                    $sku          = (string) ($row['sku'] ?? ('PD-' . $productId));
                    $unit         = (string) ($row['unit'] ?? 'pc');
                    $productName  = ucwords(strtolower((string) ($row['name'] ?? '')));
                    $category     = (string) ($row['category_name'] ?? 'Uncategorized');
                    $price        = (float) ($row['unit_price'] ?? 0);
                    $stock        = (int) ($row['stock_qty'] ?? 0);
                    $reorderLevel = (int) ($row['reorder_level'] ?? 10);
                    $isActive     = (int) ($row['is_active'] ?? 1) === 1;
                    $initial      = strtoupper(mb_substr(trim($productName), 0, 1)) ?: 'P';

                    $isOut       = ($stock <= 0);
                    $isLow       = (!$isOut && $stock <= $reorderLevel);
                    $statusClass = !$isActive ? 'is-out' : ($isOut ? 'is-out' : ($isLow ? 'is-low' : 'is-active'));
                    $statusIcon  = !$isActive
                        ? 'bi-slash-circle-fill'
                        : ($isOut ? 'bi-exclamation-circle-fill' : ($isLow ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill'));
                    $statusText  = !$isActive ? 'Inactive' : ($isOut ? 'Out of Stock' : ($isLow ? 'Low Stock' : 'In Stock'));
                    $hasRowMenus = $canRestock || $canEditCatalog || $canDeleteProducts;
                    ?>
                    <div class="inventory-mobile-card rounded-3 border p-3 bg-white">
                        <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <div class="widget-avatar widget-avatar-indigo rounded-2 d-flex align-items-center justify-content-center fw-semibold flex-shrink-0">
                                    <?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                                <div class="min-w-0">
                                    <div class="fw-semibold text-dark text-truncate">
                                        <?php echo htmlspecialchars($productName, ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                        <span class="inventory-sku text-muted tabular-nums">
                                            <?php echo htmlspecialchars($sku, ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                        <span class="text-muted">&middot;</span>
                                        <span class="badge widget-pill rounded-pill fw-medium">
                                            <?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <span class="badge rounded-pill fw-semibold d-inline-flex align-items-center gap-1 px-2 py-1 inventory-status flex-shrink-0 <?php echo $statusClass; ?>">
                                <i class="bi <?php echo $statusIcon; ?>"></i>
                                <?php echo $statusText; ?>
                            </span>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div class="inventory-mobile-metric border-0 rounded-3 border p-2">
                                    <span class="text-muted d-block fw-semibold inventory-mobile-label">Unit Price</span>
                                    <span class="fw-semibold text-dark tabular-nums">
                                        ₱<?php echo number_format($price, 2); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="inventory-mobile-metric border-0 rounded-3 border p-2">
                                    <span class="text-muted d-block fw-semibold inventory-mobile-label">Stock</span>
                                    <span class="fw-semibold tabular-nums <?php echo $isOut ? 'text-danger' : ($isLow ? 'text-warning-emphasis' : 'text-dark'); ?>">
                                        <?php echo number_format($stock); ?> <?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
                            <a href="/inventory?id=<?php echo $productId; ?>&action=show"
                               class="btn btn-sm btn-dark border-0 rounded-3 px-3 py-2 fw-medium d-inline-flex align-items-center justify-content-center gap-1 flex-grow-1">
                                <i class="bi bi-eye"></i>
                                <span>View Details</span>
                            </a>

                            <?php if ($hasRowMenus): ?>
                                <div class="dropdown">
                                    <button type="button"
                                            class="btn inventory-more rounded-3 px-3 py-2"
                                            data-bs-toggle="dropdown"
                                            data-bs-boundary="viewport"
                                            data-bs-popper-config='{"strategy":"fixed"}'
                                            aria-expanded="false"
                                            aria-label="More actions">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end filter-menu rounded-3 p-2 inventory-action-menu">
                                        <?php if ($canRestock): ?>
                                            <li>
                                                <a class="dropdown-item filter-option rounded-3 d-flex align-items-center gap-2"
                                                   href="/inventory?id=<?php echo $productId; ?>&action=productModal">
                                                    <i class="bi bi-plus-circle text-dark"></i>
                                                    <span>Add Stock</span>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        <?php if ($canEditCatalog): ?>
                                            <li>
                                                <a class="dropdown-item filter-option rounded-3 d-flex align-items-center gap-2"
                                                   href="/inventory?id=<?php echo $productId; ?>&action=editModal">
                                                    <i class="bi bi-pencil text-dark"></i>
                                                    <span>Edit Product</span>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        <?php if ($canDeleteProducts): ?>
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item filter-option inventory-menu-danger rounded-3 d-flex align-items-center gap-2 js-delete-product"
                                                        data-product-id="<?php echo $productId; ?>"
                                                        data-product-name="<?php echo htmlspecialchars($productName, ENT_QUOTES, 'UTF-8'); ?>"
                                                        data-csrf-token="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <i class="bi bi-trash-fill"></i>
                                                    <span>Delete Product</span>
                                                </button>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination Bar -->
            <div class="border-top px-4 py-3 bg-white d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="small text-muted tabular-nums">
                    Showing <span class="fw-semibold text-dark"><?php echo $showingFrom; ?></span>–<span class="fw-semibold text-dark"><?php echo $showingTo; ?></span>
                    of <span class="fw-semibold text-dark"><?php echo $totalProducts; ?></span>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Inventory pagination">
                        <ul class="pagination pagination-sm mb-0 gap-1 category-pagination">
                            <li class="page-item <?php echo $currentPage <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link rounded-3"
                                   href="<?php echo htmlspecialchars($buildPageUrl(max(1, $currentPage - 1)), ENT_QUOTES, 'UTF-8'); ?>"
                                   aria-label="Previous page">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>

                            <?php if ($windowStart > 1): ?>
                                <li class="page-item">
                                    <a class="page-link rounded-3 tabular-nums"
                                       href="<?php echo htmlspecialchars($buildPageUrl(1), ENT_QUOTES, 'UTF-8'); ?>">1</a>
                                </li>
                                <?php if ($windowStart > 2): ?>
                                    <li class="page-item disabled"><span class="page-link border-0 bg-transparent">&hellip;</span></li>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php for ($p = $windowStart; $p <= $windowEnd; $p++): ?>
                                <li class="page-item <?php echo $p === $currentPage ? 'active' : ''; ?>">
                                    <a class="page-link rounded-3 tabular-nums"
                                       href="<?php echo htmlspecialchars($buildPageUrl($p), ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo $p; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($windowEnd < $totalPages): ?>
                                <?php if ($windowEnd < $totalPages - 1): ?>
                                    <li class="page-item disabled"><span class="page-link border-0 bg-transparent">&hellip;</span></li>
                                <?php endif; ?>
                                <li class="page-item">
                                    <a class="page-link rounded-3 tabular-nums"
                                       href="<?php echo htmlspecialchars($buildPageUrl($totalPages), ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo $totalPages; ?>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <li class="page-item <?php echo $currentPage >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link rounded-3"
                                   href="<?php echo htmlspecialchars($buildPageUrl(min($totalPages, $currentPage + 1)), ENT_QUOTES, 'UTF-8'); ?>"
                                   aria-label="Next page">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5 px-4">
                <div class="widget-empty-icon rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                    <i class="bi bi-search text-secondary"></i>
                </div>
                <div class="widget-primary-text fw-medium text-dark mb-1">
                    No products found
                </div>
                <p class="widget-meta-text text-muted mb-0">
                    Try adjusting your search query or category filter.
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include_once __DIR__ . '/../../pages/inventory/includes/add-stock.php'; ?>
<?php include_once __DIR__ . '/../../pages/inventory/includes/edit-product.php'; ?>
