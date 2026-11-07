<?php include_once __DIR__ . '/../../partials/inventory-nav.php'; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border border-subtle shadow-xs rounded-3 bg-white p-4">
            <h5 class="fw-semibold text-dark fs-6 mb-1">Add New Category</h5>
            <p class="text-muted small mb-4" style="font-size: 0.8125rem;">Create a new inventory category.</p>
            
            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-danger rounded-3 border border-danger-subtle bg-danger-subtle text-danger small mb-3 py-2 px-3" style="font-size: 0.8125rem;">
                    <?= htmlspecialchars($errors['general']) ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" novalidate>
                <div class="mb-4">
                    <label class="form-label small fw-medium text-muted">Category Name</label>
                    <input type="text" name="category" class="form-control bg-light border-subtle shadow-none <?= !empty($errors['category']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($categoryName ?? '') ?>" placeholder="e.g. Beverages" required autofocus>
                    <?php if (!empty($errors['category'])): ?>
                        <div class="invalid-feedback small"><?= $errors['category'] ?></div>
                    <?php endif; ?>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="submit" name="back" class="btn btn-light border border-subtle text-dark w-50 fw-medium rounded-3 py-2" style="font-size: 0.875rem;">Cancel</button>
                    <button type="submit" name="add" class="btn btn-dark w-50 fw-medium rounded-3 py-2 shadow-xs" style="font-size: 0.875rem;">Add Category</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border border-subtle shadow-xs rounded-3 bg-white overflow-hidden">
            <div class="card-header bg-white border-bottom border-subtle py-3 px-4 d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="fw-semibold text-dark fs-6 mb-0">Category List</h5>
                    <p class="text-muted small mb-0" style="font-size: 0.775rem;">Overview of all product categories.</p>
                </div>
                <span class="badge bg-light text-secondary border border-subtle fw-normal px-2.5 py-1">
                    Total: <?= !empty($categories) ? count($categories) : 0 ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                        <thead class="bg-light text-uppercase text-muted sticky-top border-bottom" style="font-size: 0.7rem; letter-spacing: 0.03em; z-index: 10;">
                            <tr>
                                <th class="py-3 px-4 text-center fw-semibold" style="width: 60px;">#</th>
                                <th class="py-3 fw-semibold">Category Name</th>
                                <th class="py-3 text-center fw-semibold px-4" style="width: 100px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($categories)): ?>
                                <?php $count = 1; foreach ($categories as $cat): ?>
                                    <tr>
                                        <td class="px-4 text-center text-muted fw-medium" style="font-size: 0.8125rem;"><?= $count++ ?></td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($cat['Category_Name']) ?></td>
                                        <td class="text-center px-4">
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this category?');">
                                                <input type="hidden" name="category_id" value="<?= htmlspecialchars($cat['Category_ID']) ?>">
                                                <button type="submit" name="delete" class="btn btn-sm btn-light border border-subtle text-danger p-1.5 rounded-2 shadow-none" title="Delete Category">
                                                    <i class="bi bi-trash" style="font-size: 0.875rem;"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center py-5 text-muted">
                                        <div class="py-4">
                                            <i class="bi bi-folder2-open fs-2 text-muted opacity-50 mb-2 d-block"></i>
                                            <h6 class="fw-semibold text-dark mb-1">No categories found</h6>
                                            <p class="text-muted small mb-0">Get started by adding your first category on the left.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>