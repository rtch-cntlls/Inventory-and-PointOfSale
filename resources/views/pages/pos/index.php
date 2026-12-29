<?php
// Ensure a CSRF token is available for the POS checkout form.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['csrf_token'];

$cacheBust = time();
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/\\') : '';
$styleBase = ($docRoot !== '' && is_dir($docRoot . '/public/style')) ? '/public/style' : '/style';
$hasPublicDir = ($docRoot !== '' && is_dir($docRoot . '/public/img'));

$projectRoot = realpath(__DIR__ . '/../../../../');
$placeholderRel = 'img/logo';
if ($projectRoot !== false) {
    $basePlaceholder = $projectRoot . '/public/img/logo';
    if (!is_file($basePlaceholder)) {
        foreach (['.png', '.jpg', '.jpeg', '.webp', '.svg'] as $ext) {
            if (is_file($basePlaceholder . $ext)) {
                $placeholderRel = 'img/logo' . $ext;
                break;
            }
        }
    }
}
$placeholderSrc = ($hasPublicDir ? '/public/' : '/') . $placeholderRel;
$uploadsBase = ($docRoot !== '' && is_dir($docRoot . '/public/images/products/uploads'))
    ? '/public/images/products/uploads/'
    : '/images/products/uploads/';

$adminName = (string) ($_SESSION['full_name'] ?? $_SESSION['fullname'] ?? 'Store User');
$adminRole = ucfirst((string) ($_SESSION['role'] ?? 'Administrator'));
$adminInitial = strtoupper(substr((string) ($_SESSION['username'] ?? $adminName), 0, 1));
$canRecordCredit = (bool) ($canRecordCredit ?? true);

// Pull store_settings policy passed by controller (with safe defaults for standalone rendering).
$storeConfigData = is_array($storeConfig ?? null) ? $storeConfig : [];
$storeName       = trim((string) ($storeConfigData['store_name'] ?? 'Store Portal'));
if ($storeName === '') {
    $storeName = 'Store Portal';
}
$storeTagline = trim((string) ($storeConfigData['store_tagline'] ?? 'Counter checkout & credit ledger'));
$receiptPrefix = strtoupper(trim((string) ($storeConfigData['receipt_prefix'] ?? 'RCP-')));
if ($receiptPrefix === '' || !preg_match('/^[A-Z0-9_-]{1,12}$/', $receiptPrefix)) {
    $receiptPrefix = 'RCP-';
}
$creditEnabled       = ((int) ($storeConfigData['credit_enabled'] ?? 1)) === 1;
$requireCustomerName = ((int) ($storeConfigData['require_customer_name'] ?? 1)) === 1;
$defaultCreditDays   = max(1, min(365, (int) ($storeConfigData['default_credit_days'] ?? 30)));
$maxCreditLimit      = max(0.0, (float) ($storeConfigData['max_credit_limit'] ?? 0.0));
$creditAllowed       = $canRecordCredit && $creditEnabled;

$safeTitle        = htmlspecialchars((string) ($pageTitle ?? ('POS Terminal - ' . $storeName)), ENT_QUOTES, 'UTF-8');
$categories       = is_array($categories ?? null) ? $categories : [];
$products         = is_array($products ?? null) ? $products : [];
$selectedCategory = (string) ($selectedCategory ?? '');
$search           = (string) ($search ?? '');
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
    <link rel="stylesheet" href="<?php echo htmlspecialchars($styleBase, ENT_QUOTES, 'UTF-8'); ?>/admin/pos/index.css?v=<?php echo $cacheBust; ?>">
</head>
<body class="pos-body">

<div class="pos-shell min-vh-100 d-flex flex-column">
    <!-- Standalone POS Header -->
    <a href="/dashboard"
       class="btn btn-sm border-0 px-3 py-2 text-dark d-inline-flex align-items-center gap-2">
        <i class="bi bi-arrow-left"></i>
        <span>Dashboard</span>
    </a>
    <header class="pos-header bg-white border-bottom px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="pos-brand-mark rounded-3 d-inline-flex align-items-center justify-content-center">
                    <img src="<?php echo htmlspecialchars($placeholderSrc, ENT_QUOTES, 'UTF-8'); ?>" alt="logo" width="25" class="rounded">
                </span>
                <div>
                    <div class="fw-bold text-dark lh-sm"><?php echo htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="small text-muted lh-sm tabular-nums">
                        <?php echo htmlspecialchars($storeTagline !== '' ? $storeTagline : 'Counter checkout', ENT_QUOTES, 'UTF-8'); ?>
                        &middot; <?php echo htmlspecialchars($receiptPrefix, ENT_QUOTES, 'UTF-8'); ?>000001
                    </div>
                </div>
            </div>
        </div>

        <form method="GET" action="/pos" class="pos-search-box flex-grow-1 flex-md-grow-0">
            <?php if ($selectedCategory !== ''): ?>
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($selectedCategory, ENT_QUOTES, 'UTF-8'); ?>">
            <?php endif; ?>
            <div class="input-group input-group-sm rounded-pill border bg-light overflow-hidden px-3">
                <span class="input-group-text bg-transparent border-0 p-2 pe-2 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="search"
                       name="search"
                       class="form-control border-0 bg-transparent shadow-none ps-0"
                       placeholder="Search products, SKU, barcode..."
                       value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </form>

        <div class="d-flex align-items-center gap-2">
            <div class="pos-admin-pill d-flex align-items-center gap-2 border rounded-pill py-1 ps-1 pe-3 bg-white">
                <span class="pos-admin-avatar rounded-circle d-inline-flex align-items-center justify-content-center fw-semibold">
                    <?php echo htmlspecialchars($adminInitial, ENT_QUOTES, 'UTF-8'); ?>
                </span>
                <div class="lh-sm">
                    <div class="small fw-semibold text-dark text-truncate pos-admin-name">
                        <?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <div class="pos-admin-role text-muted">
                        <?php echo htmlspecialchars($adminRole, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success border rounded-3 d-flex align-items-center justify-content-between gap-3 px-4 py-3 mx-4 mt-3 mb-3 pos-alert-success js-pos-alert" role="alert">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <i class="bi bi-check-circle-fill flex-shrink-0"></i>
                <span class="small fw-medium text-dark"><?php echo htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="alert" aria-label="Dismiss"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger border rounded-3 d-flex align-items-center justify-content-between gap-3 px-4 py-3 mx-4 mt-3 mb-3 js-pos-alert" role="alert">
            <span class="small fw-medium"><?php echo htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8'); ?></span>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="alert" aria-label="Dismiss"></button>
        </div>
    <?php endif; ?>

    <div class="pos-register bg-white flex-grow-1">
        <!-- Catalog Pane -->
        <section class="pos-catalog-pane d-flex flex-column border-end">
            <div class="px-4 py-3 border-bottom bg-white">
                <div class="d-flex flex-nowrap gap-2 overflow-auto pb-1 pos-cat-strip">
                    <a href="/pos<?php echo $search !== '' ? '?search=' . urlencode($search) : ''; ?>"
                       class="pos-cat-tab text-decoration-none <?php echo $selectedCategory === '' ? 'is-active' : ''; ?>">
                        All Products
                    </a>
                    <?php foreach ($categories as $cat): ?>
                        <?php
                        if (!is_array($cat)) {
                            continue;
                        }
                        $catName = (string) ($cat['name'] ?? '');
                        $isActive = strcasecmp($selectedCategory, $catName) === 0;
                        $query = http_build_query(array_filter([
                            'category' => $catName,
                            'search'   => $search !== '' ? $search : null,
                        ]));
                        ?>
                        <a href="/pos?<?php echo htmlspecialchars($query, ENT_QUOTES, 'UTF-8'); ?>"
                           class="pos-cat-tab text-decoration-none <?php echo $isActive ? 'is-active' : ''; ?>">
                            <?php echo htmlspecialchars(ucwords(strtolower($catName)), ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="p-4 pos-catalog-grid-wrap flex-grow-1">
                <?php if (!empty($products)): ?>
                    <div class="pos-grid">
                        <?php foreach ($products as $row): ?>
                            <?php
                            $pid = (int) ($row['id'] ?? 0);
                            $name = ucwords(strtolower((string) ($row['name'] ?? '')));
                            $desc = trim((string) ($row['description'] ?? ''));
                            if ($desc === '') {
                                $desc = 'No description has been added for this product yet.';
                            }
                            $price = (float) ($row['unit_price'] ?? 0);
                            $stock = (int) ($row['stock_qty'] ?? 0);
                            $reorderLevel = (int) ($row['reorder_level'] ?? 10);
                            $rawImg = trim((string) ($row['product_img'] ?? ''));
                            $cleanImg = ltrim((string) preg_replace('#^(public/)?images/products/uploads/#i', '', $rawImg), '/');
                            $imgSrc = $cleanImg !== ''
                                ? $uploadsBase . implode('/', array_map('rawurlencode', explode('/', $cleanImg)))
                                : $placeholderSrc;
                            $isOut = ($stock <= 0);
                            $isLow = (!$isOut && $stock <= $reorderLevel);
                            ?>
                            <button type="button"
                                    class="pos-card js-pos-add rounded-3"
                                    data-id="<?php echo $pid; ?>"
                                    data-name="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-price="<?php echo htmlspecialchars((string) $price, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-stock="<?php echo $stock; ?>"
                                    data-image="<?php echo htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8'); ?>"
                                    <?php echo $isOut ? 'disabled' : ''; ?>>
                                <div class="pos-card-top">
                                    <div class="pos-card-media rounded-3">
                                        <img src="<?php echo htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8'); ?>"
                                             alt="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"
                                             loading="lazy">
                                    </div>
                                    <div class="pos-card-copy min-w-0">
                                        <div class="pos-card-name text-truncate"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="pos-card-desc"><?php echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'); ?></div>
                                    </div>
                                </div>

                                <div class="pos-card-footer">
                                    <span class="pos-card-price tabular-nums">₱<?php echo number_format($price, 2); ?></span>
                                    <span class="pos-card-stock tabular-nums <?php echo $isOut ? 'is-out' : ($isLow ? 'is-low' : ''); ?>">
                                        <?php echo $isOut ? 'Out of stock' : $stock . ' stock'; ?>
                                    </span>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-search fs-3 text-muted d-block mb-2"></i>
                        <div class="fw-medium text-dark">No products found</div>
                        <a href="/pos" class="small text-decoration-none text-muted">Show all products</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Ticket / Checkout Pane -->
        <aside class="pos-ticket d-flex flex-column bg-white">
            <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between">
                <div>
                    <div class="fw-semibold text-dark">Order Summary</div>
                    <div class="small text-muted tabular-nums" id="posCartCount">0 items</div>
                </div>
                <button type="button" class="btn btn-sm btn-link text-danger text-decoration-none p-0 js-pos-clear">
                    Clear all
                </button>
            </div>

            <form action="/pos"
                  method="POST"
                  id="posCheckoutForm"
                  class="d-flex flex-column flex-grow-1"
                  data-receipt-prefix="<?php echo htmlspecialchars($receiptPrefix, ENT_QUOTES, 'UTF-8'); ?>"
                  data-credit-enabled="<?php echo $creditAllowed ? '1' : '0'; ?>"
                  data-require-customer-name="<?php echo $requireCustomerName ? '1' : '0'; ?>"
                  data-default-credit-days="<?php echo $defaultCreditDays; ?>"
                  data-max-credit-limit="<?php echo htmlspecialchars(number_format($maxCreditLimit, 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="checkout" value="1">
                <input type="hidden" name="cart_json" id="posCartJson" value="[]">

                <div class="px-4 py-3 pos-ticket-lines flex-grow-1" id="posCartItems">
                    <div class="pos-ticket-empty text-center text-muted small py-5" id="posEmptyCart">
                        Tap a product to start an order.
                    </div>
                </div>

                <div class="p-4 border-top pos-ticket-footer">
                    <div class="pos-pay-switch mb-3">
                        <input type="radio" class="btn-check" name="payment_method" id="payCash" value="cash" checked>
                        <label for="payCash">Cash</label>

                        <input type="radio"
                               class="btn-check"
                               name="payment_method"
                               id="payCredit"
                               value="credit"
                               <?php echo !$creditAllowed ? 'disabled' : ''; ?>>
                        <label for="payCredit">Credit</label>
                    </div>

                    <?php if (!$creditEnabled): ?>
                        <div class="small text-muted mb-3">
                            Credit / utang sales are disabled in Settings.
                        </div>
                    <?php endif; ?>

                    <div class="mb-3 d-none" id="posCustomerWrap">
                        <label for="posCustomerName" class="form-label small text-muted mb-1">
                            Customer<?php echo $requireCustomerName ? ' *' : ''; ?>
                        </label>
                        <input type="text"
                               id="posCustomerName"
                               name="customer_name"
                               class="form-control form-control-sm rounded-3"
                               placeholder="<?php echo $requireCustomerName ? 'Required for credit ledger' : 'Optional customer name'; ?>"
                               <?php echo $requireCustomerName ? 'data-required-credit="1"' : ''; ?>>
                        <div class="text-muted mt-1 tabular-nums" style="font-size: 0.75rem;">
                            Due in <?php echo $defaultCreditDays; ?> days<?php echo $maxCreditLimit > 0 ? ' &middot; Cap ₱' . number_format($maxCreditLimit, 2) : ''; ?>
                        </div>
                    </div>

                    <div class="mb-3" id="posCashWrap">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label for="posCashReceived" class="form-label small text-muted mb-0">Cash Received</label>
                            <div class="d-flex gap-1">
                                <button type="button" class="pos-preset js-pos-preset" data-amount="50">₱50</button>
                                <button type="button" class="pos-preset js-pos-preset" data-amount="100">₱100</button>
                                <button type="button" class="pos-preset js-pos-preset" data-amount="200">₱200</button>
                                <button type="button" class="pos-preset js-pos-preset" data-amount="500">₱500</button>
                                <button type="button" class="pos-preset js-pos-preset" data-exact="1">Exact</button>
                            </div>
                        </div>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white text-muted">₱</span>
                            <input type="number"
                                   id="posCashReceived"
                                   name="amount_tendered"
                                   min="0"
                                   step="0.01"
                                   class="form-control fw-medium tabular-nums"
                                   placeholder="0.00">
                        </div>
                        <div class="d-flex justify-content-between small mt-2">
                            <span class="text-muted">Change</span>
                            <span class="fw-semibold text-dark tabular-nums" id="posChangeDue">₱0.00</span>
                        </div>
                    </div>

                    <div class="d-flex align-items-baseline justify-content-between py-3 mb-3 border-top">
                        <span class="small text-uppercase text-muted fw-semibold pos-total-label">Total</span>
                        <span class="fs-4 fw-bold text-dark tabular-nums" id="posTotalDisplay">₱0.00</span>
                    </div>

                    <button type="submit"
                            class="btn btn-dark w-100 py-2 rounded-3 fw-semibold"
                            id="posCheckoutBtn"
                            disabled>
                        Complete Order
                    </button>
                </div>
            </form>
        </aside>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/scripts/pos.js?v=<?php echo $cacheBust; ?>" defer></script>
</body>
</html>
