<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Store Portal'; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/../../../public/style/admin/layout.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/../../../public/style/admin/custom.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/../../../public/style/admin/dashboard/sales-card.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/../../../public/style/admin/dashboard/kpi-cards.css?v=<?php echo time(); ?>">
</head>
<body>

    <div class="app-layout">
        <?php include_once __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="app-content">
            <?php include_once __DIR__ . '/../partials/navbar.php'; ?>

            <main class="app-view">
                <?php 
                    if (isset($contentView) && file_exists($contentView)) {
                        require_once $contentView;
                    } else {
                        echo '
                        <div class="card border-0 shadow-sm rounded-3">
                            <div class="card-body p-4 text-center">
                                <h5 class="fw-semibold text-danger">Page content not found.</h5>
                                <p class="text-muted small mb-0">The view template requested could not be loaded.</p>
                            </div>
                        </div>';
                    }
                ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/main.js"></script>
    <script src="/scripts/kpi-filter.js" defer></script>
</body>
</html>