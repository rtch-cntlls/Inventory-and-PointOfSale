<?php
// Resolve role-based permissions with a session fallback so the view stays safe if rendered standalone.
$viewRole          = strtolower((string) ($_SESSION['role'] ?? ''));
$canCreateCategory = $canCreateCategory ?? in_array($viewRole, ['admin', 'manager'], true);
$canDeleteCategory = $canDeleteCategory ?? ($viewRole === 'admin');

// Ensure a CSRF token is available for create and delete POST forms.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['csrf_token'];

// Shared inventory navigation bar.
include_once __DIR__ . '/../../partials/inventory-nav.php';

// Normalize pagination bounds and counts safely.
$totalCategories = (int) ($totalCategories ?? (is_array($categories ?? null) ? count($categories) : 0));
$perPage         = max(1, (int) ($perPage ?? 10));
$currentPage     = max(1, (int) ($currentPage ?? 1));
$totalPages      = max(1, (int) ($totalPages ?? 1));
$offset          = max(0, (int) ($offset ?? 0));
$showingFrom     = $totalCategories > 0 ? ($offset + 1) : 0;
$showingTo       = $totalCategories > 0 ? min($totalCategories, $offset + count($categories ?? [])) : 0;

// Preserve active query parameters when generating pagination links.
$buildPageUrl = static function (int $page): string {
    $params = $_GET;
    $params['page'] = $page;
    return '/category?' . http_build_query($params);
};

$windowStart = max(1, $currentPage - 2);
$windowEnd   = min($totalPages, $currentPage + 2);
?>

<!-- One-time flash alerts for category mutations and list-load failures -->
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

<div class="row g-4 align-items-start"
     data-category-page="1">
    <!-- Left Column: Add Category Card -->
    <div class="col-lg-4">
        <div class="card widget-card border rounded-3 bg-white overflow-hidden">
            <div class="card-header widget-header bg-white border-bottom py-3 px-4 d-flex align-items-center gap-3">
                <div class="widget-icon widget-icon-indigo rounded-3 d-flex align-items-center justify-content-center">
                    <i class="bi bi-grid-fill"></i>
                </div>
                <div>
                    <h5 class="widget-title fw-semibold text-dark mb-0">Add New Category</h5>
                    <p class="widget-subtitle text-muted mb-0">Create a new inventory category</p>
                </div>
            </div>

            <div class="card-body p-4">
                <?php if (!$canCreateCategory): ?>
                    <div class="alert alert-warning rounded-3 border border-warning-subtle bg-warning-subtle text-dark small mb-3 py-2 px-3" role="alert">
                        Your current role cannot create categories.
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger rounded-3 border border-danger-subtle bg-danger-subtle text-danger small mb-3 py-2 px-3" role="alert">
                        <?php echo htmlspecialchars((string) $errors['general'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form action="/category" method="POST" novalidate>
                    <!-- CSRF token required by CategoryController POST handlers -->
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="mb-3">
                        <label for="categoryNameInput" class="form-label small fw-medium text-dark">
                            Category Name
                        </label>
                        <input type="text"
                               id="categoryNameInput"
                               name="category"
                               class="form-control category-input rounded-3 <?php echo !empty($errors['category']) ? 'is-invalid' : ''; ?>"
                               value="<?php echo htmlspecialchars((string) ($categoryName ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                               placeholder="e.g. Beverages"
                               <?php echo !$canCreateCategory ? 'disabled' : ''; ?>
                               required
                               autofocus>
                        <?php if (!empty($errors['category'])): ?>
                            <div class="invalid-feedback small">
                                <?php echo htmlspecialchars((string) $errors['category'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="categoryDescriptionInput" class="form-label small fw-medium text-dark">
                            Description <span class="text-muted fw-normal">(optional)</span>
                        </label>
                        <textarea id="categoryDescriptionInput"
                                  name="description"
                                  rows="2"
                                  class="form-control category-input rounded-3"
                                  placeholder="Short notes for this group"
                                  <?php echo !$canCreateCategory ? 'disabled' : ''; ?>><?php echo htmlspecialchars((string) ($description ?? $_POST['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label for="categorySortOrderInput" class="form-label small fw-medium text-dark">
                            Sort Order
                        </label>
                        <input type="number"
                               id="categorySortOrderInput"
                               name="sort_order"
                               class="form-control category-input rounded-3 tabular-nums"
                               value="<?php echo (int) ($sortOrder ?? $_POST['sort_order'] ?? 0); ?>"
                               min="0"
                               <?php echo !$canCreateCategory ? 'disabled' : ''; ?>>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <button type="submit"
                                name="back"
                                class="btn btn-sm border-0 rounded-3 w-50 py-2 fw-medium">
                            Cancel
                        </button>
                        <button type="submit"
                                name="add"
                                class="btn btn-sm btn-dark rounded-3 w-50 py-2 fw-semibold d-inline-flex align-items-center justify-content-center gap-2"
                                <?php echo !$canCreateCategory ? 'disabled' : ''; ?>>
                            <i class="bi bi-plus-lg"></i>
                            <span>Add Category</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Category List Card -->
    <div class="col-lg-8">
        <div class="card widget-card border rounded-3 bg-white overflow-hidden">
            <div class="card-header widget-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="widget-icon widget-icon-sky rounded-3 d-flex align-items-center justify-content-center">
                        <i class="bi bi-tags-fill"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="widget-title fw-semibold text-dark mb-0">Category List</h5>
                            <span class="badge widget-count rounded-pill fw-medium tabular-nums">
                                <?php echo $totalCategories; ?> total
                            </span>
                        </div>
                        <p class="widget-subtitle text-muted mb-0">
                            Overview of all product categories and creation logs
                        </p>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <?php if (!empty($categories)): ?>
                    <!-- Desktop Table View -->
                    <div class="table-responsive category-scroll d-none d-md-block">
                        <table class="table widget-table align-middle mb-0">
                            <thead class="sticky-top">
                                <tr>
                                    <th class="ps-4 text-center category-col-index">#</th>
                                    <th>Category Name</th>
                                    <th>Date Added</th>
                                    <?php if ($canDeleteCategory): ?>
                                        <th class="pe-4 text-end category-col-actions">Actions</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $count = 1; foreach ($categories as $cat): ?>
                                    <?php
                                    $catId      = (int) ($cat['id'] ?? 0);
                                    $rawCatName = (string) ($cat['name'] ?? '');
                                    $catDesc    = trim((string) ($cat['description'] ?? ''));
                                    $catName    = ucwords(strtolower(trim($rawCatName))) ?: 'Unnamed';
                                    $initial    = strtoupper(mb_substr(trim($catName), 0, 1)) ?: 'C';
                                    $rowNumber  = $offset + ($count++);

                                    $rawDate   = (string) ($cat['created_at'] ?? '');
                                    $dt        = $rawDate !== '' ? date_create($rawDate) : false;
                                    $dateLabel = $dt !== false ? $dt->format('M j, Y') : '—';
                                    $timeLabel = $dt !== false ? $dt->format('g:i A') : '';
                                    ?>
                                    <tr>
                                        <td class="ps-4 text-center text-muted fw-medium tabular-nums">
                                            <?php echo $rowNumber; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="widget-avatar widget-avatar-indigo rounded-2 d-flex align-items-center justify-content-center fw-semibold flex-shrink-0">
                                                    <?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="widget-primary-text fw-medium text-dark text-truncate">
                                                        <?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?>
                                                    </div>
                                                    <?php if ($catDesc !== ''): ?>
                                                        <div class="small text-muted text-truncate">
                                                            <?php echo htmlspecialchars($catDesc, ENT_QUOTES, 'UTF-8'); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small fw-medium text-dark tabular-nums">
                                                <?php echo htmlspecialchars($dateLabel, ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                            <?php if ($timeLabel !== ''): ?>
                                                <div class="text-muted category-time tabular-nums">
                                                    <?php echo htmlspecialchars($timeLabel, ENT_QUOTES, 'UTF-8'); ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <?php if ($canDeleteCategory): ?>
                                            <td class="pe-4 text-end">
                                                <form method="POST" action="/category" class="d-inline js-category-delete-form">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <input type="hidden" name="category_id" value="<?php echo $catId; ?>">
                                                    <input type="hidden" name="delete" value="1">
                                                    <button type="button"
                                                            class="btn btn-sm category-delete-btn rounded-3 px-2 py-1 inv-tip js-delete-category"
                                                            data-tip="Delete category"
                                                            data-category-name="<?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?>"
                                                            aria-label="Delete category">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View -->
                    <div class="category-mobile-list d-md-none p-3 d-flex flex-column gap-3">
                        <?php $count = 1; foreach ($categories as $cat): ?>
                            <?php
                            $catId      = (int) ($cat['id'] ?? 0);
                            $rawCatName = (string) ($cat['name'] ?? '');
                            $catName    = ucwords(strtolower(trim($rawCatName))) ?: 'Unnamed';
                            $initial    = strtoupper(mb_substr(trim($catName), 0, 1)) ?: 'C';
                            $rowNumber  = $offset + ($count++);

                            $rawDate  = (string) ($cat['created_at'] ?? '');
                            $dt       = $rawDate !== '' ? date_create($rawDate) : false;
                            $logLabel = $dt !== false ? $dt->format('M j, Y · g:i A') : 'No date log';
                            ?>
                            <div class="category-mobile-card rounded-3 border p-3 bg-white d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <div class="widget-avatar widget-avatar-indigo rounded-2 d-flex align-items-center justify-content-center fw-semibold flex-shrink-0">
                                        <?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-dark text-truncate">
                                            <?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div class="small text-muted tabular-nums">
                                            #<?php echo $rowNumber; ?> &middot; <?php echo htmlspecialchars($logLabel, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    </div>
                                </div>

                                <?php if ($canDeleteCategory): ?>
                                    <form method="POST" action="/category" class="d-inline js-category-delete-form flex-shrink-0">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="category_id" value="<?php echo $catId; ?>">
                                        <input type="hidden" name="delete" value="1">
                                        <button type="button"
                                                class="btn btn-sm category-delete-btn rounded-3 px-2 py-2 js-delete-category"
                                                data-category-name="<?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?>"
                                                aria-label="Delete category">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination Bar -->
                    <div class="border-top px-4 py-3 bg-white d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="small text-muted tabular-nums">
                            Showing <span class="fw-semibold text-dark"><?php echo $showingFrom; ?></span>–<span class="fw-semibold text-dark"><?php echo $showingTo; ?></span>
                            of <span class="fw-semibold text-dark"><?php echo $totalCategories; ?></span>
                        </div>

                        <?php if ($totalPages > 1): ?>
                            <nav aria-label="Category pagination">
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
                            <i class="bi bi-folder2-open text-secondary"></i>
                        </div>
                        <div class="widget-primary-text fw-medium text-dark mb-1">
                            No categories found
                        </div>
                        <p class="widget-meta-text text-muted mb-0">
                            Get started by adding your first category on the left.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
