<div class="mb-4">
    <form method="GET" action="" id="filterForm" class="d-flex align-items-center gap-2 flex-wrap">
        <input type="hidden" name="category" id="categoryInput" value="<?= htmlspecialchars($selectedCategory ?? '') ?>">

        <div class="dropdown">
            <button class="btn btn-white border border-subtle text-secondary px-3 py-2 rounded-2 shadow-none d-flex align-items-center justify-content-center position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Filter by Category" style="height: 38px;">
               <i class="bi bi-filter text-dark fs-5"></i>
                <?php if (!empty($selectedCategory)): ?>
                    <span class="position-absolute top-0 start-100 translate-middle p-1 bg-primary border border-light rounded-circle" style="width: 8px; height: 8px;"></span>
                <?php endif; ?>
            </button>
            
            <div class="dropdown-menu shadow-sm border border-subtle rounded-3 p-2" style="min-width: 220px; max-height: 280px; overflow-y: auto;" onclick="event.stopPropagation();">
                <div class="px-2 py-1 mb-1 d-flex align-items-center justify-content-between border-bottom border-subtle">
                    <span class="text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 0.05em;">Categories</span>
                    <?php if (!empty($selectedCategory)): ?>
                        <a href="#" onclick="selectCategory('')" class="text-danger text-decoration-none fw-medium" style="font-size: 0.7rem;">Reset</a>
                    <?php endif; ?>
                </div>

                <div class="d-flex flex-column gap-1">
                    <a class="dropdown-item py-1 px-2 rounded-2 small d-flex align-items-center justify-content-between <?= empty($selectedCategory) ? 'fw-semibold text-primary bg-light' : 'text-dark' ?>" href="#" onclick="selectCategory('')">
                        <span>All Categories</span>
                        <?php if (empty($selectedCategory)): ?>
                            <i class="bi bi-check2 text-primary fs-6"></i>
                        <?php endif; ?>
                    </a>
                    
                    <?php foreach ($categories as $cat): ?>
                        <?php $isActive = (($selectedCategory ?? '') == $cat['Category_Name']); ?>
                        <a class="dropdown-item py-1 px-2 rounded-2 small d-flex align-items-center justify-content-between <?= $isActive ? 'fw-semibold text-primary bg-light' : 'text-dark' ?>" href="#" onclick="selectCategory('<?= htmlspecialchars($cat['Category_Name'], ENT_QUOTES) ?>')">
                            <span class="text-truncate" style="max-width: 160px;"><?= htmlspecialchars($cat['Category_Name']) ?></span>
                            <?php if ($isActive): ?>
                                <i class="bi bi-check2 text-primary fs-6"></i>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="flex-grow-1" style="max-width: 800px;">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 border-subtle text-muted ps-3"><i class="bi bi-search"></i></span>
                <input type="search" name="search" class="form-control form-control-sm bg-white border-start-0 border-subtle ps-0 shadow-none" placeholder="Search by name or SKU..." value="<?= htmlspecialchars($search ?? '') ?>" autofocus>
            </div>
        </div>

        <div class="dropdown">
            <button class="btn btn-white border border-subtle text-secondary px-3 py-2 rounded-2 shadow-none d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" style="height: 38px; font-size: 0.875rem;">
                <i class="bi bi-calendar2-fill text-dark"></i>
                <span class="text-dark fw-medium" id="dateRangeDisplay">
                    <?php if (!empty($dateFrom) || !empty($dateTo)): ?>
                        <?= !empty($dateFrom) ? date("M d, Y", strtotime($dateFrom)) : 'Start' ?> – <?= !empty($dateTo) ? date("M d, Y", strtotime($dateTo)) : 'End' ?>
                    <?php else: ?>
                        Select Date Range
                    <?php endif; ?>
                </span>
                <i class="bi bi-chevron-down text-muted" style="font-size: 0.75rem;"></i>
            </button>

            <div class="dropdown-menu dropdown-menu-end shadow-lg border border-subtle rounded-3 p-3" style="width: 600px;" onclick="event.stopPropagation();">
                <div class="row g-3">
                    <input type="hidden" name="date_from" id="dateFromInput" value="<?= htmlspecialchars($dateFrom ?? '') ?>">
                    <input type="hidden" name="date_to" id="dateToInput" value="<?= htmlspecialchars($dateTo ?? '') ?>">

                    <div class="col-md-6 border-end border-subtle pe-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-dark fs-7" id="startMonthTitle">Start Date</span>
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-light border border-subtle py-0 px-1 text-dark" style="font-size: 0.7rem;" onclick="changeMonth(-1, 'start')"><i class="bi bi-chevron-left"></i></button>
                                <button type="button" class="btn btn-sm btn-light border border-subtle py-0 px-1 text-dark" style="font-size: 0.7rem;" onclick="changeMonth(1, 'start')"><i class="bi bi-chevron-right"></i></button>
                            </div>
                        </div>
                        <div class="table-responsive" id="startCalendarContainer">
                        </div>
                    </div>

                    <div class="col-md-6 ps-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-dark fs-7" id="endMonthTitle">End Date</span>
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-light border border-subtle py-0 px-1 text-dark" style="font-size: 0.7rem;" onclick="changeMonth(-1, 'end')"><i class="bi bi-chevron-left"></i></button>
                                <button type="button" class="btn btn-sm btn-light border border-subtle py-0 px-1 text-dark" style="font-size: 0.7rem;" onclick="changeMonth(1, 'end')"><i class="bi bi-chevron-right"></i></button>
                            </div>
                        </div>
                        <div class="table-responsive" id="endCalendarContainer">
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 border-top pt-3 mt-3">
                    <a href="/inventory" class="btn btn-light border border-subtle btn-sm w-50 fw-medium text-dark py-1.5 text-center text-decoration-none" style="font-size: 0.8125rem;">Clear</a>
                    <button type="submit" class="btn btn-dark btn-sm w-50 fw-medium shadow-xs py-1.5" style="font-size: 0.8125rem;">Apply Range</button>
                </div>
            </div>
        </div>

        <div class="ms-auto">
            <div class="dropdown" onclick="event.stopPropagation();">
                <button class="btn btn-white border border-subtle text-secondary px-3 py-2 rounded-2 shadow-none" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Export Options" style="height: 38px;">
                    <i class="bi bi-three-dots-vertical"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 py-2">
                    <li><h6 class="dropdown-header text-uppercase fs-8 fw-bold">Export Data</h6></li>
                    <li><a class="dropdown-item py-1 small text-dark" href="/inventory/export?type=csv"><i class="bi bi-file-earmark-excel me-2 text-success"></i> Export as CSV</a></li>
                    <li><a class="dropdown-item py-1 small text-dark" href="/inventory/export?type=pdf"><i class="bi bi-file-earmark-pdf me-2 text-danger"></i> Export as PDF</a></li>
                </ul>
            </div>
        </div>

    </form>
</div>

<script>
    let currentStartDate = document.getElementById('dateFromInput').value ? new Date(document.getElementById('dateFromInput').value) : new Date();
    let currentEndDate = document.getElementById('dateToInput').value ? new Date(document.getElementById('dateToInput').value) : new Date();

    function renderCalendars() {
        renderCalendarGrid(currentStartDate, 'startCalendarContainer', 'startMonthTitle', 'start');
        renderCalendarGrid(currentEndDate, 'endCalendarContainer', 'endMonthTitle', 'end');
    }

    function renderCalendarGrid(dateObj, containerId, titleId, type) {
        let year = dateObj.getFullYear();
        let month = dateObj.getMonth();
        
        const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
        document.getElementById(titleId).innerText = monthNames[month] + " " + year;

        let firstDay = new Date(year, month, 1).getDay();
        let numDays = new Date(year, month + 1, 0).getDate();

        let html = "<table class='table table-borderless text-center mb-0' style='font-size: 0.75rem;'>";
        html += "<thead class='text-muted' style='font-size: 0.6rem;'><tr><th class='text-danger py-1'>Su</th><th>Mo</th><th>Tu</th><th>We</th><th>Th</th><th>Fr</th><th class='text-primary py-1'>Sa</th></tr></thead><tbody>";

        let dayCount = 1;
        for (let i = 0; i < 6; i++) {
            html += "<tr>";
            for (let j = 0; j < 7; j++) {
                if (i === 0 && j < firstDay) {
                    html += "<td></td>";
                } else if (dayCount <= numDays) {
                    let formattedMonth = String(month + 1).padStart(2, '0');
                    let formattedDay = String(dayCount).padStart(2, '0');
                    let dateString = `${year}-${formattedMonth}-${formattedDay}`;

                    let activeVal = type === 'start' ? document.getElementById('dateFromInput').value : document.getElementById('dateToInput').value;
                    let isSelected = (dateString === activeVal);
                    let btnClass = isSelected ? "bg-dark text-white fw-bold shadow-xs" : "text-dark bg-light hover-bg-subtle";

                    html += `<td class='p-0.5'><button type='button' class='btn btn-sm w-100 p-0 rounded-2 ${type}-date-btn ${btnClass}' data-date='${dateString}' style='height: 26px; font-size: 0.7rem;' onclick='set${type === 'start' ? 'Start' : 'End'}Date(\"${dateString}\")'>${dayCount}</button></td>`;
                    dayCount++;
                } else {
                    html += "<td></td>";
                }
            }
            html += "</tr>";
            if (dayCount > numDays) break;
        }
        html += "</tbody></table>";
        document.getElementById(containerId).innerHTML = html;
    }

    function changeMonth(direction, type) {
        if (type === 'start') {
            currentStartDate.setMonth(currentStartDate.getMonth() + direction);
        } else {
            currentEndDate.setMonth(currentEndDate.getMonth() + direction);
        }
        renderCalendars();
    }

    function selectCategory(categoryName) {
        event.preventDefault();
        document.getElementById('categoryInput').value = categoryName;
        document.getElementById('filterForm').submit();
    }

    function setStartDate(dateStr) {
        document.getElementById('dateFromInput').value = dateStr;
        renderCalendars();
    }

    function setEndDate(dateStr) {
        document.getElementById('dateToInput').value = dateStr;
        renderCalendars();
    }

    document.addEventListener("DOMContentLoaded", function() {
        renderCalendars();
    });
</script>

<style>
    .hover-bg-subtle:hover {
        background-color: #e4e4e7 !important;
    }
</style>