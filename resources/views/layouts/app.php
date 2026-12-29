<?php
$safeTitle = htmlspecialchars((string) ($pageTitle ?? 'Store Portal'), ENT_QUOTES, 'UTF-8');
$cacheBust = time();
$styleBase = (isset($_SERVER['DOCUMENT_ROOT']) && is_dir(rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/\\') . '/public/style'))
    ? '/public/style'
    : '/style';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $safeTitle; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $styleBase; ?>/admin/layout.css?v=<?php echo $cacheBust; ?>">
    <link rel="stylesheet" href="<?php echo $styleBase; ?>/admin/custom.css?v=<?php echo $cacheBust; ?>">
    <link rel="stylesheet" href="<?php echo $styleBase; ?>/admin/dashboard/sales-card.css?v=<?php echo $cacheBust; ?>">
    <link rel="stylesheet" href="<?php echo $styleBase; ?>/admin/dashboard/kpi-cards.css?v=<?php echo $cacheBust; ?>">
    <link rel="stylesheet" href="<?php echo $styleBase; ?>/admin/dashboard/recent-table.css?v=<?php echo $cacheBust; ?>">
    <link rel="stylesheet" href="<?php echo $styleBase; ?>/admin/dashboard/calendar.css?v=<?php echo $cacheBust; ?>">
    <link rel="stylesheet" href="<?php echo $styleBase; ?>/admin/inventory/page.css?v=<?php echo $cacheBust; ?>">
    <link rel="stylesheet" href="<?php echo $styleBase; ?>/admin/inventory/create.css?v=<?php echo $cacheBust; ?>">
    <link rel="stylesheet" href="<?php echo $styleBase; ?>/admin/inventory/category.css?v=<?php echo $cacheBust; ?>">
    <link rel="stylesheet" href="<?php echo $styleBase; ?>/admin/sales/index.css?v=<?php echo $cacheBust; ?>">
    <link rel="stylesheet" href="<?php echo $styleBase; ?>/admin/settings/index.css?v=<?php echo $cacheBust; ?>">
</head>
<body>

    <div class="app-layout">
        <?php include_once __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="app-content">
            <?php include_once __DIR__ . '/../partials/navbar.php'; ?>

            <main class="app-view">
                <?php
                if (isset($contentView) && is_file($contentView)) {
                    require_once $contentView;
                } else {
                    ?>
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body p-4 text-center">
                            <h5 class="fw-semibold text-danger">Page content not found.</h5>
                            <p class="text-muted small mb-0">The view template requested could not be loaded.</p>
                        </div>
                    </div>
                    <?php
                }
                ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    if (typeof window.Chart === 'undefined') {
        document.write('<script src="/scripts/vendor/chart.umd.min.js"><\/script>');
    }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="/scripts/kpi-filter.js" defer></script>
    <script src="/scripts/inventory-filter.js" defer></script>
    <script src="/scripts/product-create.js" defer></script>
    <script src="/scripts/stock-replenishment.js" defer></script>
    <script src="/scripts/inventory-index.js" defer></script>
    <script src="/scripts/category-index.js" defer></script>
    <script src="/scripts/debtors.js" defer></script>
    <script src="/scripts/debtors-filters.js" defer></script>
    <script src="/scripts/settings.js" defer></script>
</body>
</html>
