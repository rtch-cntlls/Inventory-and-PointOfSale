<?php
$cards = is_array($salesCards ?? null) ? $salesCards : [];
?>
<div class="row g-3 mb-4">
    <?php foreach ($cards as $card): ?>
        <?php
        $label      = (string) ($card['label'] ?? '');
        $icon       = (string) ($card['icon'] ?? 'bi-bar-chart');
        $iconClass  = (string) ($card['icon_class'] ?? 'bg-secondary-subtle text-dark');
        $value      = (string) ($card['value'] ?? '₱0.00');
        $exactValue = (string) ($card['exact_value'] ?? $value);
        $valueClass = (string) ($card['value_class'] ?? 'text-dark');
        $meta       = $card['meta'] ?? null;
        $metaHtml   = $card['meta_html'] ?? null;
        ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 rounded-3 bg-white h-100">
                <div class="card-body px-4 py-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="sales-kpi-label text-muted fw-medium">
                            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <span class="sales-kpi-icon rounded-2 <?php echo htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8'); ?>">
                            <i class="bi <?php echo htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>"></i>
                        </span>
                    </div>
                    <div class="sales-kpi-value fw-bold <?php echo htmlspecialchars($valueClass, ENT_QUOTES, 'UTF-8'); ?>"
                         data-bs-toggle="tooltip"
                         data-bs-placement="top"
                         data-bs-title="<?php echo htmlspecialchars($exactValue, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <?php if ($metaHtml !== null): ?>
                        <div class="sales-kpi-meta text-muted mt-1">
                            <?php echo $metaHtml; ?>
                        </div>
                    <?php elseif ($meta !== null): ?>
                        <div class="sales-kpi-meta text-muted mt-1">
                            <?php echo htmlspecialchars((string) $meta, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.bootstrap && bootstrap.Tooltip) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            bootstrap.Tooltip.getOrCreateInstance(el);
        });
    }
});
</script>
