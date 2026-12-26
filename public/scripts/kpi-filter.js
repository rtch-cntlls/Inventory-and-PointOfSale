(function () {
    if (window.kpiGlobalFilterBound) {
        return;
    }
    window.kpiGlobalFilterBound = true;

    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-global-kpi-filter] .kpi-range-btn');
        if (!button) {
            return;
        }

        const range = button.dataset.range || '7';
        const group = button.closest('[data-global-kpi-filter]');

        group.querySelectorAll('.kpi-range-btn').forEach(function (btn) {
            btn.classList.remove('is-active');
        });
        button.classList.add('is-active');

        const summaryEl = document.querySelector('[data-kpi-summary]');
        if (summaryEl) {
            summaryEl.textContent = 'Comparing the last ' + range + ' days against the previous ' + range + '-day window.';
        }

        document.querySelectorAll('.kpi-card[data-growth]').forEach(function (card) {
            let growth = {};
            try {
                growth = JSON.parse(card.dataset.growth || '{}');
            } catch (e) {
                growth = {};
            }

            const entry     = growth[range] || { label: '0.0%', direction: 'flat' };
            const direction = entry.direction || 'flat';
            const label     = entry.label || '0.0%';

            const periodEl = card.querySelector('[data-kpi-period]');
            const trendEl  = card.querySelector('[data-kpi-trend]');
            const iconEl   = card.querySelector('[data-kpi-trend-icon]');
            const labelEl  = card.querySelector('[data-kpi-trend-label]');

            if (periodEl) {
                periodEl.textContent = 'vs prior ' + range + 'd';
            }
            if (trendEl) {
                trendEl.classList.remove('is-up', 'is-down', 'is-flat');
                trendEl.classList.add('is-' + direction);
            }
            if (iconEl) {
                iconEl.className = 'bi ' + (
                    direction === 'up'
                        ? 'bi-arrow-up-right'
                        : (direction === 'down' ? 'bi-arrow-down-right' : 'bi-dash')
                );
            }
            if (labelEl) {
                labelEl.textContent = label;
            }
        });
    });
})();
