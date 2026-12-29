<?php
// Normalize filter state for status dropdown, search input, and single custom date calendar.
$search       = (string) ($search ?? '');
$statusFilter = strtolower((string) ($statusFilter ?? 'all'));
$dateFilter   = trim((string) ($dateFilter ?? ''));

// Validate YYYY-MM-DD strictly before formatting labels.
$dateDt     = DateTimeImmutable::createFromFormat('Y-m-d', $dateFilter);
$dateFilter = ($dateDt && $dateDt->format('Y-m-d') === $dateFilter) ? $dateFilter : '';

$hasStatus = ($statusFilter !== '' && $statusFilter !== 'all');
$hasDate   = ($dateFilter !== '');
$hasSearch = ($search !== '');
$hasAny    = ($hasStatus || $hasDate || $hasSearch);

$statusLabels = [
    'pending' => 'Pending',
    'partial' => 'Partial',
    'paid'    => 'Paid',
];

$statusText = $hasStatus ? ($statusLabels[$statusFilter] ?? ucfirst($statusFilter)) : 'Status';
$dateText   = $hasDate ? $dateDt->format('M d, Y') : 'Custom date';
?>

<div class="filter-bar mb-4">
    <!-- Filter Form: Syncs status dropdown & single custom calendar into GET /debtors -->
    <form method="GET" action="/debtors" id="debtorsFilterForm" class="d-flex flex-wrap align-items-center gap-2">
        <input type="hidden" name="status" id="debtorsStatusInput" value="<?php echo htmlspecialchars($hasStatus ? $statusFilter : 'all', ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="date" id="debtorsDateInput" value="<?php echo htmlspecialchars($dateFilter, ENT_QUOTES, 'UTF-8'); ?>">

        <!-- Status Dropdown -->
        <div class="dropdown">
            <button
                type="button"
                class="btn filter-trigger rounded-3 d-inline-flex align-items-center gap-2 position-relative <?php echo $hasStatus ? 'is-active' : ''; ?>"
                data-bs-toggle="dropdown"
                data-bs-auto-close="outside"
                aria-expanded="false"
            >
                <i class="bi bi-check2-circle"></i>
                <span><?php echo htmlspecialchars($statusText, ENT_QUOTES, 'UTF-8'); ?></span>
                <i class="bi bi-chevron-down filter-chevron"></i>
                <?php if ($hasStatus): ?>
                    <span class="filter-dot" aria-hidden="true"></span>
                <?php endif; ?>
            </button>

            <div class="dropdown-menu filter-menu rounded-3 p-2">
                <div class="d-flex align-items-center justify-content-between px-2 py-2 border-bottom mb-1">
                    <span class="filter-menu-label text-uppercase fw-semibold text-muted">Status</span>
                    <?php if ($hasStatus): ?>
                        <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none" data-debtors-filter="status" data-value="all">
                            Reset
                        </button>
                    <?php endif; ?>
                </div>

                <div class="filter-menu-list d-flex flex-column gap-1">
                    <button
                        type="button"
                        class="dropdown-item filter-option rounded-3 d-flex align-items-center justify-content-between <?php echo !$hasStatus ? 'is-selected' : ''; ?>"
                        data-debtors-filter="status"
                        data-value="all"
                    >
                        <span>All Statuses</span>
                        <?php if (!$hasStatus): ?><i class="bi bi-check2"></i><?php endif; ?>
                    </button>

                    <?php foreach ($statusLabels as $key => $label): ?>
                        <?php $isSelected = ($statusFilter === $key); ?>
                        <button
                            type="button"
                            class="dropdown-item filter-option rounded-3 d-flex align-items-center justify-content-between <?php echo $isSelected ? 'is-selected' : ''; ?>"
                            data-debtors-filter="status"
                            data-value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>"
                        >
                            <span><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php if ($isSelected): ?><i class="bi bi-check2"></i><?php endif; ?>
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
                    placeholder="Search customer or receipt #..."
                    value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                    autocomplete="off"
                >
            </div>
        </div>

        <!-- Single Custom Date Calendar Panel (matches range-panel styling) -->
        <div class="dropdown">
            <button
                type="button"
                class="btn filter-trigger rounded-3 d-inline-flex align-items-center gap-2 position-relative <?php echo $hasDate ? 'is-active' : ''; ?>"
                data-bs-toggle="dropdown"
                data-bs-auto-close="outside"
                aria-expanded="false"
            >
                <i class="bi bi-calendar-fill"></i>
                <span id="debtorsDateDisplay"><?php echo htmlspecialchars($dateText, ENT_QUOTES, 'UTF-8'); ?></span>
                <i class="bi bi-chevron-down filter-chevron"></i>
                <?php if ($hasDate): ?>
                    <span class="filter-dot" aria-hidden="true"></span>
                <?php endif; ?>
            </button>

            <div class="dropdown-menu dropdown-menu-end range-panel rounded-3 p-4" style="width: 310px; max-width: calc(100vw - 2rem);">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                    <div class="d-flex flex-wrap gap-1" role="group" aria-label="Quick date presets">
                        <button type="button" class="btn btn-sm range-preset rounded-2" data-debtors-preset="today">Today</button>
                        <button type="button" class="btn btn-sm range-preset rounded-2" data-debtors-preset="yesterday">Yesterday</button>
                    </div>
                    <span class="small text-muted" id="debtorsDateHint">
                        <?php echo $hasDate ? htmlspecialchars($dateDt->format('M d, Y'), ENT_QUOTES, 'UTF-8') : 'Select one date'; ?>
                    </span>
                </div>

                <div class="range-calendar-box rounded-3 p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-semibold text-dark small" id="debtorsMonthTitle">Month</span>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn range-nav-btn rounded-start-2" id="debtorsPrevMonth" aria-label="Previous month">
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            <button type="button" class="btn range-nav-btn rounded-end-2" id="debtorsNextMonth" aria-label="Next month">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                    <div id="debtorsCalendarContainer"></div>
                </div>

                <div class="d-flex align-items-center justify-content-between gap-2 pt-3 mt-3 border-top">
                    <button type="button" class="btn btn-sm filter-trigger rounded-3 px-3" id="debtorsClearDateBtn">
                        Clear date
                    </button>
                    <button type="submit" class="btn btn-sm btn-dark rounded-3 px-4 fw-medium">
                        Apply date
                    </button>
                </div>
            </div>
        </div>

        <!-- Apply & Reset Actions -->
        <button type="submit" class="btn btn-sm btn-dark rounded-3 px-3 fw-medium text-white border-dark">
            Apply
        </button>

        <?php if ($hasAny): ?>
            <a href="/debtors" class="btn btn-sm rounded-3 px-3">
                Reset
            </a>
        <?php endif; ?>
    </form>

    <!-- Active Filter Chips -->
    <?php if ($hasAny): ?>
        <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
            <span class="small text-muted">Active filters:</span>
            <?php if ($hasStatus): ?>
                <span class="badge filter-chip rounded-pill fw-medium">
                    Status: <?php echo htmlspecialchars($statusText, ENT_QUOTES, 'UTF-8'); ?>
                </span>
            <?php endif; ?>
            <?php if ($hasDate): ?>
                <span class="badge filter-chip rounded-pill fw-medium">
                    Date: <?php echo htmlspecialchars($dateText, ENT_QUOTES, 'UTF-8'); ?>
                </span>
            <?php endif; ?>
            <?php if ($hasSearch): ?>
                <span class="badge filter-chip rounded-pill fw-medium">
                    Search: "<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                </span>
            <?php endif; ?>
            <a href="/debtors" class="small text-decoration-none fw-medium text-danger ms-1">
                Clear all
            </a>
        </div>
    <?php endif; ?>
</div>


