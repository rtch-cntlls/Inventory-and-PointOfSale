<?php
$storeName      = (string) ($settings['store_name'] ?? '');
$storeTagline   = (string) ($settings['store_tagline'] ?? '');
$receiptPrefix  = (string) ($settings['receipt_prefix'] ?? 'RCP-');
$taxRatePct     = (string) ($settings['tax_rate_pct'] ?? '0.00');
$lowStockThresh = (string) ($settings['low_stock_threshold'] ?? '10');
$updatedByName  = trim((string) ($settings['updated_by_name'] ?? ''));
$updatedAtRaw   = trim((string) ($settings['updated_at'] ?? ''));
$updatedAtTs    = $updatedAtRaw !== '' ? strtotime($updatedAtRaw) : false;
?>

<div class="pb-3 mb-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
        <h2 class="h6 fw-semibold text-dark mb-0">Store &amp; Inventory</h2>
        <p class="small text-muted mb-0">Identity, receipt numbering, tax defaults, and stock alerts</p>
    </div>

    <div class="d-flex align-items-center gap-2">
        <?php if ($updatedByName !== '' || $updatedAtTs !== false): ?>
            <span class="text-muted tabular-nums" style="font-size: 0.75rem;">
                <?php if ($updatedByName !== ''): ?>
                    by <?php echo htmlspecialchars($updatedByName, ENT_QUOTES, 'UTF-8'); ?>
                <?php endif; ?>
                <?php if ($updatedAtTs !== false): ?>
                    &middot; <?php echo date('M j, Y', $updatedAtTs); ?>
                <?php endif; ?>
            </span>
        <?php endif; ?>
        <?php if (!$canEditStore): ?>
            <span class="badge bg-light text-muted border rounded-2 fw-medium">Read only</span>
        <?php endif; ?>
    </div>
</div>

<form method="POST" action="/settings?tab=store" id="storeSettingsForm">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="section" value="store">

    <fieldset <?php echo !$canEditStore ? 'disabled' : ''; ?> class="border-0 p-0 m-0">
        <!-- Store Identity -->
        <div class="row g-3 py-3 border-bottom align-items-center">
            <div class="col-md-5">
                <label for="storeNameInput" class="form-label small fw-medium text-dark mb-0">Store name</label>
                <div class="text-muted" style="font-size: 0.78rem;">Shown on receipts and portal headers.</div>
            </div>
            <div class="col-md-7">
                <input type="text"
                       id="storeNameInput"
                       name="store_name"
                       class="form-control form-control-sm rounded-3 shadow-none"
                       maxlength="120"
                       required
                       value="<?php echo htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>

        <div class="row g-3 py-3 border-bottom align-items-center">
            <div class="col-md-5">
                <label for="storeTaglineInput" class="form-label small fw-medium text-dark mb-0">Tagline</label>
                <div class="text-muted" style="font-size: 0.78rem;">Optional subtitle under your store name.</div>
            </div>
            <div class="col-md-7">
                <input type="text"
                       id="storeTaglineInput"
                       name="store_tagline"
                       class="form-control form-control-sm rounded-3 shadow-none"
                       maxlength="180"
                       value="<?php echo htmlspecialchars($storeTagline, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>

        <!-- Receipt Format -->
        <div class="row g-3 py-3 border-bottom align-items-center">
            <div class="col-md-5">
                <label for="receiptPrefixInput" class="form-label small fw-medium text-dark mb-0">Receipt prefix</label>
                <div class="text-muted" style="font-size: 0.78rem;">1&ndash;12 characters (A&ndash;Z, 0&ndash;9, <code>-</code>, <code>_</code>).</div>
            </div>
            <div class="col-md-7">
                <div class="input-group input-group-sm" style="max-width: 240px;">
                    <input type="text"
                           id="receiptPrefixInput"
                           name="receipt_prefix"
                           class="form-control rounded-start-3 shadow-none text-uppercase tabular-nums"
                           maxlength="12"
                           pattern="[A-Za-z0-9_-]{1,12}"
                           required
                           value="<?php echo htmlspecialchars($receiptPrefix, ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="input-group-text bg-light text-muted tabular-nums" id="receiptSampleSeq">0001</span>
                </div>
            </div>
        </div>

        <!-- Tax -->
        <div class="row g-3 py-3 border-bottom align-items-center">
            <div class="col-md-5">
                <label for="taxRateInput" class="form-label small fw-medium text-dark mb-0">Default tax rate</label>
                <div class="text-muted" style="font-size: 0.78rem;">Use 0% if prices are tax-inclusive or exempt.</div>
            </div>
            <div class="col-md-7">
                <div class="input-group input-group-sm" style="max-width: 180px;">
                    <input type="number"
                           id="taxRateInput"
                           name="tax_rate_pct"
                           class="form-control rounded-start-3 shadow-none tabular-nums"
                           step="0.01"
                           min="0"
                           max="100"
                           value="<?php echo htmlspecialchars($taxRatePct, ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="input-group-text bg-light text-muted">%</span>
                </div>
            </div>
        </div>

        <!-- Low Stock -->
        <div class="row g-3 py-3 border-bottom align-items-center">
            <div class="col-md-5">
                <label for="lowStockInput" class="form-label small fw-medium text-dark mb-0">Low-stock threshold</label>
                <div class="text-muted" style="font-size: 0.78rem;">Flags items at or below this quantity.</div>
            </div>
            <div class="col-md-7">
                <div class="input-group input-group-sm" style="max-width: 180px;">
                    <input type="number"
                           id="lowStockInput"
                           name="low_stock_threshold"
                           class="form-control rounded-start-3 shadow-none tabular-nums"
                           min="0"
                           step="1"
                           value="<?php echo htmlspecialchars($lowStockThresh, ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="input-group-text bg-light text-muted">units</span>
                </div>
            </div>
        </div>
    </fieldset>

    <div class="pt-3 d-flex align-items-center justify-content-between gap-2">
        <?php if ($canEditStore): ?>
            <span class="text-muted" style="font-size: 0.75rem;">Applies to new sales and inventory checks.</span>
            <button type="submit" class="btn btn-sm btn-dark rounded-3 px-4 fw-medium">Save changes</button>
        <?php else: ?>
            <span class="small text-muted">Only admins and managers can update store settings.</span>
        <?php endif; ?>
    </div>
</form>
