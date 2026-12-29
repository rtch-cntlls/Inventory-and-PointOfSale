(function () {
    // Cache the filter form and required controls; exit safely if not on the inventory page.
    const form = document.getElementById('inventoryFilterForm');
    if (!form) {
        return;
    }

    const categoryInput = document.getElementById('categoryInput');
    const dateFromInput = document.getElementById('dateFromInput');
    const dateToInput   = document.getElementById('dateToInput');
    const searchInput   = form.querySelector('input[name="search"]');
    const dateDisplay   = document.getElementById('dateRangeDisplay');
    const rangeHint     = document.getElementById('rangeSelectionHint');
    const clearRangeBtn = document.getElementById('clearDateRangeBtn');

    const monthNames = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];

    // Parse a YYYY-MM-DD string into a local Date; return null when invalid or empty.
    function parseIsoDate(value) {
        if (!value || typeof value !== 'string') {
            return null;
        }
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value.trim());
        if (!match) {
            return null;
        }

        const year  = Number(match[1]);
        const month = Number(match[2]) - 1;
        const day   = Number(match[3]);
        const dt    = new Date(year, month, day);

        // Reject overflow dates such as 2026-02-31.
        if (dt.getFullYear() !== year || dt.getMonth() !== month || dt.getDate() !== day) {
            return null;
        }
        return dt;
    }

    // Format a Date instance into YYYY-MM-DD for hidden query inputs.
    function formatIsoDate(dateObj) {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    // Format an ISO date string for compact UI labels.
    function formatDisplayDate(iso) {
        const dt = parseIsoDate(iso);
        if (!dt) {
            return '';
        }
        return dt.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
    }

    // Normalize month cursors to the 1st of the month so setMonth() never skips months.
    function toMonthStart(dateObj) {
        const base = dateObj || new Date();
        return new Date(base.getFullYear(), base.getMonth(), 1);
    }

    const initialFrom = parseIsoDate(dateFromInput ? dateFromInput.value : '');
    const initialTo   = parseIsoDate(dateToInput ? dateToInput.value : '');

    let startMonthCursor = toMonthStart(initialFrom || initialTo);
    let endMonthCursor   = toMonthStart(initialTo || initialFrom);

    // Keep the trigger label and selection hint in sync with hidden date inputs.
    function syncRangeLabels() {
        const fromVal = dateFromInput ? dateFromInput.value.trim() : '';
        const toVal   = dateToInput ? dateToInput.value.trim() : '';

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

    // Render one calendar grid (start or end) with active and in-range day styling.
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

        const fromIso = dateFromInput ? dateFromInput.value.trim() : '';
        const toIso   = dateToInput ? dateToInput.value.trim() : '';
        const active  = kind === 'start' ? fromIso : toIso;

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
                    const inRange    = fromIso !== '' && toIso !== '' && iso >= fromIso && iso <= toIso;
                    const classes    = [
                        'range-day',
                        inRange ? 'is-in-range' : '',
                        isSelected ? 'is-selected' : ''
                    ].filter(Boolean).join(' ');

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

    // Re-render both month grids and update summary text.
    function renderAll() {
        renderGrid(startMonthCursor, 'startCalendarContainer', 'startMonthTitle', 'start');
        renderGrid(endMonthCursor, 'endCalendarContainer', 'endMonthTitle', 'end');
        syncRangeLabels();
    }

    // Delegate clicks inside the filter form for category selection, reset, navigation, days, and presets.
    form.addEventListener('click', function (event) {
        const resetBtn = event.target.closest('[data-category-reset]');
        if (resetBtn && categoryInput) {
            categoryInput.value = '';
            HTMLFormElement.prototype.submit.call(form);
            return;
        }

        const catBtn = event.target.closest('[data-category-select]');
        if (catBtn && categoryInput) {
            categoryInput.value = catBtn.dataset.categorySelect || '';
            HTMLFormElement.prototype.submit.call(form);
            return;
        }

        const navBtn = event.target.closest('[data-calendar-nav]');
        if (navBtn) {
            const delta  = Number(navBtn.dataset.calendarNav || 0);
            const target = navBtn.dataset.calendarType === 'end' ? endMonthCursor : startMonthCursor;
            target.setMonth(target.getMonth() + delta, 1);
            renderAll();
            return;
        }

        const dayBtn = event.target.closest('[data-range-date]');
        if (dayBtn && dateFromInput && dateToInput) {
            const kind = dayBtn.dataset.rangeKind;
            const iso  = dayBtn.dataset.rangeDate || '';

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
        if (presetBtn && dateFromInput && dateToInput) {
            const preset = presetBtn.dataset.preset;
            const now    = new Date();
            const endIso = formatIsoDate(now);
            let startDate;

            if (preset === 'month') {
                startDate = new Date(now.getFullYear(), now.getMonth(), 1);
            } else {
                const days = Math.max(1, Number(preset || 7));
                startDate = new Date(now.getFullYear(), now.getMonth(), now.getDate() - (days - 1));
            }

            dateFromInput.value = formatIsoDate(startDate);
            dateToInput.value   = endIso;
            startMonthCursor    = toMonthStart(startDate);
            endMonthCursor      = toMonthStart(now);
            renderAll();
        }
    });

    // Clear selected date bounds without submitting until the user applies.
    if (clearRangeBtn && dateFromInput && dateToInput) {
        clearRangeBtn.addEventListener('click', function () {
            dateFromInput.value = '';
            dateToInput.value   = '';
            startMonthCursor    = toMonthStart(new Date());
            endMonthCursor      = toMonthStart(new Date());
            renderAll();
        });
    }

    // Optional: clear active search smoothly when using native clear (X) on type="search".
    if (searchInput) {
        searchInput.addEventListener('search', function () {
            if (searchInput.value === '') {
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    }

    renderAll();
})();
