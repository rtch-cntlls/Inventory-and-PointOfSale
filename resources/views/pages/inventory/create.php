<?php include_once __DIR__ . '/../../partials/inventory-nav.php'; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                <div>
                    <h2 class="fw-bold text-dark mb-1">Add New Product</h2>
                    <p class="text-muted small mb-0">Fill in the product details and pricing information below.</p>
                </div>
                <a href="/inventory" class="btn btn-outline-secondary rounded-pill px-4 btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            </div>

            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-danger rounded-3 border-0 bg-danger bg-opacity-10 text-danger mb-4" role="alert">
                    <?= htmlspecialchars($errors['general']) ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" enctype="multipart/form-data" novalidate>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-dark">Product Name</label>
                        <input type="text" name="name" class="form-control bg-light <?= !empty($errors['name']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($name ?? '') ?>" placeholder="Enter product name" required>
                        <?php if (!empty($errors['name'])): ?>
                            <div class="invalid-feedback"><?= $errors['name'] ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-dark">Category</label>
                        <select name="category" class="form-select bg-light <?= !empty($errors['category']) ? 'is-invalid' : '' ?>" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat['Category_Name']) ?>" <?= (($category ?? '') == $cat['Category_Name']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['Category_Name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($errors['category'])): ?>
                            <div class="invalid-feedback"><?= $errors['category'] ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-dark">Cost Price (₱)</label>
                        <input type="number" step="0.01" name="cost" class="form-control bg-light <?= !empty($errors['cost']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($cost ?? '') ?>" placeholder="0.00" required>
                        <?php if (!empty($errors['cost'])): ?>
                            <div class="invalid-feedback"><?= $errors['cost'] ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-dark">Selling Price (₱)</label>
                        <input type="number" step="0.01" name="price" class="form-control bg-light <?= !empty($errors['price']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($price ?? '') ?>" placeholder="0.00" required>
                        <?php if (!empty($errors['price'])): ?>
                            <div class="invalid-feedback"><?= $errors['price'] ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-dark">Initial Stock Qty</label>
                        <input type="number" name="stock" class="form-control bg-light <?= !empty($errors['stock']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($stock ?? '') ?>" placeholder="0" required>
                        <?php if (!empty($errors['stock'])): ?>
                            <div class="invalid-feedback"><?= $errors['stock'] ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold small text-dark">Description</label>
                    <textarea name="description" class="form-control bg-light" rows="3" placeholder="Optional product description..."><?= htmlspecialchars($description ?? '') ?></textarea>
                </div>

                <h5 class="fw-bold text-dark fs-6 mb-3 pt-2 border-top">Optional Media</h5>

                <div class="mb-4">
                    <label class="form-label fw-semibold small text-dark">Product Image</label>
                    <input type="file" name="pimg" class="form-control bg-light <?= !empty($errors['pimg']) ? 'is-invalid' : '' ?>">
                    <?php if (!empty($errors['pimg'])): ?>
                        <div class="invalid-feedback"><?= $errors['pimg'] ?></div>
                    <?php endif; ?>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="/inventory" class="btn btn-light rounded-pill px-4">Cancel</a>
                    <button type="submit" name="add" class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm">Save Product</button>
                </div>
            </form>
        </div>
    </div>
</div>