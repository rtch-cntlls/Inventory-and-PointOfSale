<?php
$includesDir = __DIR__ . '/includes';
?>

<?php if (!empty($dbError)): ?>
    <div class="alert alert-warning alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
        Some dashboard figures could not be loaded from the database. Showing fallback values.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h5 class="fw-semibold text-dark mb-0">Store Overview</h5>
        <p class="text-muted small mb-0" data-kpi-summary>
            Comparing the last 7 days against the previous 7-day window.
        </p>
    </div>
    <div class="kpi-range-group" role="group" aria-label="Dashboard growth window" data-global-kpi-filter>
        <?php foreach ([7, 15, 30] as $days): ?>
            <button
                type="button"
                class="kpi-range-btn <?php echo $days === 7 ? 'is-active' : ''; ?>"
                data-range="<?php echo $days; ?>"
            >
                <?php echo $days; ?>d
            </button>
        <?php endforeach; ?>
    </div>
</div>

<?php require $includesDir . '/kpi_cards.php'; ?>


<div class="row g-3 mb-3 align-items-stretch">
    <div class="col-xl-4">
        <?php require $includesDir . '/calendar_widget.php'; ?>
    </div>
    <div class="col-xl-8">
        <div class="h-100">
            <?php require $includesDir . '/recent_sales.php'; ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-3 align-items-stretch dashboard-chart-row">
    <div class="col-xl-8">
        <div class="h-100">
            <?php require $includesDir . '/sales_products_chart.php'; ?>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="h-100">
            <?php require $includesDir . '/value_vs_sales_pie.php'; ?>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <?php require $includesDir . '/recent_products.php'; ?>
    </div>
    <div class="col-md-6">
        <?php require $includesDir . '/recent_debtors.php'; ?>
    </div>
</div>
