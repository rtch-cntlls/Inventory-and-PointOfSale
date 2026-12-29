<?php
// Render the replenishment modal only when a product payload is loaded.
if ($product !== null):
?>
<?php
// Resolve role-based permissions with a session fallback so standalone partials stay safe.
$modalRole   = strtolower((string) ($_SESSION['role'] ?? ''));
$canRestock  = $canRestock ?? in_array($modalRole, ['admin', 'manager'], true);

// Ensure a CSRF token exists for the restock POST request.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['csrf_token'];

// Normalize product attributes across legacy and current column aliases.
$productId    = (int) ($product['id'] ?? $product['Product_ID'] ?? 0);
$productName  = ucwords(strtolower((string) ($product['product_name'] ?? $product['Name'] ?? 'Unnamed Product')));
$skuCode      = trim((string) ($product['sku'] ?? ''));
$unit         = trim((string) ($product['unit'] ?? 'pc')) ?: 'pc';
$productPrice = (float) ($product['product_price'] ?? $product['unit_price'] ?? $product['Price'] ?? 0);
$costPrice    = (float) ($product['cost_price'] ?? $product['Cost_Price'] ?? 0);
$currentStock = (int) ($product['product_stock'] ?? $product['stock_qty'] ?? $product['Stock'] ?? 0);
$soldUnits    = (int) ($sold ?? $product['total_quantity_sold'] ?? 0);
$debtCount    = (int) ($debt ?? $product['total_debt_entries'] ?? 0);

// Preserve active query filters on cancel/close links when available.
$cancelUrl = isset($buildInventoryRedirect, $currentPage) && is_callable($buildInventoryRedirect)
    ? (string) $buildInventoryRedirect((int) $currentPage)
    : '/inventory';
?>
<div class="admin-modal-backdrop stock-modal-backdrop"
     role="dialog"
     aria-modal="true"
     aria-labelledby="stockModalTitle"
     data-current-stock="<?php echo $currentStock; ?>"
     data-unit="<?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?>"
     data-cancel-url="<?php echo htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="admin-modal-dialog">
        <div class="admin-modal-surface border rounded-4 bg-white overflow-hidden">
            <form action="<?php echo htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8'); ?>"
                  method="POST"
                  id="stockForm"
                  novalidate>
                <!-- CSRF token and controller action flags. -->
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="update" value="1">
                <input type="hidden" name="id" value="<?php echo $productId; ?>">
                <input type="hidden" name="stock" value="<?php echo $currentStock; ?>">

                <!-- Modal header with title and close link. -->
                <div class="widget-header border-bottom py-3 px-4 bg-white d-flex align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div>
                            <h5 id="stockModalTitle" class="widget-title fw-semibold text-dark mb-0">
                                Stock Replenishment
                            </h5>
                            <p class="widget-subtitle text-muted mb-0">
                                Add incoming units and log an inventory movement
                            </p>
                        </div>
                    </div>

                    <a href="<?php echo htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8'); ?>"
                       class="btn admin-modal-close border-0 rounded-3 d-flex align-items-center justify-content-center text-decoration-none inv-tip"
                       data-tip="Close modal"
                       aria-label="Close modal">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>

                <!-- Modal body with product summary, KPI tiles, and restock inputs. -->
                <div class="p-4">
                    <?php if (!$canRestock): ?>
                        <div class="alert alert-warning rounded-3 border border-warning-subtle bg-warning-subtle text-dark small mb-3 py-2 px-3" role="alert">
                            Your current role cannot replenish stock.
                        </div>
                    <?php endif; ?>

                    <!-- Product banner -->
                    <div class="modal-banner rounded-3 border p-3 mb-4 d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <div class="widget-avatar widget-avatar-indigo rounded-2 d-flex align-items-center justify-content-center fw-semibold flex-shrink-0">
                                <?php echo htmlspecialchars(strtoupper(mb_substr(trim($productName), 0, 1)) ?: 'P', ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <div class="min-w-0">
                                <div class="modal-micro-label text-uppercase text-muted fw-medium">
                                    Product<?php echo $skuCode !== '' ? ' · ' . htmlspecialchars($skuCode, ENT_QUOTES, 'UTF-8') : ''; ?>
                                </div>
                                <div class="fw-semibold text-dark text-truncate">
                                    <?php echo htmlspecialchars($productName, ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </div>
                        </div>
                        <span class="badge widget-pill rounded-pill fw-semibold tabular-nums flex-shrink-0">
                            ₱<?php echo number_format($productPrice, 2); ?> / <?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>

                    <!-- Stock, sales, and credit metrics -->
                    <div class="row g-3 mb-4">
                        <div class="col-4">
                            <div class="modal-stat-tile rounded-3 border p-3">
                                <div class="modal-micro-label text-muted fw-medium mb-1">Current</div>
                                <div class="fw-bold text-dark tabular-nums">
                                    <?php echo number_format($currentStock); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="modal-stat-tile rounded-3 border p-3">
                                <div class="modal-micro-label text-muted fw-medium mb-1">Sold</div>
                                <div class="fw-bold text-dark tabular-nums">
                                    <?php echo number_format($soldUnits); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="modal-stat-tile rounded-3 border p-3">
                                <div class="modal-micro-label text-muted fw-medium mb-1">On Credit</div>
                                <div class="fw-bold tabular-nums <?php echo $debtCount > 0 ? 'text-warning-emphasis' : 'text-dark'; ?>">
                                    <?php echo number_format($debtCount); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Replenishment quantity and optional unit cost update -->
                    <div class="modal-callout-box rounded-3 border p-3">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <label for="newStockInput" class="form-label fw-semibold text-dark small mb-0">
                                Add New Stock Quantity
                            </label>
                            <span class="badge modal-preview-pill rounded-pill fw-medium tabular-nums" id="stockPreviewBadge">
                                New total: <?php echo number_format($currentStock); ?> <?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>
                        <p class="text-muted small mb-3">
                            Enter how many <?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?> units arrived to increment the on-hand balance.
                        </p>
                        <div class="input-group mb-3">
                            <span class="input-group-text modal-input-addon rounded-start-3">
                                <i class="bi bi-plus-lg"></i>
                            </span>
                            <input type="number"
                                   name="newStock"
                                   id="newStockInput"
                                   class="form-control modal-input rounded-end-3 fw-semibold text-dark tabular-nums"
                                   placeholder="e.g. 50"
                                   min="1"
                                   step="1"
                                   required
                                   autofocus
                                   <?php echo !$canRestock ? 'disabled' : ''; ?>>
                        </div>

                        <label for="restockCostInput" class="form-label fw-medium text-dark small mb-1">
                            Unit Cost Basis <span class="text-muted fw-normal">(optional update)</span>
                        </label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text modal-input-addon rounded-start-3">₱</span>
                            <input type="number"
                                   name="cost"
                                   id="restockCostInput"
                                   class="form-control modal-input rounded-end-3 tabular-nums"
                                   min="0"
                                   step="0.01"
                                   value="<?php echo htmlspecialchars((string) $costPrice, ENT_QUOTES, 'UTF-8'); ?>"
                                   <?php echo !$canRestock ? 'disabled' : ''; ?>>
                        </div>
                    </div>
                </div>

                <!-- Modal footer actions -->
                <div class="widget-header border-top py-3 px-4 bg-white d-flex align-items-center justify-content-end gap-2">
                    <a href="<?php echo htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8'); ?>"
                       class="btn btn-sm border-0 rounded-3 px-3 py-2 fw-medium">
                        Cancel
                    </a>
                    <button type="button"
                            id="saveStockBtn"
                            class="btn btn-sm btn-primary rounded-3 px-4 py-2 fw-semibold d-inline-flex align-items-center gap-2"
                            <?php echo !$canRestock ? 'disabled' : ''; ?>>
                        <i class="bi bi-check-lg"></i>
                        <span>Save Stock</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
