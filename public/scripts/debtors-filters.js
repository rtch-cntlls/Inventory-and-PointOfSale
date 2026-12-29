(function () {
    const monthNames = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];
    const shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const dayLabels = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];

    function pad(num) {
        return num < 10 ? '0' + num : String(num);
    }

    function toIso(dateObj) {
        return dateObj.getFullYear() + '-' + pad(dateObj.getMonth() + 1) + '-' + pad(dateObj.getDate());
    }

    function parseIso(str) {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(str || '').trim());
        if (!match) return null;
        const year = Number(match[1]);
        const month = Number(match[2]) - 1;
        const day = Number(match[3]);
        const dt = new Date(year, month, day);
        if (dt.getFullYear() !== year || dt.getMonth() !== month || dt.getDate() !== day) {
            return null;
        }
        return dt;
    }

    function formatDisplay(iso) {
        const dt = parseIso(iso);
        if (!dt) return 'Custom date';
        return shortMonths[dt.getMonth()] + ' ' + pad(dt.getDate()) + ', ' + dt.getFullYear();
    }

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('debtorsFilterForm');
        if (!form) return;

        const statusInput       = document.getElementById('debtorsStatusInput');
        const dateInput         = document.getElementById('debtorsDateInput');
        const dateDisplay       = document.getElementById('debtorsDateDisplay');
        const dateHint          = document.getElementById('debtorsDateHint');
        const monthTitle        = document.getElementById('debtorsMonthTitle');
        const calendarContainer = document.getElementById('debtorsCalendarContainer');
        const prevBtn           = document.getElementById('debtorsPrevMonth');
        const nextBtn           = document.getElementById('debtorsNextMonth');
        const clearBtn          = document.getElementById('debtorsClearDateBtn');

        let selectedIso = parseIso(dateInput ? dateInput.value : '') ? dateInput.value : '';
        const initialDt = parseIso(selectedIso) || new Date();
        let viewYear    = initialDt.getFullYear();
        let viewMonth   = initialDt.getMonth();

        function syncLabels() {
            const label = formatDisplay(selectedIso);
            if (dateDisplay) dateDisplay.textContent = label;
            if (dateHint) dateHint.textContent = selectedIso ? label : 'Select one date';
        }

        function renderCalendar() {
            if (!calendarContainer || !monthTitle) return;

            monthTitle.textContent = monthNames[viewMonth] + ' ' + viewYear;

            const firstDay = new Date(viewYear, viewMonth, 1).getDay();
            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            const todayIso = toIso(new Date());

            let html = '<div class="d-grid text-center small text-muted mb-1" style="grid-template-columns: repeat(7, 1fr);">';
            dayLabels.forEach(function (lbl) {
                html += '<div class="py-1 fw-medium">' + lbl + '</div>';
            });
            html += '</div>';

            html += '<div class="d-grid gap-1" style="grid-template-columns: repeat(7, 1fr);">';
            for (let i = 0; i < firstDay; i++) {
                html += '<div></div>';
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const iso = viewYear + '-' + pad(viewMonth + 1) + '-' + pad(day);
                const isSelected = (iso === selectedIso);
                const isToday = (iso === todayIso);

                let cls = 'btn btn-sm p-0 rounded-2 border-0 d-flex align-items-center justify-content-center ';
                if (isSelected) {
                    cls += 'btn-dark text-white fw-semibold';
                } else if (isToday) {
                    cls += 'bg-light text-dark fw-semibold border border-dark-subtle';
                } else {
                    cls += 'btn-light text-dark bg-transparent';
                }

                html += '<button type="button" class="' + cls + '" style="height: 32px; font-size: 0.8125rem;" data-debtors-day="' + iso + '">' + day + '</button>';
            }
            html += '</div>';

            calendarContainer.innerHTML = html;
        }

        if (calendarContainer) {
            calendarContainer.addEventListener('click', function (e) {
                const dayBtn = e.target.closest('[data-debtors-day]');
                if (!dayBtn) return;
                selectedIso = dayBtn.getAttribute('data-debtors-day') || '';
                if (dateInput) dateInput.value = selectedIso;
                syncLabels();
                renderCalendar();
            });
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                viewMonth -= 1;
                if (viewMonth < 0) {
                    viewMonth = 11;
                    viewYear -= 1;
                }
                renderCalendar();
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                viewMonth += 1;
                if (viewMonth > 11) {
                    viewMonth = 0;
                    viewYear += 1;
                }
                renderCalendar();
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                selectedIso = '';
                if (dateInput) dateInput.value = '';
                syncLabels();
                renderCalendar();
            });
        }

        form.querySelectorAll('[data-debtors-preset]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const preset = btn.getAttribute('data-debtors-preset');
                const dt = new Date();
                if (preset === 'yesterday') {
                    dt.setDate(dt.getDate() - 1);
                }
                selectedIso = toIso(dt);
                viewYear = dt.getFullYear();
                viewMonth = dt.getMonth();
                if (dateInput) dateInput.value = selectedIso;
                syncLabels();
                renderCalendar();
                form.submit();
            });
        });

        form.querySelectorAll('[data-debtors-filter="status"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const val = btn.getAttribute('data-value') ?? 'all';
                if (statusInput) {
                    statusInput.value = val;
                    form.submit();
                }
            });
        });

        syncLabels();
        renderCalendar();
    });
})();
