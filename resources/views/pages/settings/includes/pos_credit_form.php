<?php
$creditEnabled   = ((string) ($settings['credit_enabled'] ?? '1')) === '1';
$requireCustomer = ((string) ($settings['require_customer_name'] ?? '1')) === '1';
$defaultDays     = (string) ($settings['default_credit_days'] ?? '30');
$maxCreditLimit  = (string) ($settings['max_credit_limit'] ?? '5000.00');
?>

<div class="pb-3 mb-3 border-bottom d-flex align-items-center justify-content-between gap-2">
    <div>
        <h2 class="h6 fw-semibold text-dark mb-0">POS &amp; Credit Rules</h2>
        <p class="small text-muted mb-0">Controls for credit / utang checkout, terms, and ledger limits</p>
    </div>
    <?php if (!$canEditCredit): ?>
        <span class="badge bg-light text-muted border rounded-2 fw-medium">Read only</span>
    <?php endif; ?>
</div>

<form method="POST" action="/settings?tab=pos" id="posSettingsForm">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="section" value="pos">

    <fieldset <?php echo !$canEditCredit ? 'disabled' : ''; ?> class="border-0 p-0 m-0">
        <!-- Credit Terms -->
        <div class="row g-3 py-3 border-bottom align-items-center">
            <div class="col-md-5">
                <label for="creditDaysInput" class="form-label small fw-medium text-dark mb-0">Default credit terms</label>
                <div class="text-muted" style="font-size: 0.78rem;">Due window assigned to new credit tickets.</div>
            </div>
            <div class="col-md-7">
                <div class="input-group input-group-sm" style="max-width: 180px;">
                    <input type="number"
                           id="creditDaysInput"
                           name="default_credit_days"
                           class="form-control rounded-start-3 shadow-none tabular-nums"
                           min="1"
                           max="365"
                           value="<?php echo htmlspecialchars($defaultDays, ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="input-group-text bg-light text-muted">days</span>
                </div>
            </div>
        </div>

        <!-- Max Credit Limit -->
        <div class="row g-3 py-3 border-bottom align-items-center">
            <div class="col-md-5">
                <label for="maxCreditInput" class="form-label small fw-medium text-dark mb-0">Max credit limit</label>
                <div class="text-muted" style="font-size: 0.78rem;">Ceiling per credit sale before blocking checkout.</div>
            </div>
            <div class="col-md-7">
                <div class="input-group input-group-sm" style="max-width: 220px;">
                    <span class="input-group-text bg-light text-muted fw-medium">₱</span>
                    <input type="number"
                           id="maxCreditInput"
                           name="max_credit_limit"
                           class="form-control rounded-end-3 shadow-none tabular-nums"
                           step="0.01"
                           min="0"
                           max="10000000"
                           value="<?php echo htmlspecialchars($maxCreditLimit, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
            </div>
        </div>

        <!-- Toggles -->
        <div class="row g-3 py-3 border-bottom align-items-center">
            <div class="col-9 col-md-10">
                <label class="form-label small fw-medium text-dark mb-0" for="creditEnabledSwitch">
                    Allow credit / utang sales
                </label>
                <div class="text-muted" style="font-size: 0.78rem;">Enables the credit payment option on the POS terminal.</div>
            </div>
            <div class="col-3 col-md-2 d-flex justify-content-end">
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input shadow-none"
                           type="checkbox"
                           role="switch"
                           id="creditEnabledSwitch"
                           name="credit_enabled"
                           value="1"
                           <?php echo $creditEnabled ? 'checked' : ''; ?>>
                </div>
            </div>
        </div>

        <div class="row g-3 py-3 border-bottom align-items-center">
            <div class="col-9 col-md-10">
                <label class="form-label small fw-medium text-dark mb-0" for="requireCustomerSwitch">
                    Require customer name
                </label>
                <div class="text-muted" style="font-size: 0.78rem;">Prevents anonymous credit tickets in the Debtors ledger.</div>
            </div>
            <div class="col-3 col-md-2 d-flex justify-content-end">
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input shadow-none"
                           type="checkbox"
                           role="switch"
                           id="requireCustomerSwitch"
                           name="require_customer_name"
                           value="1"
                           <?php echo $requireCustomer ? 'checked' : ''; ?>>
                </div>
            </div>
        </div>
    </fieldset>

    <div class="pt-3 d-flex align-items-center justify-content-between gap-2">
        <?php if ($canEditCredit): ?>
            <span class="text-muted" style="font-size: 0.75rem;">Existing open ledger tickets are unaffected.</span>
            <button type="submit" class="btn btn-sm btn-dark rounded-3 px-4 fw-medium">Save rules</button>
        <?php else: ?>
            <span class="small text-muted">Only admins and managers can change POS credit rules.</span>
        <?php endif; ?>
    </div>
</form>
