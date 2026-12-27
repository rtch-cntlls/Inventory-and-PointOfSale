<?php
$calMonth = isset($_GET['month']) ? max(1, min(12, (int) $_GET['month'])) : (int) date('m');
$calYear  = isset($_GET['year']) ? max(1970, min(9999, (int) $_GET['year'])) : (int) date('Y');
$calLabel = date('F Y', mktime(0, 0, 0, $calMonth, 1, $calYear));

$prevTs = mktime(0, 0, 0, $calMonth - 1, 1, $calYear);
$nextTs = mktime(0, 0, 0, $calMonth + 1, 1, $calYear);

$firstDay = mktime(0, 0, 0, $calMonth, 1, $calYear);
$numDays  = (int) date('t', $firstDay);
$startDay = (int) date('w', $firstDay);
$today    = date('Y-m-d');
$monthStr = str_pad((string) $calMonth, 2, '0', STR_PAD_LEFT);
$isCurrentMonth = ($calMonth === (int) date('m') && $calYear === (int) date('Y'));
?>
<div class="card widget-card border rounded-3 h-100 d-flex flex-column bg-white overflow-hidden">

    <div class="card-header widget-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="widget-icon rounded-3 d-flex align-items-center justify-content-center">
                <i class="bi bi-calendar-fill"></i>
            </div>
            <div>
                <h5 class="widget-title fw-semibold text-dark mb-0">
                    Calendar
                </h5>
                <span class="widget-subtitle text-muted">
                    <?php echo htmlspecialchars($calLabel); ?>
                </span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <?php if (!$isCurrentMonth): ?>
                <a href="?" class="btn btn-sm widget-action rounded-3 px-2 py-1 fw-medium">
                    Today
                </a>
            <?php endif; ?>
            <div class="btn-group btn-group-sm" role="group" aria-label="Month navigation">
                <a href="?month=<?php echo (int) date('n', $prevTs); ?>&year=<?php echo (int) date('Y', $prevTs); ?>"
                   class="btn btn-sm widget-action rounded-start-3 px-2"
                   title="Previous month">
                    <i class="bi bi-chevron-left"></i>
                </a>
                <a href="?month=<?php echo (int) date('n', $nextTs); ?>&year=<?php echo (int) date('Y', $nextTs); ?>"
                   class="btn btn-sm widget-action rounded-end-3 px-2"
                   title="Next month">
                    <i class="bi bi-chevron-right"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="card-body p-4 d-flex flex-column justify-content-between">
        <table class="table table-borderless text-center mb-0 calendar-grid">
            <thead>
                <tr>
                    <th class="calendar-weekend py-2">SUN</th>
                    <th class="py-2">MON</th>
                    <th class="py-2">TUE</th>
                    <th class="py-2">WED</th>
                    <th class="py-2">THU</th>
                    <th class="py-2">FRI</th>
                    <th class="calendar-weekend py-2">SAT</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $currentDay = 1;
                for ($week = 0; $week < 6; $week++):
                ?>
                    <tr>
                        <?php for ($dow = 0; $dow < 7; $dow++): ?>
                            <?php if ($week === 0 && $dow < $startDay): ?>
                                <td><span class="calendar-day is-muted"></span></td>
                            <?php elseif ($currentDay <= $numDays): ?>
                                <?php
                                $dayStr      = str_pad((string) $currentDay, 2, '0', STR_PAD_LEFT);
                                $currentDate = "{$calYear}-{$monthStr}-{$dayStr}";
                                $isToday     = ($currentDate === $today);
                                $isWeekend   = ($dow === 0 || $dow === 6);

                                $dayClasses = ['calendar-day', 'money-value'];
                                if ($isToday) {
                                    $dayClasses[] = 'is-today';
                                } elseif ($isWeekend) {
                                    $dayClasses[] = 'is-weekend';
                                }
                                ?>
                                <td>
                                    <span class="<?php echo implode(' ', $dayClasses); ?>">
                                        <?php echo $currentDay; ?>
                                    </span>
                                </td>
                                <?php $currentDay++; ?>
                            <?php else: ?>
                                <td><span class="calendar-day is-muted"></span></td>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </tr>
                    <?php if ($currentDay > $numDays) break; ?>
                <?php endfor; ?>
            </tbody>
        </table>

        <div class="calendar-footer mt-4 pt-3 d-flex align-items-center justify-content-between">
            <span class="calendar-legend d-inline-flex align-items-center gap-2 text-muted">
                <span class="calendar-dot"></span>
                Today: <?php echo htmlspecialchars(date('M d, Y')); ?>
            </span>
            <span class="calendar-meta text-muted">
                <?php echo $numDays; ?> days
            </span>
        </div>
    </div>
</div>
