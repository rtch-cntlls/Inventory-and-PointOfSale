<?php
$recentProductsList = is_array($recentProducts ?? null) ? $recentProducts : [];
$lowOrOutCount = 0;
foreach ($recentProductsList as $prodItem) {
    $qty = (int) ($prodItem['stock_qty'] ?? $prodItem['Product_Stock'] ?? 0);
    $lvl = (int) ($prodItem['reorder_level'] ?? 10);
    $act = (int) ($prodItem['is_active'] ?? 1) === 1;
    if (!$act || $qty <= $lvl) {
        $lowOrOutCount++;
    }
}

$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/\\') : '';
$projectRoot = realpath(__DIR__ . '/../../../../..');
if ($projectRoot === false) {
    $projectRoot = realpath(__DIR__ . '/../../../..');
}

$publicPrefix = '/public/';
if ($docRoot !== '' && is_dir($docRoot . '/images/products/uploads')) {
    $publicPrefix = '/';
} elseif ($docRoot !== '' && is_dir($docRoot . '/public/images/products/uploads')) {
    $publicPrefix = '/public/';
} elseif ($projectRoot !== false && is_dir($projectRoot . '/public/images/products/uploads')) {
    $publicPrefix = '/public/';
}

$uploadsBase = $publicPrefix . 'images/products/uploads/';

$placeholderSrc = '';
if ($projectRoot !== false) {
    foreach (['logo.png', 'logo.jpg', 'logo.jpeg', 'logo.webp', 'logo.svg', 'logo'] as $file) {
        if (is_file($projectRoot . '/public/img/' . $file)) {
            $placeholderSrc = $publicPrefix . 'img/' . $file;
            break;
        }
    }
}
if ($placeholderSrc === '') {
    $placeholderSrc = $publicPrefix . 'img/logo.png';
}

$resolveProductImage = static function (array $row) use ($uploadsBase, $placeholderSrc, $projectRoot): string {
    $rawImg = trim((string) (
        $row['product_img']
        ?? $row['product_image']
        ?? $row['image_url']
        ?? $row['image']
        ?? ''
    ));
    if ($rawImg === '') {
        return $placeholderSrc;
    }
    if (preg_match('#^https?://#i', $rawImg)) {
        return $rawImg;
    }

    $cleanImg = ltrim((string) preg_replace('#^(public/)?images/products/uploads/#i', '', $rawImg), '/');
    if ($cleanImg === '') {
        return $placeholderSrc;
    }

    if ($projectRoot !== false) {
        $diskPath = $projectRoot . '/public/images/products/uploads/' . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $cleanImg);
        if (!is_file($diskPath)) {
            return $placeholderSrc;
        }
    }

    return $uploadsBase . implode('/', array_map('rawurlencode', explode('/', $cleanImg)));
};
?>
<div class="card widget-card border rounded-3 h-100 bg-white overflow-hidden">
    <div class="card-header widget-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h6 class="widget-title fw-semibold text-dark mb-0">
                        Recent Products
                    </h6>
                    <span class="badge widget-count rounded-pill fw-medium tabular-nums">
                        <?php echo count($recentProductsList); ?> latest
                    </span>
                    <?php if ($lowOrOutCount > 0): ?>
                        <span class="badge widget-pill rounded-pill fw-medium text-warning-emphasis tabular-nums">
                            <?php echo $lowOrOutCount; ?> need attention
                        </span>
                    <?php endif; ?>
                </div>
                <p class="widget-subtitle text-muted mb-0">
                    Newly added catalog items, stock health, and pricing
                </p>
            </div>
        </div>

        <a href="/inventory" class="btn btn-sm widget-action rounded-3 px-3 py-2 fw-medium d-inline-flex align-items-center gap-1">
            View all
            <i class="bi bi-arrow-up-right widget-action-icon"></i>
        </a>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table widget-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Product &amp; SKU</th>
                        <th>Stock</th>
                        <th class="pe-4 text-end">Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentProductsList)): ?>
                        <?php foreach ($recentProductsList as $row): ?>
                            <?php
                            $productId       = (int) ($row['id'] ?? $row['Product_ID'] ?? 0);
                            $productName     = ucwords(strtolower((string) ($row['name'] ?? $row['Product_Name'] ?? 'Unnamed Product')));
                            $productCategory = trim((string) ($row['category_name'] ?? $row['Product_Category'] ?? ''));
                            $imageSrc        = $resolveProductImage($row);
                            $initial         = strtoupper(mb_substr(trim($productName), 0, 1)) ?: 'P';
                            $sku             = trim((string) ($row['sku'] ?? ''));
                            $unit            = trim((string) ($row['unit'] ?? 'pc')) ?: 'pc';
                            $stockQty        = (int) ($row['stock_qty'] ?? $row['Product_Stock'] ?? 0);
                            $reorderLevel    = (int) ($row['reorder_level'] ?? 10);
                            $isActive        = (int) ($row['is_active'] ?? 1) === 1;
                            $productPrice    = (float) ($row['unit_price'] ?? $row['Product_Price'] ?? 0);
                            $costPrice       = (float) ($row['cost_price'] ?? 0);
                            $detailHref      = $productId > 0 ? '/inventory?action=show&id=' . $productId : '/inventory';

                            if (!$isActive) {
                                $stockBadge = 'Inactive';
                                $stockClass = 'text-secondary';
                            } elseif ($stockQty <= 0) {
                                $stockBadge = 'Out';
                                $stockClass = 'text-danger';
                            } elseif ($stockQty <= $reorderLevel) {
                                $stockBadge = 'Low';
                                $stockClass = 'text-warning-emphasis';
                            } else {
                                $stockBadge = 'OK';
                                $stockClass = 'text-success';
                            }

                            $subMeta = array_filter([
                                $sku !== '' ? $sku : null,
                                $productCategory !== '' ? $productCategory : null,
                            ]);
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <img
                                            src="<?php echo htmlspecialchars($imageSrc, ENT_QUOTES, 'UTF-8'); ?>"
                                            alt="<?php echo htmlspecialchars($productName, ENT_QUOTES, 'UTF-8'); ?>"
                                            class="rounded-2 border object-fit-cover flex-shrink-0"
                                            style="width: 38px; height: 38px;"
                                            loading="lazy"
                                            onerror="this.onerror=null; if (this.src !== '<?php echo htmlspecialchars($placeholderSrc, ENT_QUOTES, 'UTF-8'); ?>') { this.src = '<?php echo htmlspecialchars($placeholderSrc, ENT_QUOTES, 'UTF-8'); ?>'; } else { this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none'); }"
                                        >
                                        <div class="widget-avatar widget-avatar-indigo rounded-2 d-flex align-items-center justify-content-center fw-semibold flex-shrink-0 d-none" style="width: 38px; height: 38px;">
                                            <?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div class="min-w-0">
                                            <a href="<?php echo htmlspecialchars($detailHref, ENT_QUOTES, 'UTF-8'); ?>"
                                               class="widget-primary-text fw-medium text-dark text-decoration-none d-block text-truncate">
                                                <?php echo htmlspecialchars($productName, ENT_QUOTES, 'UTF-8'); ?>
                                            </a>
                                            <?php if (!empty($subMeta)): ?>
                                                <div class="small text-muted tabular-nums text-truncate">
                                                    <?php echo htmlspecialchars(implode(' · ', $subMeta), ENT_QUOTES, 'UTF-8'); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-nowrap tabular-nums">
                                    <div class="fw-medium text-dark">
                                        <?php echo number_format($stockQty); ?> <span class="text-muted small"><?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                    <div class="small fw-medium <?php echo $stockClass; ?>">
                                        <?php echo $stockBadge; ?>
                                    </div>
                                </td>
                                <td class="pe-4 text-end text-nowrap tabular-nums">
                                    <div class="widget-emphasis-text fw-semibold text-dark money-value">
                                        ₱<?php echo number_format($productPrice, 2); ?>
                                    </div>
                                    <?php if ($costPrice > 0): ?>
                                        <div class="small text-muted">
                                            Cost ₱<?php echo number_format($costPrice, 2); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center py-5 px-4">
                                <div class="widget-empty-icon rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                                    <i class="bi bi-box text-secondary"></i>
                                </div>
                                <div class="widget-primary-text fw-medium text-dark mb-1">
                                    No products found
                                </div>
                                <p class="widget-meta-text text-muted mb-0">
                                    Items added to inventory will appear here.
                                </p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
