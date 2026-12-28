<?php
$valueVsSales = is_array($valueVsSales ?? null) ? $valueVsSales : [];
$inventoryValue = (float) ($valueVsSales['inventory_value'] ?? ($inventoryValue ?? 0.0));
$totalSalesRevenue = (float) ($valueVsSales['total_sales_revenue'] ?? 0.0);
$combinedTotal = $inventoryValue + $totalSalesRevenue;

$inventoryPct = $combinedTotal > 0 ? round(($inventoryValue / $combinedTotal) * 100, 1) : 0.0;
$salesPct     = $combinedTotal > 0 ? round(($totalSalesRevenue / $combinedTotal) * 100, 1) : 0.0;

$piePayloadJson = json_encode([
    'inventory_value'     => $inventoryValue,
    'total_sales_revenue' => $totalSalesRevenue,
    'inventory_pct'       => $inventoryPct,
    'sales_pct'           => $salesPct,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<div class="card widget-card chart-sync-card border rounded-3 h-100 d-flex flex-column bg-white overflow-hidden" data-value-vs-sales-card>
    <div class="card-header widget-header bg-white border-bottom py-2 px-4 d-flex align-items-center justify-content-between gap-2 flex-shrink-0">
        <div>
            <h6 class="widget-title fw-semibold text-dark mb-0">
                Value vs. Sales
            </h6>
            <p class="widget-subtitle text-muted mb-0">
                On-hand stock value vs. fulfilled sales
            </p>
        </div>
        <span class="badge widget-count rounded-pill fw-medium tabular-nums">
            <?php echo number_format($salesPct, 1); ?>% sales
        </span>
    </div>

    <div class="card-body chart-sync-body p-3 px-4 d-flex flex-column justify-content-between gap-2">
        <div class="position-relative mx-auto flex-grow-1 w-100" style="min-height: 130px; max-width: 195px;">
            <canvas id="valueVsSalesPieChart" aria-label="Inventory value versus total sales chart"></canvas>
            <div class="position-absolute top-50 start-50 translate-middle text-center pe-none" style="line-height: 1.12;">
                <div class="text-uppercase text-muted fw-semibold" style="font-size: 0.6rem; letter-spacing: 0.06em;">
                    Sales Share
                </div>
                <div class="fw-bold text-dark tabular-nums" style="font-size: 1.15rem;">
                    <?php echo number_format($salesPct, 1); ?>%
                </div>
                <div class="text-muted tabular-nums" style="font-size: 0.66rem;">
                    ₱<?php echo number_format($combinedTotal, 0); ?>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column gap-1.5 small tabular-nums flex-shrink-0">
            <div class="px-2.5 py-1.5 rounded-3 border-0 bg-light-subtle d-flex align-items-center justify-content-between gap-2">
                <span class="d-inline-flex align-items-center gap-2 text-dark fw-medium">
                    <span class="rounded-circle d-inline-block" style="width:9px;height:9px;background:linear-gradient(180deg,#ee8f36,#e7721d);"></span>
                    Inventory Value
                </span>
                <span class="text-dark fw-semibold text-end">
                    ₱<?php echo number_format($inventoryValue, 2); ?>
                    <span class="text-muted fw-normal ms-1"><?php echo number_format($inventoryPct, 1); ?>%</span>
                </span>
            </div>

            <div class="px-2.5 py-1.5 rounded-3 border-0 bg-light-subtle d-flex align-items-center justify-content-between gap-2">
                <span class="d-inline-flex align-items-center gap-2 text-dark fw-medium">
                    <span class="rounded-circle d-inline-block" style="width:9px;height:9px;background:linear-gradient(180deg,#0686c6,#2e9dfe);"></span>
                    Total Sales
                </span>
                <span class="text-dark fw-semibold text-end">
                    ₱<?php echo number_format($totalSalesRevenue, 2); ?>
                    <span class="text-muted fw-normal ms-1"><?php echo number_format($salesPct, 1); ?>%</span>
                </span>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const payload = <?php echo $piePayloadJson ?: '{"inventory_value":0,"total_sales_revenue":0,"inventory_pct":0,"sales_pct":0}'; ?>;
    const canvas = document.getElementById('valueVsSalesPieChart');
    if (!canvas) return;

    let attempts = 0;

    function showFallback(message) {
        const box = canvas.parentElement;
        if (!box) return;
        let msg = box.querySelector('[data-pie-fallback]');
        if (!msg) {
            msg = document.createElement('div');
            msg.setAttribute('data-pie-fallback', '1');
            msg.className = 'text-muted small d-flex align-items-center justify-content-center h-100 text-center px-2';
            box.appendChild(msg);
        }
        msg.textContent = message;
    }

    function renderPie() {
        const invVal = Number(payload.inventory_value || 0);
        const salesVal = Number(payload.total_sales_revenue || 0);
        const sum = invVal + salesVal;

        const ctx = canvas.getContext('2d');
        const chartHeight = canvas.parentElement?.clientHeight || 160;

        const invGrad = ctx.createLinearGradient(0, 0, 0, chartHeight);
        invGrad.addColorStop(0, '#ee8f36');
        invGrad.addColorStop(1, '#e7721d');

        const salesGrad = ctx.createLinearGradient(0, 0, 0, chartHeight);
        salesGrad.addColorStop(0, '#0686c6');
        salesGrad.addColorStop(1, '#2e9dfe');

        const dataValues = sum > 0 ? [invVal, salesVal] : [1, 0];
        const colors = sum > 0 ? [invGrad, salesGrad] : ['#e2e8f0', '#e2e8f0'];

        if (typeof window.Chart.getChart === 'function') {
            const existing = window.Chart.getChart(canvas);
            if (existing) existing.destroy();
        }

        const box = canvas.parentElement;
        const fallback = box ? box.querySelector('[data-pie-fallback]') : null;
        if (fallback) fallback.remove();

        new window.Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Inventory Value', 'Total Sales'],
                datasets: [{
                    data: dataValues,
                    backgroundColor: colors,
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    hoverOffset: 6,
                    borderRadius: sum > 0 ? 6 : 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                rotation: -90,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#f8fafc',
                        bodyColor: '#e2e8f0',
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: true,
                        callbacks: {
                            label: (item) => {
                                if (sum <= 0) return ' No data yet (0.0%)';
                                const val = Number(item.parsed || 0);
                                const pct = ((val / sum) * 100).toFixed(1);
                                return ` ${item.label}: ₱${val.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} (${pct}%)`;
                            },
                        },
                    },
                },
            },
        });
    }

    function bootPie() {
        if (typeof window.Chart !== 'undefined') {
            renderPie();
            return;
        }

        attempts += 1;
        if (attempts <= 25) {
            setTimeout(bootPie, 120);
            return;
        }

        showFallback('Chart.js did not load. Check /scripts or CDN access in DevTools.');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootPie, { once: true });
    } else {
        bootPie();
    }
})();
</script>
