<?php
// Normalize incoming filter values and detect active filter states.
$search        = (string) ($search ?? '');
$paymentFilter = strtolower((string) ($paymentFilter ?? 'all'));
$statusFilter  = strtolower((string) ($statusFilter ?? 'all'));
$rangeDays     = (int) ($rangeDays ?? 30);

$hasPayment = ($paymentFilter !== '' && $paymentFilter !== 'all');
$hasStatus  = ($statusFilter !== '' && $statusFilter !== 'all');
$hasRange   = ($rangeDays !== 30);
$hasSearch  = ($search !== '');
$hasAny     = ($hasPayment || $hasStatus || $hasRange || $hasSearch);

// Display labels for filter dropdown triggers, options, and active chips.
$paymentLabels = [
    'cash'   => 'Cash',
    'credit' => 'Credit',
];
$statusLabels = [
    'completed' => 'Completed',
    'voided'    => 'Voided',
    'refunded'  => 'Refunded',
];
$rangeLabels = [
    7  => 'Last 7 days',
    15 => 'Last 15 days',
    30 => 'Last 30 days',
    90 => 'Last 90 days',
    0  => 'All time',
];

$paymentText = $hasPayment ? ($paymentLabels[$paymentFilter] ?? ucfirst($paymentFilter)) : 'Channel';
$statusText  = $hasStatus ? ($statusLabels[$statusFilter] ?? ucfirst($statusFilter)) : 'Status';
$rangeText   = $rangeLabels[$rangeDays] ?? 'Last 30 days';
?>

<div class="filter-bar mb-4">
    <!-- Filter Form: Syncs dropdown selections into hidden inputs and submits GET /sales -->
    <form method="GET" action="/sales" id="salesFilterForm" class="d-flex flex-wrap align-items-center gap-2">
        <input type="hidden" name="payment" id="salesPaymentInput" value="<?php echo htmlspecialchars($hasPayment ? $paymentFilter : 'all', ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="status" id="salesStatusInput" value="<?php echo htmlspecialchars($hasStatus ? $statusFilter : 'all', ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="range" id="salesRangeInput" value="<?php echo $rangeDays; ?>">

        <!-- Channel Dropdown -->
        <div class="dropdown">
            <button
                type="button"
                class="btn filter-trigger rounded-3 d-inline-flex align-items-center gap-2 position-relative <?php echo $hasPayment ? 'is-active' : ''; ?>"
                data-bs-toggle="dropdown"
                data-bs-auto-close="outside"
                aria-expanded="false"
            >
                <i class="bi bi-funnel-fill"></i>
                <span><?php echo htmlspecialchars($paymentText, ENT_QUOTES, 'UTF-8'); ?></span>
                <i class="bi bi-chevron-down filter-chevron"></i>
                <?php if ($hasPayment): ?>
                    <span class="filter-dot" aria-hidden="true"></span>
                <?php endif; ?>
            </button>

            <div class="dropdown-menu filter-menu rounded-3 p-2">
                <div class="d-flex align-items-center justify-content-between px-2 py-2 border-bottom mb-1">
                    <span class="filter-menu-label text-uppercase fw-semibold text-muted">Channel</span>
                    <?php if ($hasPayment): ?>
                        <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none" data-sales-filter="payment" data-value="all">
                            Reset
                        </button>
                    <?php endif; ?>
                </div>

                <div class="filter-menu-list d-flex flex-column gap-1">
                    <button
                        type="button"
                        class="dropdown-item filter-option rounded-3 d-flex align-items-center justify-content-between <?php echo !$hasPayment ? 'is-selected' : ''; ?>"
                        data-sales-filter="payment"
                        data-value="all"
                    >
                        <span>All Channels</span>
                        <?php if (!$hasPayment): ?><i class="bi bi-check2"></i><?php endif; ?>
                    </button>

                    <?php foreach ($paymentLabels as $key => $label): ?>
                        <?php $isSelected = ($paymentFilter === $key); ?>
                        <button
                            type="button"
                            class="dropdown-item filter-option rounded-3 d-flex align-items-center justify-content-between <?php echo $isSelected ? 'is-selected' : ''; ?>"
                            data-sales-filter="payment"
                            data-value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>"
                        >
                            <span><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php if ($isSelected): ?><i class="bi bi-check2"></i><?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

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
                        <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none" data-sales-filter="status" data-value="all">
                            Reset
                        </button>
                    <?php endif; ?>
                </div>

                <div class="filter-menu-list d-flex flex-column gap-1">
                    <button
                        type="button"
                        class="dropdown-item filter-option rounded-3 d-flex align-items-center justify-content-between <?php echo !$hasStatus ? 'is-selected' : ''; ?>"
                        data-sales-filter="status"
                        data-value="all"
                    >
                        <span>Active Sales</span>
                        <?php if (!$hasStatus): ?><i class="bi bi-check2"></i><?php endif; ?>
                    </button>

                    <?php foreach ($statusLabels as $key => $label): ?>
                        <?php $isSelected = ($statusFilter === $key); ?>
                        <button
                            type="button"
                            class="dropdown-item filter-option rounded-3 d-flex align-items-center justify-content-between <?php echo $isSelected ? 'is-selected' : ''; ?>"
                            data-sales-filter="status"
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
                    placeholder="Receipt #, SKU, product, customer..."
                    value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                    autocomplete="off"
                >
            </div>
        </div>

        <!-- Date Range Dropdown -->
        <div class="dropdown">
            <button
                type="button"
                class="btn filter-trigger rounded-3 d-inline-flex align-items-center gap-2 position-relative <?php echo $hasRange ? 'is-active' : ''; ?>"
                data-bs-toggle="dropdown"
                data-bs-auto-close="outside"
                aria-expanded="false"
            >
                <i class="bi bi-calendar-fill"></i>
                <span><?php echo htmlspecialchars($rangeText, ENT_QUOTES, 'UTF-8'); ?></span>
                <i class="bi bi-chevron-down filter-chevron"></i>
                <?php if ($hasRange): ?>
                    <span class="filter-dot" aria-hidden="true"></span>
                <?php endif; ?>
            </button>

            <div class="dropdown-menu dropdown-menu-end filter-menu rounded-3 p-2">
                <div class="d-flex align-items-center justify-content-between px-2 py-2 border-bottom mb-1">
                    <span class="filter-menu-label text-uppercase fw-semibold text-muted">Date Range</span>
                    <?php if ($hasRange): ?>
                        <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none" data-sales-filter="range" data-value="30">
                            Reset
                        </button>
                    <?php endif; ?>
                </div>

                <div class="filter-menu-list d-flex flex-column gap-1">
                    <?php foreach ($rangeLabels as $days => $label): ?>
                        <?php $isSelected = ($rangeDays === $days); ?>
                        <button
                            type="button"
                            class="dropdown-item filter-option rounded-3 d-flex align-items-center justify-content-between <?php echo $isSelected ? 'is-selected' : ''; ?>"
                            data-sales-filter="range"
                            data-value="<?php echo $days; ?>"
                        >
                            <span><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php if ($isSelected): ?><i class="bi bi-check2"></i><?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Apply & Reset Actions -->
        <button type="submit" class="btn btn-sm btn-dark rounded-3 px-3 fw-medium text-white border-dark">
            Apply
        </button>

        <?php if ($hasAny): ?>
            <a href="/sales" class="btn btn-sm rounded-3 px-3">
                Reset
            </a>
        <?php endif; ?>
    </form>

    <!-- Active Filter Chips -->
    <?php if ($hasAny): ?>
        <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
            <span class="small text-muted">Active filters:</span>
            <?php if ($hasPayment): ?>
                <span class="badge filter-chip rounded-pill fw-medium">
                    Channel: <?php echo htmlspecialchars($paymentText, ENT_QUOTES, 'UTF-8'); ?>
                </span>
            <?php endif; ?>
            <?php if ($hasStatus): ?>
                <span class="badge filter-chip rounded-pill fw-medium">
                    Status: <?php echo htmlspecialchars($statusText, ENT_QUOTES, 'UTF-8'); ?>
                </span>
            <?php endif; ?>
            <?php if ($hasRange): ?>
                <span class="badge filter-chip rounded-pill fw-medium">
                    Range: <?php echo htmlspecialchars($rangeText, ENT_QUOTES, 'UTF-8'); ?>
                </span>
            <?php endif; ?>
            <?php if ($hasSearch): ?>
                <span class="badge filter-chip rounded-pill fw-medium">
                    Search: "<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                </span>
            <?php endif; ?>
            <a href="/sales" class="small text-decoration-none fw-medium text-danger ms-1">
                Clear all
            </a>
        </div>
    <?php endif; ?>
</div>

<script>
// Update hidden filter inputs and submit the form immediately when a dropdown option or reset is clicked.
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('salesFilterForm');
    if (!form) return;

    const map = {
        payment: document.getElementById('salesPaymentInput'),
        status:  document.getElementById('salesStatusInput'),
        range:   document.getElementById('salesRangeInput'),
    };

    form.querySelectorAll('[data-sales-filter]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const key = btn.getAttribute('data-sales-filter');
            const val = btn.getAttribute('data-value');
            if (key && map[key] && val !== null) {
                map[key].value = val;
                form.submit();
            }
        });
    });
});
</script>
