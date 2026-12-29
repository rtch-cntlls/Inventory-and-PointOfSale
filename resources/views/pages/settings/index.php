<?php
// Ensure CSRF token exists for settings POST forms.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['csrf_token'];

$activeTab = strtolower((string) ($activeTab ?? 'store'));
if (!in_array($activeTab, ['store', 'pos', 'account'], true)) {
    $activeTab = 'store';
}

$settingsData   = is_array($settings ?? null) ? $settings : [];
$accountData    = is_array($account ?? null) ? $account : [];
$role           = strtolower((string) ($accountData['role'] ?? 'cashier'));
$roleLabel      = ucfirst($role);
$canEditStore   = (bool) ($canEditStore ?? in_array($role, ['admin', 'manager'], true));
$canEditCredit  = (bool) ($canEditCredit ?? in_array($role, ['admin', 'manager'], true));

$receiptPrefix  = (string) ($settingsData['receipt_prefix'] ?? 'RCP-');
$taxRate        = (float) ($settingsData['tax_rate_pct'] ?? 0);
$lowStockLimit  = (int) ($settingsData['low_stock_threshold'] ?? 10);
$creditEnabled  = ((string) ($settingsData['credit_enabled'] ?? '1')) === '1';
$requireCust    = ((string) ($settingsData['require_customer_name'] ?? '1')) === '1';
$maxCreditLimit = (float) ($settingsData['max_credit_limit'] ?? 5000);
$creditDays     = (int) ($settingsData['default_credit_days'] ?? 30);

// Derive operational guardrails and risks from current configuration.
$risks = [];
if ($lowStockLimit === 0) {
    $risks[] = [
        'severity' => 'warning',
        'title'    => 'Low-stock alerts are off',
        'detail'   => 'Threshold is 0 units, so inventory won’t warn before stockouts.',
        'tab'      => 'store',
    ];
}
if ($creditEnabled && !$requireCust) {
    $risks[] = [
        'severity' => 'warning',
        'title'    => 'Anonymous credit allowed',
        'detail'   => 'Customer names aren’t required on credit tickets, making ledger follow-up harder.',
        'tab'      => 'pos',
    ];
}
if ($creditEnabled && $maxCreditLimit <= 0) {
    $risks[] = [
        'severity' => 'danger',
        'title'    => 'Credit cap is ₱0.00',
        'detail'   => 'Credit checkout is enabled, but the ceiling blocks new balances.',
        'tab'      => 'pos',
    ];
}
if ($taxRate === 0.0) {
    $risks[] = [
        'severity' => 'info',
        'title'    => 'Zero tax rate configured',
        'detail'   => 'Receipts will omit separate tax lines; confirm if prices are VAT-inclusive.',
        'tab'      => 'store',
    ];
}
?>

<div class="settings-shell">
    <!-- Page Header -->
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 pb-3 mb-4 border-bottom">
        <div>
            <h1 class="sales-page-title fw-semibold text-dark mb-1">Settings</h1>
            <p class="sales-page-subtitle text-muted mb-0">
                Store defaults, POS credit rules, operational guardrails, and account access
            </p>
        </div>
    </div>

    <!-- Flash Alerts -->
    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success border rounded-3 d-flex align-items-center justify-content-between gap-3 px-3 py-2 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2 small fw-medium text-dark">
                <i class="bi bi-check-circle-fill text-success flex-shrink-0"></i>
                <span><?php echo htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <button type="button" class="btn-close btn-sm shadow-none" data-bs-dismiss="alert" aria-label="Dismiss"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger border rounded-3 d-flex align-items-center justify-content-between gap-3 px-3 py-2 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2 small fw-medium">
                <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                <span><?php echo htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <button type="button" class="btn-close btn-sm shadow-none" data-bs-dismiss="alert" aria-label="Dismiss"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($dbError)): ?>
        <div class="alert alert-warning border rounded-3 d-flex align-items-center gap-2 px-3 py-2 mb-4 small" role="alert">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
            <span>
                Showing fallback defaults because database settings could not be loaded.
                <?php if (!empty($errorRef)): ?>
                    Ref: <strong class="tabular-nums"><?php echo htmlspecialchars((string) $errorRef, ENT_QUOTES, 'UTF-8'); ?></strong>
                <?php endif; ?>
            </span>
        </div>
    <?php endif; ?>

    <!-- Main Settings Layout -->
    <div class="row g-4 align-items-start">
        <!-- Sidebar Navigation + Impact & Guardrails -->
        <div class="col-lg-3">
            <nav class="nav flex-row flex-lg-column gap-1 settings-nav" id="settingsTabs" role="tablist">
                <button type="button"
                        class="nav-link settings-tab-btn text-start rounded-3 px-3 py-2 d-flex align-items-center gap-2 border-0 <?php echo $activeTab === 'store' ? 'is-active' : ''; ?>"
                        data-settings-tab="store"
                        role="tab"
                        aria-selected="<?php echo $activeTab === 'store' ? 'true' : 'false'; ?>">
                    <i class="bi bi-shop"></i>
                    <span>Store &amp; Inventory</span>
                </button>

                <button type="button"
                        class="nav-link settings-tab-btn text-start rounded-3 px-3 py-2 d-flex align-items-center gap-2 border-0 <?php echo $activeTab === 'pos' ? 'is-active' : ''; ?>"
                        data-settings-tab="pos"
                        role="tab"
                        aria-selected="<?php echo $activeTab === 'pos' ? 'true' : 'false'; ?>">
                    <i class="bi bi-credit-card-2-front"></i>
                    <span>POS &amp; Credit</span>
                </button>

                <button type="button"
                        class="nav-link settings-tab-btn text-start rounded-3 px-3 py-2 d-flex align-items-center gap-2 border-0 <?php echo $activeTab === 'account' ? 'is-active' : ''; ?>"
                        data-settings-tab="account"
                        role="tab"
                        aria-selected="<?php echo $activeTab === 'account' ? 'true' : 'false'; ?>">
                    <i class="bi bi-person-lock"></i>
                    <span>Account &amp; Security</span>
                </button>
            </nav>

            <!-- Policy Guardrails (Insightful checks without summary KPI cards) -->
            <div class="border-top mt-4 pt-3 px-1">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="small fw-semibold text-dark">Configuration Checks</span>
                    <span class="small text-muted tabular-nums"><?php echo count($risks); ?></span>
                </div>

                <?php if (empty($risks)): ?>
                    <div class="small text-muted">All store and credit guardrails look healthy.</div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($risks as $risk): ?>
                            <button type="button"
                                    class="text-start bg-white border rounded-3 px-3 py-2 settings-check-item"
                                    data-settings-tab="<?php echo htmlspecialchars($risk['tab'], ENT_QUOTES, 'UTF-8'); ?>">
                                <div class="d-flex align-items-center gap-1.5 small fw-medium text-dark">
                                    <i class="bi bi-dot text-<?php echo htmlspecialchars($risk['severity'], ENT_QUOTES, 'UTF-8'); ?> fs-5 lh-1 ms-n2"></i>
                                    <span><?php echo htmlspecialchars($risk['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="text-muted mt-0.5" style="font-size: 0.75rem; line-height: 1.35;">
                                    <?php echo htmlspecialchars($risk['detail'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Active Form Panel -->
        <div class="col-lg-9">
            <div class="<?php echo $activeTab === 'store' ? '' : 'd-none'; ?>" data-settings-panel="store">
                <?php require __DIR__ . '/includes/store_form.php'; ?>
            </div>
            <div class="<?php echo $activeTab === 'pos' ? '' : 'd-none'; ?>" data-settings-panel="pos">
                <?php require __DIR__ . '/includes/pos_credit_form.php'; ?>
            </div>
            <div class="<?php echo $activeTab === 'account' ? '' : 'd-none'; ?>" data-settings-panel="account">
                <?php require __DIR__ . '/includes/account_form.php'; ?>
            </div>
        </div>
    </div>
</div>

