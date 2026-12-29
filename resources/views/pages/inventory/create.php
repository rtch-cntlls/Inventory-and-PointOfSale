<?php
// Resolve role-based permissions with a session fallback for standalone view safety.
$viewRole         = strtolower((string) ($_SESSION['role'] ?? ''));
$canCreateProduct = $canCreateProduct ?? in_array($viewRole, ['admin', 'manager'], true);

// Ensure a CSRF token is available for the create-product POST request.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['csrf_token'];

$errors        = is_array($errors ?? null) ? $errors : [];
$categories    = is_array($categories ?? null) ? $categories : [];
$storeDefaults = is_array($storeDefaults ?? null) ? $storeDefaults : [];

$defaultTaxRate     = number_format((float) ($storeDefaults['tax_rate_pct'] ?? 0.0), 2, '.', '');
$defaultReorderWait = max(0, (int) ($storeDefaults['low_stock_threshold'] ?? 10));

// Shared inventory navigation bar.
include_once __DIR__ . '/../../partials/inventory-nav.php';
?>

<div class="product-create-page">
    <!-- Page Header -->
    <div class="px-4 mb-3">
        <h4 class="widget-title fw-semibold text-dark mb-0">Add New Product</h4>
        <p class="widget-subtitle text-muted mb-0">
            Create a catalog entry, set unit pricing and tax, and attach an optional photo.
        </p>
    </div>

    <!-- Role Warning Banner -->
    <?php if (!$canCreateProduct): ?>
        <div class="alert alert-warning rounded-4 border-0 d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="bi bi-shield-lock-fill"></i>
            <span>Your current role cannot create new products.</span>
        </div>
    <?php endif; ?>

    <!-- General / Server Error Alert -->
    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger rounded-4 border-0 d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="bi bi-exclamation-octagon-fill"></i>
            <span><?php echo htmlspecialchars((string) $errors['general'], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php endif; ?>

    <form action="/inventory/create" method="POST" enctype="multipart/form-data" novalidate id="createProductForm">
        <!-- CSRF Token Required by Controller -->
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

        <div class="row g-4 align-items-start">
            <!-- Left Column: Core Details, Identifiers & Pricing -->
            <div class="col-lg-8">
                <!-- Product Details Card -->
                <div class="card widget-card border-0 rounded-4 bg-white overflow-hidden mb-4">
                    <div class="card-header widget-header bg-white border-bottom py-3 px-4">
                        <h6 class="fw-semibold text-dark mb-0">Product Details</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="productName" class="form-label form-label-sm fw-medium text-dark">
                                    Product name <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="productName"
                                    name="name"
                                    class="form-control product-input rounded-3 <?php echo !empty($errors['name']) ? 'is-invalid' : ''; ?>"
                                    value="<?php echo htmlspecialchars((string) ($name ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="e.g. Wireless Barcode Scanner"
                                    <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                                    required
                                >
                                <?php if (!empty($errors['name'])): ?>
                                    <div class="invalid-feedback">
                                        <?php echo htmlspecialchars((string) $errors['name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-5">
                                <label for="productCategory" class="form-label form-label-sm fw-medium text-dark">
                                    Category <span class="text-danger">*</span>
                                </label>
                                <select
                                    id="productCategory"
                                    name="category_id"
                                    class="form-select product-input rounded-3 <?php echo !empty($errors['category']) ? 'is-invalid' : ''; ?>"
                                    <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                                    required
                                >
                                    <option value="">Select category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <?php
                                        if (!is_array($cat)) {
                                            continue;
                                        }
                                        $catId   = (int) ($cat['id'] ?? 0);
                                        $catName = (string) ($cat['name'] ?? $cat['Category_Name'] ?? '');
                                        ?>
                                        <option
                                            value="<?php echo $catId; ?>"
                                            <?php echo ((int) ($categoryId ?? 0) === $catId) ? 'selected' : ''; ?>
                                        >
                                            <?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (!empty($errors['category'])): ?>
                                    <div class="invalid-feedback">
                                        <?php echo htmlspecialchars((string) $errors['category'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-4">
                                <label for="productSku" class="form-label form-label-sm fw-medium text-dark">
                                    SKU
                                </label>
                                <input
                                    type="text"
                                    id="productSku"
                                    name="sku"
                                    class="form-control product-input rounded-3 text-uppercase <?php echo !empty($errors['sku']) ? 'is-invalid' : ''; ?>"
                                    value="<?php echo htmlspecialchars((string) ($sku ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="Auto-generated if blank"
                                    <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                                >
                                <?php if (!empty($errors['sku'])): ?>
                                    <div class="invalid-feedback">
                                        <?php echo htmlspecialchars((string) $errors['sku'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-4">
                                <label for="productBarcode" class="form-label form-label-sm fw-medium text-dark">
                                    Barcode (EAN/UPC)
                                </label>
                                <input
                                    type="text"
                                    id="productBarcode"
                                    name="barcode"
                                    class="form-control product-input rounded-3 <?php echo !empty($errors['barcode']) ? 'is-invalid' : ''; ?>"
                                    value="<?php echo htmlspecialchars((string) ($barcode ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="Optional scan code"
                                    <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                                >
                                <?php if (!empty($errors['barcode'])): ?>
                                    <div class="invalid-feedback">
                                        <?php echo htmlspecialchars((string) $errors['barcode'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-4">
                                <label for="productBrand" class="form-label form-label-sm fw-medium text-dark">
                                    Brand
                                </label>
                                <input
                                    type="text"
                                    id="productBrand"
                                    name="brand"
                                    class="form-control product-input rounded-3"
                                    value="<?php echo htmlspecialchars((string) ($brand ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="e.g. Epson, Anker"
                                    <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                                >
                            </div>

                            <div class="col-md-6">
                                <label for="productUnit" class="form-label form-label-sm fw-medium text-dark">
                                    Unit of measure
                                </label>
                                <select
                                    id="productUnit"
                                    name="unit"
                                    class="form-select product-input rounded-3"
                                    <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                                >
                                    <?php
                                    $units       = ['pc' => 'Piece (pc)', 'box' => 'Box', 'pack' => 'Pack', 'kg' => 'Kilogram (kg)', 'g' => 'Gram (g)', 'L' => 'Liter (L)', 'mL' => 'Milliliter (mL)'];
                                    $currentUnit = (string) ($unit ?? 'pc');
                                    foreach ($units as $val => $label):
                                    ?>
                                        <option value="<?php echo $val; ?>" <?php echo $currentUnit === $val ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="productPackSize" class="form-label form-label-sm fw-medium text-dark">
                                    Pack size
                                </label>
                                <input
                                    type="text"
                                    id="productPackSize"
                                    name="pack_size"
                                    class="form-control product-input rounded-3"
                                    value="<?php echo htmlspecialchars((string) ($packSize ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="e.g. 24 x 330mL, 500g"
                                    <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                                >
                            </div>

                            <div class="col-12">
                                <label for="productDescription" class="form-label form-label-sm fw-medium text-dark">
                                    Description
                                </label>
                                <textarea
                                    id="productDescription"
                                    name="description"
                                    class="form-control product-input rounded-3"
                                    rows="4"
                                    placeholder="Optional notes, specs, packaging details, or supplier reference..."
                                    <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                                ><?php echo htmlspecialchars((string) ($description ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pricing & Inventory Card -->
                <div class="card widget-card border-0 rounded-4 bg-white overflow-hidden">
                    <div class="card-header widget-header bg-white border-bottom py-3 px-4">
                        <h6 class="fw-semibold text-dark mb-0">Pricing &amp; Inventory</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="costPrice" class="form-label form-label-sm fw-medium text-dark">
                                    Cost price <span class="text-danger">*</span>
                                </label>
                                <div class="input-group has-validation">
                                    <span class="input-group-text product-addon rounded-start-3">₱</span>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        id="costPrice"
                                        name="cost_price"
                                        class="form-control product-input rounded-end-3 tabular-nums <?php echo !empty($errors['cost']) ? 'is-invalid' : ''; ?>"
                                        value="<?php echo htmlspecialchars((string) ($cost ?? '0.00'), ENT_QUOTES, 'UTF-8'); ?>"
                                        placeholder="0.00"
                                        <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                                        required
                                    >
                                </div>
                                <?php if (!empty($errors['cost'])): ?>
                                    <div class="invalid-feedback d-block">
                                        <?php echo htmlspecialchars((string) $errors['cost'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label for="sellingPrice" class="form-label form-label-sm fw-medium text-dark">
                                    Selling price <span class="text-danger">*</span>
                                </label>
                                <div class="input-group has-validation">
                                    <span class="input-group-text product-addon rounded-start-3">₱</span>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        id="sellingPrice"
                                        name="unit_price"
                                        class="form-control product-input rounded-end-3 tabular-nums <?php echo !empty($errors['price']) ? 'is-invalid' : ''; ?>"
                                        value="<?php echo htmlspecialchars((string) ($price ?? '0.00'), ENT_QUOTES, 'UTF-8'); ?>"
                                        placeholder="0.00"
                                        <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                                        required
                                    >
                                </div>
                                <?php if (!empty($errors['price'])): ?>
                                    <div class="invalid-feedback d-block">
                                        <?php echo htmlspecialchars((string) $errors['price'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-4">
                                <label for="initialStock" class="form-label form-label-sm fw-medium text-dark">
                                    Initial stock <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    id="initialStock"
                                    name="stock_qty"
                                    class="form-control product-input rounded-3 tabular-nums <?php echo !empty($errors['stock']) ? 'is-invalid' : ''; ?>"
                                    value="<?php echo htmlspecialchars((string) ($stock ?? '0'), ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="0"
                                    <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                                    required
                                >
                                <?php if (!empty($errors['stock'])): ?>
                                    <div class="invalid-feedback">
                                        <?php echo htmlspecialchars((string) $errors['stock'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-4">
                                <label for="reorderLevel" class="form-label form-label-sm fw-medium text-dark">
                                    Reorder level
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    id="reorderLevel"
                                    name="reorder_level"
                                    class="form-control product-input rounded-3 tabular-nums"
                                    value="<?php echo htmlspecialchars((string) ($reorderLevel ?? $defaultReorderWait), ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="<?php echo htmlspecialchars((string) $defaultReorderWait, ENT_QUOTES, 'UTF-8'); ?>"
                                    <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                                >
                                <div class="form-text small text-muted">
                                    Store default: <span class="tabular-nums"><?php echo htmlspecialchars((string) $defaultReorderWait, ENT_QUOTES, 'UTF-8'); ?></span> units
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="taxRate" class="form-label form-label-sm fw-medium text-dark">
                                    Tax rate (%)
                                </label>
                                <div class="input-group">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        id="taxRate"
                                        name="tax_rate"
                                        class="form-control product-input rounded-start-3 tabular-nums"
                                        value="<?php echo htmlspecialchars((string) ($taxRate ?? $defaultTaxRate), ENT_QUOTES, 'UTF-8'); ?>"
                                        placeholder="0.00"
                                        <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                                    >
                                    <span class="input-group-text product-addon rounded-end-3">%</span>
                                </div>
                                <div class="form-text small text-muted">
                                    Store default: <span class="tabular-nums"><?php echo htmlspecialchars($defaultTaxRate, ENT_QUOTES, 'UTF-8'); ?>%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Media Upload & Live Margin Preview -->
            <div class="col-lg-4">
                <!-- Product Media Card -->
                <div class="card widget-card border-0 rounded-4 bg-white overflow-hidden mb-4">
                    <div class="card-header widget-header bg-white border-bottom py-3 px-4">
                        <h6 class="fw-semibold text-dark mb-0">Product Media</h6>
                    </div>
                    <div class="card-body p-4">
                        <label for="productImage" class="upload-dropzone rounded-4 d-flex flex-column align-items-center justify-content-center text-center p-4 cursor-pointer <?php echo !empty($errors['pimg']) ? 'is-invalid' : ''; ?>">
                            <div class="upload-preview-box rounded-3 mb-3 d-flex align-items-center justify-content-center overflow-hidden" id="uploadPreviewBox">
                                <i class="bi bi-image fs-3 text-muted" id="uploadPlaceholderIcon"></i>
                                <img src="" alt="Preview" class="upload-preview-img d-none" id="uploadPreviewImg">
                            </div>
                            <span class="fw-medium text-dark small mb-1" id="uploadFileLabel">
                                Click to upload an image
                            </span>
                            <span class="text-muted upload-hint">
                                PNG, JPG, WEBP, or GIF &middot; up to 5 MB
                            </span>
                            <input
                                type="file"
                                id="productImage"
                                name="pimg"
                                accept="image/jpeg,image/png,image/webp,image/gif"
                                class="d-none"
                                <?php echo !$canCreateProduct ? 'disabled' : ''; ?>
                            >
                        </label>
                        <?php if (!empty($errors['pimg'])): ?>
                            <div class="text-danger small mt-2">
                                <?php echo htmlspecialchars((string) $errors['pimg'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Pricing Summary Card -->
                <div class="card widget-card border-0 rounded-4 bg-white overflow-hidden mb-4">
                    <div class="card-header widget-header bg-white border-bottom py-3 px-4">
                        <h6 class="fw-semibold text-dark mb-0">Pricing Summary</h6>
                    </div>
                    <div class="card-body p-4 d-flex flex-column gap-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="text-muted small">Unit margin</span>
                            <span class="fw-semibold text-dark tabular-nums" id="previewMargin">₱0.00</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="text-muted small">Markup</span>
                            <span class="badge widget-pill rounded-pill fw-semibold tabular-nums" id="previewMarkup">0.0%</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="text-muted small">Est. unit tax</span>
                            <span class="fw-semibold text-dark tabular-nums" id="previewTax">₱0.00</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between pt-3 border-top">
                            <span class="text-muted small">Initial stock value</span>
                            <span class="fw-semibold text-dark tabular-nums" id="previewStockValue">₱0.00</span>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="d-flex flex-column gap-2">
                    <button type="submit"
                            name="add"
                            id="saveProductBtn"
                            class="btn btn-dark rounded-3 py-2 fw-semibold"
                            <?php echo !$canCreateProduct ? 'disabled' : ''; ?>>
                        <i class="bi bi-check2 me-1"></i> Save Product
                    </button>
                    <a href="/inventory" class="btn filter-trigger rounded-3 py-2 justify-content-center">
                        Cancel
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>
