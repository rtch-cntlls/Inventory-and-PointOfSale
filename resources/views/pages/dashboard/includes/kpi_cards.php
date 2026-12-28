<div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">
    <?php foreach ($statCards ?? [] as $card): ?>
        <?php
        $title      = (string) ($card['title'] ?? '');
        $value      = (string) ($card['value'] ?? '0');
        $exactValue = (string) ($card['exact_value'] ?? $value);
        $icon       = (string) ($card['icon'] ?? 'bi-bar-chart');
        $color      = (string) ($card['color'] ?? 'primary');
        $subtitle   = $card['subtitle'] ?? null;
        $growth     = $card['growth'] ?? [];

        $defaultEntry = $growth[7] ?? ['label' => '0.0%', 'direction' => 'flat'];
        $defaultDir   = $defaultEntry['direction'] ?? 'flat';
        $defaultIcon  = $defaultDir === 'up'
            ? 'bi-arrow-up-right'
            : ($defaultDir === 'down' ? 'bi-arrow-down-right' : 'bi-dash');
        ?>
        <div class="col">
            <div
                class="card rounded-4 border-0 bg-white h-100"
                data-growth="<?php echo htmlspecialchars(json_encode($growth), ENT_QUOTES, 'UTF-8'); ?>"
            >
                <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div>
                            <p class="kpi-label text-muted fw-medium mb-1">
                                <?php echo htmlspecialchars($title); ?>
                            </p>
                            <h3 class="kpi-value fw-bold text-dark mb-0 money-value position-relative"
                                style="z-index: 2;"
                                data-bs-toggle="tooltip"
                                data-bs-placement="top"
                                data-bs-title="<?php echo htmlspecialchars($exactValue, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($value); ?>
                            </h3>
                        </div>
                        <div class="kpi-icon rounded-3 d-flex align-items-center justify-content-center bg-<?php echo htmlspecialchars($color); ?> bg-opacity-10 text-<?php echo htmlspecialchars($color); ?>">
                            <i class="bi <?php echo htmlspecialchars($icon); ?>"></i>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <span class="kpi-subtitle text-muted" data-kpi-period>vs prior 7d</span>
                        <span class="kpi-trend is-<?php echo htmlspecialchars($defaultDir); ?> money-value" data-kpi-trend>
                            <i class="bi <?php echo $defaultIcon; ?>" data-kpi-trend-icon></i>
                            <span data-kpi-trend-label><?php echo htmlspecialchars((string) ($defaultEntry['label'] ?? '0.0%')); ?></span>
                        </span>
                    </div>

                    <?php if ($subtitle): ?>
                        <div class="kpi-footer pt-2 d-flex align-items-center justify-content-between">
                            <span class="kpi-subtitle text-muted">
                                <?php echo htmlspecialchars((string) $subtitle); ?>
                            </span>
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
