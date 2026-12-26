<!-- <?php
$color = $color ?? 'primary';
$subtitle = $subtitle ?? null;
$href = $href ?? null;
?>
<div class="col">
    <div class="card stat-card border-0 rounded-4 bg-white h-100 position-relative">
        <div class="card-body p-4 d-flex flex-column justify-content-between">
            <div class="d-flex align-items-start justify-content-between mb-3">
                <div>
                    <p class="text-secondary fw-medium mb-1" style="font-size: 0.8125rem; letter-spacing: 0.01em;">
                        <?php echo htmlspecialchars($title); ?>
                    </p>
                    <h3 class="fw-bold text-dark mb-0" style="font-size: 1.65rem; letter-spacing: -0.02em;">
                        <?php echo htmlspecialchars((string) $value); ?>
                    </h3>
                </div>
                <div class="stat-icon rounded-3 d-flex align-items-center justify-content-center bg-<?php echo htmlspecialchars($color); ?> bg-opacity-10 text-<?php echo htmlspecialchars($color); ?>">
                    <i class="bi <?php echo htmlspecialchars($icon); ?>"></i>
                </div>
            </div>

            <?php if ($subtitle): ?>
                <div class="pt-2 border-top border-light-subtle d-flex align-items-center justify-content-between">
                    <span class="text-muted" style="font-size: 0.75rem;">
                        <?php echo htmlspecialchars($subtitle); ?>
                    </span>
                    <?php if ($href): ?>
                        <a href="<?php echo htmlspecialchars($href); ?>" class="stretched-link text-decoration-none small fw-medium text-<?php echo htmlspecialchars($color); ?>">
                            View
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div> -->
