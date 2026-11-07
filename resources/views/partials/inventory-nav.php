<?php
    $currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
?>

<div class="d-flex align-items-center justify-content-between border-bottom border-subtle pb-3 mb-4">
    <div class="d-flex align-items-center gap-1 bg-light p-1 rounded-3 border border-subtle">
        
        <a href="/inventory" class="btn btn-sm <?= ($currentUri === '/inventory' || $currentUri === '/inventory.php') ? 'bg-white border border-subtle text-dark fw-semibold shadow-xs' : 'border-0 bg-transparent text-muted fw-medium' ?> px-3 py-2 rounded-2" style="font-size: 0.8125rem;">
            <i class="bi bi-box-seam me-1"></i> Overview
        </a>
        <a href="/inventory/create" class="btn btn-sm <?= ($currentUri === '/inventory/create') ? 'bg-white border border-subtle text-dark fw-semibold shadow-xs' : 'border-0 bg-transparent text-muted fw-medium' ?> px-3 py-2 rounded-2" style="font-size: 0.8125rem;">
            <i class="bi bi-plus-lg me-1"></i> Add new product
        </a>
        <a href="/category" class="btn btn-sm <?= ($currentUri === '/category') ? 'bg-white border border-subtle text-dark fw-semibold shadow-xs' : 'border-0 bg-transparent text-muted fw-medium' ?> px-3 py-2 rounded-2" style="font-size: 0.8125rem;">
            <i class="bi bi-grid me-1"></i> Category
        </a>
    </div>
</div>