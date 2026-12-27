<?php
$productId    = (int) ($product['Product_ID'] ?? 0);
$rawName      = (string) ($product['Product_Name'] ?? $product['Name'] ?? 'Unnamed Product');
$productName  = ucwords(strtolower($rawName));
$category     = (string) ($product['Category'] ?? 'Uncategorized');
$description  = trim((string) ($product['Description'] ?? ''));
$unitPrice    = (float) ($product['Product_Price'] ?? $product['Price'] ?? 0);
$costPrice    = (float) ($product['Cost_Price'] ?? 0);
$stockQty     = (int) ($product['Stock'] ?? $product['Product_Stock'] ?? 0);
$soldQty      = (int) ($product['Total_Quantity_Sold'] ?? 0);
$debtCount    = (int) ($product['Total_Debt_Count'] ?? 0);

$unitProfit   = $unitPrice - $costPrice;
$marginPct    = $unitPrice > 0 ? (($unitProfit / $unitPrice) * 100) : 0.0;
$markupPct    = $costPrice > 0 ? (($unitProfit / $costPrice) * 100) : 0.0;
$stockCostVal = $costPrice * max(0, $stockQty);
$stockSellVal = $unitPrice * max(0, $stockQty);
$projectedGp  = $stockSellVal - $stockCostVal;
$estSalesRev  = $unitPrice * max(0, $soldQty);

$isOut        = ($stockQty <= 0);
$isLow        = (!$isOut && $stockQty <= 10);
$statusClass  = $isOut ? 'is-out' : ($isLow ? 'is-low' : 'is-active');
$statusLabel  = $isOut ? 'Out of Stock' : ($isLow ? 'Low Stock' : 'In Stock');
$statusIcon   = $isOut
    ? 'bi-exclamation-circle-fill'
    : ($isLow ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill');

$projectRoot  = realpath(__DIR__ . '/../../../../');
$docRoot      = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/\\') : '';
$hasPublicDir = ($docRoot !== '' && is_dir($docRoot . '/public/img'));

$placeholderRel = 'img/product-placeholder';
if ($projectRoot !== false) {
    $basePlaceholder = $projectRoot . '/public/img/product-placeholder';
    if (!is_file($basePlaceholder)) {
        foreach (['.png', '.jpg', '.jpeg', '.webp', '.svg'] as $ext) {
            if (is_file($basePlaceholder . $ext)) {
                $placeholderRel = 'img/product-placeholder' . $ext;
                break;
            }
        }
    }
}
$placeholderSrc = ($hasPublicDir ? '/public/' : '/') . $placeholderRel;

$rawImg       = trim((string) ($product['Product_Img'] ?? ''));
$cleanImg     = ltrim((string) preg_replace('#^(public/)?images/products/uploads/#i', '', $rawImg), '/');
$uploadDisk   = realpath(__DIR__ . '/../../../../public/images/products/uploads');
$targetDisk   = ($uploadDisk && $cleanImg !== '') ? realpath($uploadDisk . DIRECTORY_SEPARATOR . $cleanImg) : false;

$hasImage = (
    $targetDisk !== false
    && strpos($targetDisk, $uploadDisk . DIRECTORY_SEPARATOR) === 0
    && is_file($targetDisk)
);

$uploadsBase = ($docRoot !== '' && is_dir($docRoot . '/public/images/products/uploads'))
    ? '/public/images/products/uploads/'
    : '/images/products/uploads/';
$encodedPath = implode('/', array_map('rawurlencode', explode('/', $cleanImg)));
$imageSrc    = $hasImage ? $uploadsBase . $encodedPath : $placeholderSrc;

$skuCode      = 'PD-' . str_pad((string) $productId, 4, '0', STR_PAD_LEFT);
?>

<div class="product-detail-page">
    <!-- Top Bar -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-2">
        <div class="d-flex align-items-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h4 class="fw-bold text-dark mb-0 product-title"><?php echo htmlspecialchars($productName, ENT_QUOTES, 'UTF-8'); ?></h4>
                    <span class="badge rounded-pill fw-semibold d-inline-flex align-items-center gap-1 px-2 py-1 inventory-status <?php echo $statusClass; ?>">
                        <i class="bi <?php echo $statusIcon; ?>"></i>
                        <?php echo $statusLabel; ?>
                    </span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 text-muted small mt-1">
                    <span class="tabular-nums">SKU: <?php echo htmlspecialchars($skuCode, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span>&middot;</span>
                    <span><?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>
        </div>
        <a href="/inventory" class="btn filter-trigger border-0 rounded-3 d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i>
            <span>Inventory</span>
        </a>
    </div>

    <!-- KPI Strip -->
    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-4">
        <div class="col">
            <div class="card widget-card border-0 rounded-4 bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <span class="text-uppercase text-secondary fw-medium detail-kicker">Selling Price</span>
                        <div class="widget-icon widget-icon-indigo rounded-3 d-flex align-items-center justify-content-center">
                            <i class="bi bi-tag-fill"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold text-dark mb-1 tabular-nums">₱<?php echo number_format($unitPrice, 2); ?></h4>
                    <span class="text-muted small tabular-nums">
                        Cost: ₱<?php echo number_format($costPrice, 2); ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card widget-card border-0 rounded-4 bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <span class="text-uppercase text-secondary fw-medium detail-kicker">Unit Margin</span>
                        <div class="widget-icon widget-icon-emerald rounded-3 d-flex align-items-center justify-content-center">
                            <i class="bi bi-pie-chart-fill"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-1 tabular-nums <?php echo $unitProfit >= 0 ? 'text-success' : 'text-danger'; ?>">
                        <?php echo ($unitProfit >= 0 ? '+' : '') . '₱' . number_format($unitProfit, 2); ?>
                    </h4>
                    <span class="text-muted small tabular-nums">
                        <?php echo number_format($marginPct, 1); ?>% margin &middot; <?php echo number_format($markupPct, 1); ?>% markup
                    </span>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card widget-card border-0 rounded-4 bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <span class="text-uppercase text-secondary fw-medium detail-kicker">On-Hand Stock</span>
                        <div class="widget-icon widget-icon-amber rounded-3 d-flex align-items-center justify-content-center">
                            <i class="bi bi-box-seam-fill"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold text-dark mb-1 tabular-nums"><?php echo number_format($stockQty); ?></h4>
                    <span class="text-muted small tabular-nums">
                        Retail value: ₱<?php echo number_format($stockSellVal, 2); ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card widget-card border-0 rounded-4 bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <span class="text-uppercase text-secondary fw-medium detail-kicker">Units Sold</span>
                        <div class="widget-icon widget-icon-sky rounded-3 d-flex align-items-center justify-content-center">
                            <i class="bi bi-bag-check-fill"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold text-dark mb-1 tabular-nums"><?php echo number_format($soldQty); ?></h4>
                    <span class="text-muted small tabular-nums">
                        Est. revenue: ₱<?php echo number_format($estSalesRev, 2); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Workspace -->
    <div class="row g-4 align-items-start">
        <!-- Left Column: Media & Metadata -->
        <div class="col-lg-4">
            <div class="card widget-card border-0 rounded-4 bg-white overflow-hidden mb-4">
                <div class="detail-media-frame d-flex align-items-center justify-content-center p-4 border-bottom">
                    <img
                        src="<?php echo htmlspecialchars($imageSrc, ENT_QUOTES, 'UTF-8'); ?>"
                        alt="<?php echo htmlspecialchars($productName, ENT_QUOTES, 'UTF-8'); ?>"
                        class="detail-media-img rounded-3"
                    >
                </div>
                <div class="card-body p-4">
                    <h6 class="fw-semibold text-dark mb-2">Description</h6>
                    <p class="text-muted small mb-0 detail-description">
                        <?php echo $description !== ''
                            ? nl2br(htmlspecialchars($description, ENT_QUOTES, 'UTF-8'))
                            : 'No description has been added for this product yet.'; ?>
                    </p>
                </div>
            </div>

            <div class="card widget-card border-0 rounded-4 bg-white overflow-hidden">
                <div class="card-header widget-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-semibold text-dark mb-0">Catalog Metadata</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table widget-table align-middle mb-0">
                        <tbody>
                            <tr>
                                <td class="ps-4 text-muted">SKU Code</td>
                                <td class="pe-4 text-end fw-medium text-dark tabular-nums"><?php echo htmlspecialchars($skuCode, ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Category</td>
                                <td class="pe-4 text-end">
                                    <span class="badge widget-pill rounded-pill fw-medium">
                                        <?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Reorder Threshold</td>
                                <td class="pe-4 text-end fw-medium text-dark tabular-nums">10 units</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Column: Financial Breakdown & Activity -->
        <div class="col-lg-8">
            <div class="card widget-card border-0 rounded-4 bg-white overflow-hidden mb-4">
                <div class="card-header widget-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="fw-semibold text-dark mb-0">Financial & Valuation Breakdown</h6>
                        <p class="widget-subtitle text-muted mb-0">Current inventory valuation based on cost and selling price</p>
                    </div>
                </div>
                <div class="card-body p-0">
                    <table class="table widget-table align-middle mb-0">
                        <tbody>
                            <tr>
                                <td class="ps-4 text-muted">Unit Cost Basis</td>
                                <td class="pe-4 text-end fw-semibold text-dark tabular-nums">₱<?php echo number_format($costPrice, 2); ?></td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Unit Selling Price</td>
                                <td class="pe-4 text-end fw-semibold text-dark tabular-nums">₱<?php echo number_format($unitPrice, 2); ?></td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Inventory Cost Value (Stock &times; Cost)</td>
                                <td class="pe-4 text-end fw-semibold text-dark tabular-nums">₱<?php echo number_format($stockCostVal, 2); ?></td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Inventory Retail Value (Stock &times; Price)</td>
                                <td class="pe-4 text-end fw-semibold text-dark tabular-nums">₱<?php echo number_format($stockSellVal, 2); ?></td>
                            </tr>
                            <tr>
                                <td class="ps-4 fw-medium text-dark">Projected Gross Profit on Hand</td>
                                <td class="pe-4 text-end fw-bold tabular-nums <?php echo $projectedGp >= 0 ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo ($projectedGp >= 0 ? '+' : '') . '₱' . number_format($projectedGp, 2); ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card widget-card border-0 rounded-4 bg-white overflow-hidden">
                <div class="card-header widget-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="fw-semibold text-dark mb-0">Activity & Credit Exposure</h6>
                        <p class="widget-subtitle text-muted mb-0">Sales throughput and credit records tied to this item</p>
                    </div>
                </div>
                <div class="card-body p-0">
                    <table class="table widget-table align-middle mb-0">
                        <tbody>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-medium text-dark">Total Quantity Sold</div>
                                    <div class="small text-muted">Cumulative units fulfilled from orders</div>
                                </td>
                                <td class="pe-4 text-end fw-semibold text-dark tabular-nums">
                                    <?php echo number_format($soldQty); ?> units
                                </td>
                            </tr>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-medium text-dark">Estimated Sales Revenue</div>
                                    <div class="small text-muted">Calculated at current selling price</div>
                                </td>
                                <td class="pe-4 text-end fw-semibold text-dark tabular-nums">
                                    ₱<?php echo number_format($estSalesRev, 2); ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-medium text-dark">Active Debt / Credit Records</div>
                                    <div class="small text-muted">Customer ledger entries referencing this product</div>
                                </td>
                                <td class="pe-4 text-end">
                                    <span class="badge widget-pill rounded-pill fw-semibold tabular-nums <?php echo $debtCount > 0 ? 'text-warning-emphasis' : ''; ?>">
                                        <?php echo number_format($debtCount); ?> records
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
