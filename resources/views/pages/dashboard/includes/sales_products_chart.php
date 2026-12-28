<?php
$chartSeries = is_array($chartSeries ?? null) ? $chartSeries : [];
$chartJson = json_encode($chartSeries, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<div class="card widget-card chart-sync-card border rounded-3 h-100 d-flex flex-column bg-white overflow-hidden" data-sales-products-chart-card>
    <div class="card-header widget-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2 flex-shrink-0">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h6 class="widget-title fw-semibold text-dark mb-0">
                    Sales vs. Products Added
                </h6>
                <span class="badge widget-count rounded-pill fw-medium tabular-nums" data-chart-window-badge>
                    7d
                </span>
            </div>
            <p class="widget-subtitle text-muted mb-0">
                Daily fulfilled sales revenue (left) compared against newly added products (right)
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-3 small tabular-nums">
            <span class="d-inline-flex align-items-center gap-2 text-dark fw-medium">
                <span class="rounded-circle d-inline-block" style="width:9px;height:9px;background:linear-gradient(180deg,#0686c6,#2e9dfe);"></span>
                Sales Revenue
            </span>
            <span class="d-inline-flex align-items-center gap-2 text-dark fw-medium">
                <span class="rounded-circle d-inline-block" style="width:9px;height:9px;background:linear-gradient(180deg,#ee8f36,#e7721d);"></span>
                Products Added
            </span>
        </div>
    </div>

    <div class="card-body chart-sync-body p-4 d-flex flex-column">
        <div class="position-relative flex-grow-1 w-100" style="min-height: 220px;">
            <canvas id="salesProductsBarChart" aria-label="Sales revenue and products added bar chart"></canvas>
        </div>
    </div>
</div>

<script>
(function () {
    const seriesByRange = <?php echo $chartJson ?: '{}'; ?>;
    const canvas = document.getElementById('salesProductsBarChart');
    if (!canvas) return;

    const COLOR_SALES_TOP = '#0686c6';
    const COLOR_SALES_BOTTOM = '#2e9dfe';
    const COLOR_PRODUCTS_TOP = '#ee8f36';
    const COLOR_PRODUCTS_BOTTOM = '#e7721d';

    let activeRange = 7;
    let chartInstance = null;
    let attempts = 0;

    function getDataset(days) {
        const key = String(days);
        const rows = Array.isArray(seriesByRange[key]) ? seriesByRange[key] : [];
        return {
            labels: rows.map((r) => r.label),
            sales: rows.map((r) => Number(r.sales_revenue || 0)),
            products: rows.map((r) => Number(r.products_added || 0)),
        };
    }

    function updateBadge(days) {
        const badge = document.querySelector('[data-chart-window-badge]');
        if (badge) {
            badge.textContent = `${days}d`;
        }
    }

    function showFallback(message) {
        const box = canvas.parentElement;
        if (!box) return;
        let msg = box.querySelector('[data-bar-fallback]');
        if (!msg) {
            msg = document.createElement('div');
            msg.setAttribute('data-bar-fallback', '1');
            msg.className = 'text-muted small d-flex align-items-center justify-content-center h-100 text-center px-2';
            box.appendChild(msg);
        }
        msg.textContent = message;
    }

    function buildBarGradients(ctx, height) {
        const salesGrad = ctx.createLinearGradient(0, 0, 0, height);
        salesGrad.addColorStop(0, COLOR_SALES_TOP);
        salesGrad.addColorStop(1, COLOR_SALES_BOTTOM);

        const productsGrad = ctx.createLinearGradient(0, 0, 0, height);
        productsGrad.addColorStop(0, COLOR_PRODUCTS_TOP);
        productsGrad.addColorStop(1, COLOR_PRODUCTS_BOTTOM);

        return { salesGrad, productsGrad };
    }

    function renderChart(days) {
        activeRange = days;
        updateBadge(days);

        const data = getDataset(days);
        const ctx = canvas.getContext('2d');
        const gradHeight = canvas.parentElement?.clientHeight || 290;
        const { salesGrad, productsGrad } = buildBarGradients(ctx, gradHeight);

        if (chartInstance) {
            chartInstance.data.labels = data.labels;
            chartInstance.data.datasets[0].data = data.sales;
            chartInstance.data.datasets[0].backgroundColor = salesGrad;
            chartInstance.data.datasets[1].data = data.products;
            chartInstance.data.datasets[1].backgroundColor = productsGrad;
            chartInstance.update();
            return;
        }

        if (typeof window.Chart.getChart === 'function') {
            const existing = window.Chart.getChart(canvas);
            if (existing) existing.destroy();
        }

        const box = canvas.parentElement;
        const fallback = box ? box.querySelector('[data-bar-fallback]') : null;
        if (fallback) fallback.remove();

        chartInstance = new window.Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Sales Revenue (₱)',
                        data: data.sales,
                        yAxisID: 'ySales',
                        backgroundColor: salesGrad,
                        hoverBackgroundColor: COLOR_SALES_TOP,
                        borderRadius: { topLeft: 6, topRight: 6 },
                        borderSkipped: 'bottom',
                        maxBarThickness: 26,
                    },
                    {
                        label: 'Products Added',
                        data: data.products,
                        yAxisID: 'yProducts',
                        backgroundColor: productsGrad,
                        hoverBackgroundColor: COLOR_PRODUCTS_TOP,
                        borderRadius: { topLeft: 6, topRight: 6 },
                        borderSkipped: 'bottom',
                        maxBarThickness: 26,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#f8fafc',
                        bodyColor: '#e2e8f0',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (item) => {
                                if (item.dataset.yAxisID === 'ySales') {
                                    const val = Number(item.parsed.y || 0);
                                    return ` Sales: ₱${val.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
                                }
                                return ` Products Added: ${Number(item.parsed.y || 0).toLocaleString()}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: '#64748b', font: { size: 11 } },
                    },
                    ySales: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: 'rgba(148, 163, 184, 0.16)' },
                        ticks: {
                            color: COLOR_SALES_BOTTOM,
                            font: { size: 11 },
                            callback: (v) => '₱' + Number(v).toLocaleString(),
                        },
                    },
                    yProducts: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        border: { display: false },
                        grid: { drawOnChartArea: false },
                        ticks: {
                            color: COLOR_PRODUCTS_BOTTOM,
                            precision: 0,
                            font: { size: 11 },
                        },
                    },
                },
            },
        });
    }

    function boot() {
        if (typeof window.Chart !== 'undefined') {
            renderChart(activeRange);

            document.querySelectorAll('[data-global-kpi-filter] [data-range]').forEach((btn) => {
                if (btn.dataset.chartBound === '1') return;
                btn.dataset.chartBound = '1';
                btn.addEventListener('click', () => {
                    const days = parseInt(btn.getAttribute('data-range') || '7', 10);
                    if ([7, 15, 30].includes(days)) {
                        renderChart(days);
                    }
                });
            });
            return;
        }

        attempts += 1;
        if (attempts <= 25) {
            setTimeout(boot, 120);
            return;
        }

        showFallback('Chart.js did not load. Check /scripts or CDN access in DevTools.');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
})();
</script>
