<?php
// Resolve current role for role-aware export controls (with safe session fallback).
$filterRole      = strtolower((string) ($_SESSION['role'] ?? ''));
$canExportReport = $canExportReport ?? in_array($filterRole, ['admin', 'manager'], true);

// Normalize incoming filter values safely.
$selectedCategory = trim((string) ($selectedCategory ?? ''));
$search           = trim((string) ($search ?? ''));
$dateFromRaw      = trim((string) ($dateFrom ?? ''));
$dateToRaw        = trim((string) ($dateTo ?? ''));

// Validate YYYY-MM-DD dates strictly before formatting labels.
$fromDt = DateTimeImmutable::createFromFormat('Y-m-d', $dateFromRaw);
$toDt   = DateTimeImmutable::createFromFormat('Y-m-d', $dateToRaw);
$dateFrom = ($fromDt && $fromDt->format('Y-m-d') === $dateFromRaw) ? $dateFromRaw : '';
$dateTo   = ($toDt && $toDt->format('Y-m-d') === $dateToRaw) ? $dateToRaw : '';

$hasCategory = $selectedCategory !== '';
$hasDateFrom = $dateFrom !== '';
$hasDateTo   = $dateTo !== '';
$hasDate     = $hasDateFrom || $hasDateTo;

if ($hasDate) {
    $fromLabel = $hasDateFrom ? date('M d, Y', strtotime($dateFrom)) : 'Start';
    $toLabel   = $hasDateTo ? date('M d, Y', strtotime($dateTo)) : 'End';
    $rangeText = $fromLabel . ' - ' . $toLabel;
} else {
    $rangeText = 'Date range';
}

// Preserve active filters when exporting CSV/PDF.
$exportQuery = http_build_query(array_filter([
    'category'  => $selectedCategory !== '' ? $selectedCategory : null,
    'search'    => $search !== '' ? $search : null,
    'date_from' => $dateFrom !== '' ? $dateFrom : null,
    'date_to'   => $dateTo !== '' ? $dateTo : null,
], static fn($v) => $v !== null));
$exportSuffix = $exportQuery !== '' ? '&' . $exportQuery : '';
?>

<div class="filter-bar mb-4">
    <form method="GET" action="/inventory" id="inventoryFilterForm" class="d-flex flex-wrap align-items-center gap-2">
        <!-- Hidden filter inputs synced by category dropdown and dual-month picker. -->
        <input type="hidden" name="category" id="categoryInput" value="<?php echo htmlspecialchars($selectedCategory, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="date_from" id="dateFromInput" value="<?php echo htmlspecialchars($dateFrom, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="date_to" id="dateToInput" value="<?php echo htmlspecialchars($dateTo, ENT_QUOTES, 'UTF-8'); ?>">

        <!-- Category Dropdown -->
        <div class="dropdown">
            <button
                type="button"
                class="btn filter-trigger rounded-3 d-inline-flex align-items-center gap-2 position-relative <?php echo $hasCategory ? 'is-active' : ''; ?>"
                data-bs-toggle="dropdown"
                data-bs-auto-close="outside"
                aria-expanded="false"
            >
                <i class="bi bi-funnel-fill"></i>
                <span><?php echo $hasCategory ? htmlspecialchars($selectedCategory, ENT_QUOTES, 'UTF-8') : 'Category'; ?></span>
                <i class="bi bi-chevron-down filter-chevron"></i>
                <?php if ($hasCategory): ?>
                    <span class="filter-dot" aria-hidden="true"></span>
                <?php endif; ?>
            </button>

            <div class="dropdown-menu filter-menu rounded-3 p-2">
                <div class="d-flex align-items-center justify-content-between px-2 py-2 border-bottom mb-1">
                    <span class="filter-menu-label text-uppercase fw-semibold text-muted">Categories</span>
                    <?php if ($hasCategory): ?>
                        <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none" data-category-reset="1">
                            Reset
                        </button>
                    <?php endif; ?>
                </div>

                <div class="filter-menu-list d-flex flex-column gap-1">
                    <button
                        type="button"
                        class="dropdown-item filter-option rounded-3 d-flex align-items-center justify-content-between <?php echo !$hasCategory ? 'is-selected' : ''; ?>"
                        data-category-select=""
                    >
                        <span>All Categories</span>
                        <?php if (!$hasCategory): ?><i class="bi bi-check2"></i><?php endif; ?>
                    </button>

                    <?php foreach (($categories ?? []) as $cat): ?>
                        <?php
                        if (!is_array($cat)) {
                            continue;
                        }
                        // Support both current `name` and legacy `Category_Name` keys.
                        $catName  = trim((string) ($cat['name'] ?? $cat['Category_Name'] ?? ''));
                        if ($catName === '') {
                            continue;
                        }
                        $isActive = ($hasCategory && strcasecmp($selectedCategory, $catName) === 0);
                        ?>
                        <button
                            type="button"
                            class="dropdown-item filter-option rounded-3 d-flex align-items-center justify-content-between <?php echo $isActive ? 'is-selected' : ''; ?>"
                            data-category-select="<?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?>"
                        >
                            <span class="text-truncate"><?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php if ($isActive): ?><i class="bi bi-check2"></i><?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Search Input -->
        <div class="filter-search flex-grow-1">
            <div class="input-group">
                <span class="input-group-text filter-search-addon rounded-start-3">
                    <i class="bi bi-search"></i>
                </span>
                <input
                    type="search"
                    name="search"
                    class="form-control filter-search-input rounded-end-3 shadow-none"
                    placeholder="Search products by name or SKU..."
                    value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                    autocomplete="off"
                >
            </div>
        </div>

        <!-- Dual-Month Date Range Picker -->
        <div class="dropdown">
            <button
                type="button"
                class="btn filter-trigger rounded-3 d-inline-flex align-items-center gap-2 <?php echo $hasDate ? 'is-active' : ''; ?>"
                data-bs-toggle="dropdown"
                data-bs-auto-close="outside"
                aria-expanded="false"
            >
                <i class="bi bi-calendar-fill"></i>
                <span id="dateRangeDisplay"><?php echo htmlspecialchars($rangeText, ENT_QUOTES, 'UTF-8'); ?></span>
                <i class="bi bi-chevron-down filter-chevron"></i>
            </button>

            <div class="dropdown-menu dropdown-menu-end range-panel rounded-3 p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                    <div class="d-flex flex-wrap gap-1" role="group" aria-label="Quick date presets">
                        <button type="button" class="btn btn-sm range-preset rounded-2" data-preset="7">7d</button>
                        <button type="button" class="btn btn-sm range-preset rounded-2" data-preset="15">15d</button>
                        <button type="button" class="btn btn-sm range-preset rounded-2" data-preset="30">30d</button>
                        <button type="button" class="btn btn-sm range-preset rounded-2" data-preset="month">This Month</button>
                    </div>
                    <span class="small text-muted" id="rangeSelectionHint">Select start and end</span>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="range-calendar-box rounded-3 p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-semibold text-dark small" id="startMonthTitle">Start Date</span>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn range-nav-btn rounded-start-2" data-calendar-nav="-1" data-calendar-type="start" aria-label="Previous start month">
                                        <i class="bi bi-chevron-left"></i>
                                    </button>
                                    <button type="button" class="btn range-nav-btn rounded-end-2" data-calendar-nav="1" data-calendar-type="start" aria-label="Next start month">
                                        <i class="bi bi-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                            <div id="startCalendarContainer"></div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="range-calendar-box rounded-3 p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-semibold text-dark small" id="endMonthTitle">End Date</span>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn range-nav-btn rounded-start-2" data-calendar-nav="-1" data-calendar-type="end" aria-label="Previous end month">
                                        <i class="bi bi-chevron-left"></i>
                                    </button>
                                    <button type="button" class="btn range-nav-btn rounded-end-2" data-calendar-nav="1" data-calendar-type="end" aria-label="Next end month">
                                        <i class="bi bi-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                            <div id="endCalendarContainer"></div>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between gap-2 pt-3 mt-3 border-top">
                    <button type="button" class="btn btn-sm filter-trigger rounded-3 px-3" id="clearDateRangeBtn">
                        Clear dates
                    </button>
                    <button type="submit" class="btn btn-sm btn-dark rounded-3 px-4 fw-medium">
                        Apply range
                    </button>
                </div>
            </div>
        </div>

        <!-- Export Menu -->
        <?php if ($canExportReport): ?>
            <div class="ms-auto">
                <div class="dropdown">
                    <button
                        type="button"
                        class="btn filter-trigger rounded-3 d-inline-flex align-items-center gap-2"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                        title="Export inventory"
                    >
                        <i class="bi bi-cloud-arrow-down-fill"></i>
                        <span class="d-none d-sm-inline">Export</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end filter-menu rounded-3 p-2">
                        <li class="px-2 py-1">
                            <span class="filter-menu-label text-uppercase fw-semibold text-muted">Export Data</span>
                        </li>
                        <li>
                            <a class="dropdown-item filter-option rounded-3 d-flex align-items-center gap-2" href="/inventory/export?type=csv<?php echo htmlspecialchars($exportSuffix, ENT_QUOTES, 'UTF-8'); ?>">
                                <i class="bi bi-filetype-csv text-success"></i>
                                <span>Export as CSV</span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item filter-option rounded-3 d-flex align-items-center gap-2" href="/inventory/export?type=pdf<?php echo htmlspecialchars($exportSuffix, ENT_QUOTES, 'UTF-8'); ?>">
                                <i class="bi bi-filetype-pdf text-danger"></i>
                                <span>Export as PDF</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </form>

    <?php if ($hasCategory || $hasDate || $search !== ''): ?>
        <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
            <span class="small text-muted">Active filters:</span>
            <?php if ($hasCategory): ?>
                <span class="badge filter-chip rounded-pill fw-medium">
                    Category: <?php echo htmlspecialchars($selectedCategory, ENT_QUOTES, 'UTF-8'); ?>
                </span>
            <?php endif; ?>
            <?php if ($hasDate): ?>
                <span class="badge filter-chip rounded-pill fw-medium">
                    Range: <?php echo htmlspecialchars($rangeText, ENT_QUOTES, 'UTF-8'); ?>
                </span>
            <?php endif; ?>
            <?php if ($search !== ''): ?>
                <span class="badge filter-chip rounded-pill fw-medium">
                    Search: "<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                </span>
            <?php endif; ?>
            <a href="/inventory" class="small text-decoration-none fw-medium text-danger ms-1">
                Clear all
            </a>
        </div>
    <?php endif; ?>
</div>
