(function () {
    const form = document.getElementById('inventoryFilterForm');
    if (!form) {
        return;
    }

    const categoryInput   = document.getElementById('categoryInput');
    const dateFromInput   = document.getElementById('dateFromInput');
    const dateToInput     = document.getElementById('dateToInput');
    const dateDisplay     = document.getElementById('dateRangeDisplay');
    const rangeHint       = document.getElementById('rangeSelectionHint');
    const clearRangeBtn   = document.getElementById('clearDateRangeBtn');

    const monthNames = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];

    function parseIsoDate(value) {
        if (!value) {
            return new Date();
        }
        const parts = value.split('-').map(Number);
        if (parts.length !== 3 || parts.some(Number.isNaN)) {
            return new Date();
        }
        return new Date(parts[0], parts[1] - 1, parts[2]);
    }

    function formatIsoDate(dateObj) {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function formatDisplayDate(iso) {
        if (!iso) {
            return '';
        }
        const d = parseIsoDate(iso);
        return d.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
    }

    let startMonthCursor = parseIsoDate(dateFromInput.value);
    let endMonthCursor   = parseIsoDate(dateToInput.value || dateFromInput.value);

    function syncRangeLabels() {
        const fromVal = dateFromInput.value;
        const toVal   = dateToInput.value;

        if (dateDisplay) {
            if (fromVal || toVal) {
                dateDisplay.textContent = `${formatDisplayDate(fromVal) || 'Start'} - ${formatDisplayDate(toVal) || 'End'}`;
            } else {
                dateDisplay.textContent = 'Date range';
            }
        }

        if (rangeHint) {
            if (fromVal && toVal) {
                rangeHint.textContent = `${formatDisplayDate(fromVal)} -> ${formatDisplayDate(toVal)}`;
            } else if (fromVal) {
                rangeHint.textContent = `From ${formatDisplayDate(fromVal)} (pick end)`;
            } else {
                rangeHint.textContent = 'Select start and end';
            }
        }
    }

    function renderGrid(cursor, containerId, titleId, kind) {
        const container = document.getElementById(containerId);
        const titleEl   = document.getElementById(titleId);
        if (!container || !titleEl) {
            return;
        }

        const year     = cursor.getFullYear();
        const month    = cursor.getMonth();
        const firstDay = new Date(year, month, 1).getDay();
        const numDays  = new Date(year, month + 1, 0).getDate();
        const active   = kind === 'start' ? dateFromInput.value : dateToInput.value;

        titleEl.textContent = `${monthNames[month]} ${year}`;

        let html = '<table class="table table-borderless text-center mb-0 range-table">';
        html += '<thead><tr><th class="is-weekend">Su</th><th>Mo</th><th>Tu</th><th>We</th><th>Th</th><th>Fr</th><th class="is-weekend">Sa</th></tr></thead><tbody>';

        let day = 1;
        for (let week = 0; week < 6; week++) {
            html += '<tr>';
            for (let dow = 0; dow < 7; dow++) {
                if (week === 0 && dow < firstDay) {
                    html += '<td></td>';
                } else if (day <= numDays) {
                    const iso        = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                    const isSelected = iso === active;
                    const classes    = ['range-day', isSelected ? 'is-selected' : ''].join(' ').trim();
                    html += `<td><button type="button" class="${classes}" data-range-kind="${kind}" data-range-date="${iso}">${day}</button></td>`;
                    day++;
                } else {
                    html += '<td></td>';
                }
            }
            html += '</tr>';
            if (day > numDays) {
                break;
            }
        }

        html += '</tbody></table>';
        container.innerHTML = html;
    }

    function renderAll() {
        renderGrid(startMonthCursor, 'startCalendarContainer', 'startMonthTitle', 'start');
        renderGrid(endMonthCursor, 'endCalendarContainer', 'endMonthTitle', 'end');
        syncRangeLabels();
    }

    form.addEventListener('click', function (event) {
        const catBtn = event.target.closest('[data-category-select]');
        if (catBtn) {
            categoryInput.value = catBtn.dataset.categorySelect || '';
            form.submit();
            return;
        }

        const navBtn = event.target.closest('[data-calendar-nav]');
        if (navBtn) {
            const delta  = Number(navBtn.dataset.calendarNav || 0);
            const target = navBtn.dataset.calendarType === 'end' ? endMonthCursor : startMonthCursor;
            target.setMonth(target.getMonth() + delta);
            renderAll();
            return;
        }

        const dayBtn = event.target.closest('[data-range-date]');
        if (dayBtn) {
            const kind = dayBtn.dataset.rangeKind;
            const iso  = dayBtn.dataset.rangeDate;
            if (kind === 'start') {
                dateFromInput.value = iso;
                if (dateToInput.value && dateToInput.value < iso) {
                    dateToInput.value = iso;
                }
            } else {
                dateToInput.value = iso;
                if (dateFromInput.value && dateFromInput.value > iso) {
                    dateFromInput.value = iso;
                }
            }
            renderAll();
            return;
        }

        const presetBtn = event.target.closest('[data-preset]');
        if (presetBtn) {
            const preset = presetBtn.dataset.preset;
            const now    = new Date();
            const endIso = formatIsoDate(now);
            let startDate;

            if (preset === 'month') {
                startDate = new Date(now.getFullYear(), now.getMonth(), 1);
            } else {
                const days = Number(preset || 7);
                startDate = new Date(now.getFullYear(), now.getMonth(), now.getDate() - (days - 1));
            }

            dateFromInput.value = formatIsoDate(startDate);
            dateToInput.value   = endIso;
            startMonthCursor    = new Date(startDate.getFullYear(), startDate.getMonth(), 1);
            endMonthCursor      = new Date(now.getFullYear(), now.getMonth(), 1);
            renderAll();
        }
    });

    if (clearRangeBtn) {
        clearRangeBtn.addEventListener('click', function () {
            dateFromInput.value = '';
            dateToInput.value   = '';
            startMonthCursor    = new Date();
            endMonthCursor      = new Date();
            renderAll();
        });
    }

    renderAll();
})();
