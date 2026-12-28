<?php if (!empty($showEditModal) && is_array($editProduct ?? null)): ?>
<?php
$editId           = (int) ($editProduct['id'] ?? $editProduct['Product_ID'] ?? 0);
$editName         = (string) ($editProduct['name'] ?? $editProduct['Name'] ?? '');
$editCategoryId   = (int) ($editProduct['category_id'] ?? 0);
$editCategoryName = (string) ($editProduct['category_name'] ?? $editProduct['Category'] ?? '');
$editSku          = (string) ($editProduct['sku'] ?? '');
$editBarcode      = (string) ($editProduct['barcode'] ?? '');
$editBrand        = (string) ($editProduct['brand'] ?? '');
$editUnit         = (string) ($editProduct['unit'] ?? 'pc');
$editPackSize     = (string) ($editProduct['pack_size'] ?? '');
$editPrice        = (float) ($editProduct['unit_price'] ?? $editProduct['Price'] ?? 0);
$editCost         = (float) ($editProduct['cost_price'] ?? $editProduct['Cost_Price'] ?? 0);
$editTaxRate      = (float) ($editProduct['tax_rate'] ?? 0);
$editStock        = (int) ($editProduct['stock_qty'] ?? $editProduct['Stock'] ?? 0);
$editReorderLevel = (int) ($editProduct['reorder_level'] ?? 10);
$editIsActive     = (int) ($editProduct['is_active'] ?? 1) === 1;
$editDescription  = (string) ($editProduct['description'] ?? $editProduct['Description'] ?? '');
$editImg          = trim((string) ($editProduct['product_img'] ?? $editProduct['Product_Img'] ?? ''));
?>
<div class="admin-modal-backdrop edit-modal-backdrop"
     role="dialog"
     aria-modal="true"
     aria-labelledby="editProductModalTitle">
    <div class="admin-modal-dialog is-wide">
        <div class="admin-modal-surface border rounded-4 bg-white overflow-hidden">
            <form action="/inventory" method="POST" enctype="multipart/form-data" id="editProductForm" novalidate>
                <input type="hidden" name="update_product" value="1">
                <input type="hidden" name="id" value="<?php echo $editId; ?>">

                <div class="widget-header border-bottom py-3 px-4 bg-white d-flex align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div>
                            <h5 id="editProductModalTitle" class="widget-title fw-semibold text-dark mb-0">
                                Edit Product
                            </h5>
                            <p class="widget-subtitle text-muted mb-0">
                                Update catalog identifiers, pricing, tax, and stock balance
                            </p>
                        </div>
                    </div>

                    <a href="/inventory"
                       class="btn admin-modal-close rounded-3 d-flex align-items-center justify-content-center text-decoration-none inv-tip"
                       data-tip="Close modal"
                       aria-label="Close modal">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>

                <div class="p-4 admin-modal-body-scroll">
                    <?php if (!empty($editErrors['general'])): ?>
                        <div class="alert alert-danger rounded-3 border border-danger-subtle bg-danger-subtle text-danger small mb-3 py-2 px-3" role="alert">
                            <?php echo htmlspecialchars((string) $editErrors['general'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="editProductName" class="form-label small fw-medium text-dark">Product Name</label>
                        <input type="text"
                               id="editProductName"
                               name="name"
                               class="form-control category-input rounded-3 <?php echo !empty($editErrors['name']) ? 'is-invalid' : ''; ?>"
                               value="<?php echo htmlspecialchars($editName, ENT_QUOTES, 'UTF-8'); ?>"
                               required>
                        <?php if (!empty($editErrors['name'])): ?>
                            <div class="invalid-feedback small"><?php echo htmlspecialchars((string) $editErrors['name'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="editProductSku" class="form-label small fw-medium text-dark">SKU</label>
                            <input type="text"
                                   id="editProductSku"
                                   name="sku"
                                   class="form-control category-input rounded-3 text-uppercase <?php echo !empty($editErrors['sku']) ? 'is-invalid' : ''; ?>"
                                   value="<?php echo htmlspecialchars($editSku, ENT_QUOTES, 'UTF-8'); ?>"
                                   required>
                            <?php if (!empty($editErrors['sku'])): ?>
                                <div class="invalid-feedback small"><?php echo htmlspecialchars((string) $editErrors['sku'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-sm-6">
                            <label for="editProductBarcode" class="form-label small fw-medium text-dark">Barcode</label>
                            <input type="text"
                                   id="editProductBarcode"
                                   name="barcode"
                                   class="form-control category-input rounded-3"
                                   value="<?php echo htmlspecialchars($editBarcode, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Optional scan code">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="editProductCategory" class="form-label small fw-medium text-dark">Category</label>
                            <select id="editProductCategory"
                                    name="category_id"
                                    class="form-select category-input rounded-3 <?php echo !empty($editErrors['category']) ? 'is-invalid' : ''; ?>"
                                    required>
                                <option value="">Select category</option>
                                <?php foreach ($categories ?? [] as $cat): ?>
                                    <?php
                                    $catId = (int) ($cat['id'] ?? 0);
                                    $catLabel = (string) ($cat['name'] ?? '');
                                    $isSelected = ($editCategoryId > 0 && $editCategoryId === $catId)
                                        || ($editCategoryId === 0 && $editCategoryName !== '' && strcasecmp($editCategoryName, $catLabel) === 0);
                                    ?>
                                    <option value="<?php echo $catId; ?>" <?php echo $isSelected ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($catLabel, ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!empty($editErrors['category'])): ?>
                                <div class="invalid-feedback small"><?php echo htmlspecialchars((string) $editErrors['category'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-sm-6">
                            <label for="editProductBrand" class="form-label small fw-medium text-dark">Brand</label>
                            <input type="text"
                                   id="editProductBrand"
                                   name="brand"
                                   class="form-control category-input rounded-3"
                                   value="<?php echo htmlspecialchars($editBrand, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Optional">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <label for="editProductUnit" class="form-label small fw-medium text-dark">Unit</label>
                            <select id="editProductUnit"
                                    name="unit"
                                    class="form-select category-input rounded-3">
                                <?php
                                $units = ['pc' => 'Piece (pc)', 'box' => 'Box', 'pack' => 'Pack', 'kg' => 'kg', 'g' => 'g', 'L' => 'L', 'mL' => 'mL'];
                                foreach ($units as $val => $label):
                                ?>
                                    <option value="<?php echo $val; ?>" <?php echo $editUnit === $val ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-sm-4">
                            <label for="editProductPackSize" class="form-label small fw-medium text-dark">Pack Size</label>
                            <input type="text"
                                   id="editProductPackSize"
                                   name="pack_size"
                                   class="form-control category-input rounded-3"
                                   value="<?php echo htmlspecialchars($editPackSize, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="e.g. 24 x 330mL">
                        </div>

                        <div class="col-sm-4">
                            <label for="editProductReorder" class="form-label small fw-medium text-dark">Reorder Level</label>
                            <input type="number"
                                   id="editProductReorder"
                                   name="reorder_level"
                                   min="0"
                                   step="1"
                                   class="form-control category-input rounded-3 tabular-nums"
                                   value="<?php echo $editReorderLevel; ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <label for="editProductCost" class="form-label small fw-medium text-dark">Cost Price</label>
                            <div class="input-group">
                                <span class="input-group-text modal-input-addon rounded-start-3">₱</span>
                                <input type="number"
                                       id="editProductCost"
                                       name="cost_price"
                                       min="0"
                                       step="0.01"
                                       class="form-control modal-input rounded-end-3 tabular-nums <?php echo !empty($editErrors['cost']) ? 'is-invalid' : ''; ?>"
                                       value="<?php echo htmlspecialchars((string) $editCost, ENT_QUOTES, 'UTF-8'); ?>"
                                       required>
                            </div>
                        </div>

                        <div class="col-sm-4">
                            <label for="editProductPrice" class="form-label small fw-medium text-dark">Selling Price</label>
                            <div class="input-group">
                                <span class="input-group-text modal-input-addon rounded-start-3">₱</span>
                                <input type="number"
                                       id="editProductPrice"
                                       name="unit_price"
                                       min="0.01"
                                       step="0.01"
                                       class="form-control modal-input rounded-end-3 tabular-nums <?php echo !empty($editErrors['price']) ? 'is-invalid' : ''; ?>"
                                       value="<?php echo htmlspecialchars((string) $editPrice, ENT_QUOTES, 'UTF-8'); ?>"
                                       required>
                            </div>
                        </div>

                        <div class="col-sm-4">
                            <label for="editProductTax" class="form-label small fw-medium text-dark">Tax Rate (%)</label>
                            <div class="input-group">
                                <input type="number"
                                       id="editProductTax"
                                       name="tax_rate"
                                       min="0"
                                       max="100"
                                       step="0.01"
                                       class="form-control modal-input rounded-start-3 tabular-nums"
                                       value="<?php echo htmlspecialchars((string) $editTaxRate, ENT_QUOTES, 'UTF-8'); ?>">
                                <span class="input-group-text modal-input-addon rounded-end-3">%</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3 align-items-center">
                        <div class="col-sm-6">
                            <label for="editProductStock" class="form-label small fw-medium text-dark">Stock Quantity</label>
                            <input type="number"
                                   id="editProductStock"
                                   name="stock_qty"
                                   min="0"
                                   step="1"
                                   class="form-control category-input rounded-3 tabular-nums"
                                   value="<?php echo $editStock; ?>"
                                   required>
                        </div>

                        <div class="col-sm-6">
                            <div class="form-check form-switch mt-sm-4">
                                <input class="form-check-input"
                                       type="checkbox"
                                       role="switch"
                                       id="editProductActive"
                                       name="is_active"
                                       value="1"
                                       <?php echo $editIsActive ? 'checked' : ''; ?>>
                                <label class="form-check-label small fw-medium text-dark" for="editProductActive">
                                    Active in POS &amp; catalog
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="editProductImage" class="form-label small fw-medium text-dark">
                            Replace Image <span class="text-muted fw-normal">(optional)</span>
                        </label>
                        <input type="file"
                               id="editProductImage"
                               name="pimg"
                               accept="image/*"
                               class="form-control category-input rounded-3 <?php echo !empty($editErrors['pimg']) ? 'is-invalid' : ''; ?>">
                        <?php if ($editImg !== ''): ?>
                            <div class="form-text small text-muted">Current file: <?php echo htmlspecialchars($editImg, ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-0">
                        <label for="editProductDescription" class="form-label small fw-medium text-dark">Description</label>
                        <textarea id="editProductDescription"
                                  name="description"
                                  rows="3"
                                  class="form-control category-input rounded-3"
                                  placeholder="Optional notes or specs..."><?php echo htmlspecialchars($editDescription, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                </div>

                <div class="widget-header border-top py-3 px-4 bg-white d-flex align-items-center justify-content-end gap-2">
                    <a href="/inventory" class="btn btn-sm border-0 rounded-3 px-3 py-2 fw-medium">
                        Cancel
                    </a>
                    <button type="submit" class="btn btn-sm btn-primary rounded-3 px-4 py-2 fw-semibold d-inline-flex align-items-center gap-2">
                        <i class="bi bi-check-lg"></i>
                        <span>Save Changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
