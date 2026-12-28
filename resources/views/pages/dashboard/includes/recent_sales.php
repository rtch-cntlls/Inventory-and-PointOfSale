<?php
$recentSalesList = is_array($recentSales ?? null) ? $recentSales : [];
$recentSalesRevenue = 0.0;
$recentSalesProfit  = 0.0;
foreach ($recentSalesList as $saleItem) {
    $recentSalesRevenue += (float) ($saleItem['line_total'] ?? $saleItem['Total_Amount'] ?? 0);
    $recentSalesProfit  += (float) ($saleItem['line_profit'] ?? $saleItem['Profit'] ?? 0);
}

$paymentLabels = [
    'cash'     => 'Cash',
    'gcash'    => 'GCash',
    'card'     => 'Card',
    'transfer' => 'Transfer',
    'mixed'    => 'Split',
];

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
<div class="card sales-card border rounded-3 h-100 d-flex flex-column bg-white overflow-hidden">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h5 class="sales-title fw-semibold text-dark mb-0">
                        Recent Sales
                    </h5>
                    <span class="badge sales-count rounded-pill fw-medium tabular-nums">
                        <?php echo count($recentSalesList); ?> latest
                    </span>
                    <?php if (!empty($recentSalesList)): ?>
                        <span class="text-muted small tabular-nums">
                            ₱<?php echo number_format($recentSalesRevenue, 2); ?> rev &middot;
                            <span class="<?php echo $recentSalesProfit >= 0 ? 'text-success' : 'text-danger'; ?>">
                                <?php echo ($recentSalesProfit >= 0 ? '+' : '') . '₱' . number_format($recentSalesProfit, 2); ?> GP
                            </span>
                        </span>
                    <?php endif; ?>
                </div>
                <p class="sales-subtitle text-muted mb-0">
                    Latest fulfilled line items, payment channels, and realized margin
                </p>
            </div>
        </div>

        <a href="/sales" class="btn btn-sm sales-link rounded-3 px-3 py-2 fw-medium d-inline-flex align-items-center gap-1">
            View all
            <i class="bi bi-arrow-up-right sales-link-icon"></i>
        </a>
    </div>

    <div class="card-body p-0 flex-grow-1">
        <div class="table-responsive">
            <table class="table sales-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Product &amp; Receipt</th>
                        <th>Channel</th>
                        <th class="text-end">Qty</th>
                        <th class="pe-4 text-end">Total &amp; GP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentSalesList)): ?>
                        <?php foreach ($recentSalesList as $row): ?>
                            <?php
                            $productName  = ucwords(strtolower((string) ($row['product_name'] ?? $row['Product_Sold'] ?? 'Unnamed Product')));
                            $initial      = strtoupper(mb_substr(trim($productName), 0, 1)) ?: 'P';
                            $imageSrc     = $resolveProductImage($row);
                            $sku          = trim((string) ($row['sku'] ?? ''));
                            $unit         = trim((string) ($row['unit'] ?? 'pc')) ?: 'pc';
                            $saleNumber   = trim((string) ($row['sale_number'] ?? $row['receipt_no'] ?? ''));
                            $cashier      = trim((string) ($row['cashier_name'] ?? ''));
                            $paymentKey   = strtolower((string) ($row['payment_method'] ?? ''));
                            $paymentLabel = $paymentLabels[$paymentKey] ?? ($paymentKey !== '' ? ucfirst($paymentKey) : 'POS');
                            $soldAtRaw    = (string) ($row['sold_at'] ?? $row['Date'] ?? $row['created_at'] ?? '');
                            $soldAtTs     = $soldAtRaw !== '' ? strtotime($soldAtRaw) : false;

                            $price      = (float) ($row['unit_price'] ?? $row['Selling_Price'] ?? 0);
                            $qty        = (int) ($row['qty_sold'] ?? $row['Quantity_Sold'] ?? 0);
                            $total      = (float) ($row['line_total'] ?? $row['Total_Amount'] ?? ($price * $qty));
                            $lineProfit = (float) ($row['line_profit'] ?? 0);
                            $hasProfit  = array_key_exists('line_profit', $row);

                            $metaParts = array_filter([
                                $saleNumber !== '' ? '#' . $saleNumber : null,
                                $soldAtTs !== false ? date('M j, g:i A', $soldAtTs) : null,
                                $sku !== '' ? $sku : null,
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
                                        <div class="product-initial rounded-2 d-flex align-items-center justify-content-center fw-semibold flex-shrink-0 d-none" style="width: 38px; height: 38px;">
                                            <?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="product-name fw-medium text-dark text-truncate">
                                                <?php echo htmlspecialchars($productName, ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                            <div class="small text-muted tabular-nums text-truncate">
                                                <?php if (!empty($metaParts)): ?>
                                                    <?php echo htmlspecialchars(implode(' · ', $metaParts), ENT_QUOTES, 'UTF-8'); ?>
                                                <?php else: ?>
                                                    ₱<?php echo number_format($price, 2); ?> / <?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge qty-pill rounded-pill fw-medium">
                                        <?php echo htmlspecialchars($paymentLabel, ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                    <?php if ($cashier !== ''): ?>
                                        <div class="small text-muted text-truncate mt-1">
                                            <?php echo htmlspecialchars($cashier, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap tabular-nums">
                                    <div class="fw-medium text-dark">
                                        &times;<?php echo number_format($qty); ?> <span class="text-muted small"><?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                    <div class="small text-muted">
                                        @ ₱<?php echo number_format($price, 2); ?>
                                    </div>
                                </td>
                                <td class="pe-4 text-end text-nowrap tabular-nums">
                                    <div class="sale-total fw-semibold text-dark">
                                        ₱<?php echo number_format($total, 2); ?>
                                    </div>
                                    <?php if ($hasProfit): ?>
                                        <div class="small <?php echo $lineProfit >= 0 ? 'text-success' : 'text-danger'; ?>">
                                            <?php echo ($lineProfit >= 0 ? '+' : '') . '₱' . number_format($lineProfit, 2); ?> GP
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center py-5 px-4">
                                <div class="empty-sales-icon rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                                    <i class="bi bi-bag-x text-secondary"></i>
                                </div>
                                <div class="empty-sales-title fw-medium text-dark mb-1">
                                    No sales recorded yet
                                </div>
                                <p class="empty-sales-text text-muted mb-0">
                                    Transactions will appear here as soon as orders are completed.
                                </p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
