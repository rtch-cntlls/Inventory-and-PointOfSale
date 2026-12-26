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
?>
<div class="card stat-card border-0 rounded-4 p-3 bg-white h-100">
    <div class="d-flex justify-content-between align-items-center mb-3 px-2 pt-1">
        <div>
            <h5 class="fw-semibold text-dark mb-0 fs-6">Calendar</h5>
            <span class="text-muted" style="font-size: 0.75rem;"><?php echo htmlspecialchars($calLabel); ?></span>
        </div>
        <div class="btn-group btn-group-sm" role="group" aria-label="Month navigation">
            <a href="?month=<?php echo (int) date('n', $prevTs); ?>&year=<?php echo (int) date('Y', $prevTs); ?>"
               class="btn btn-light border rounded-start-pill px-2 text-secondary" title="Previous month">
                <i class="bi bi-chevron-left"></i>
            </a>
            <a href="?month=<?php echo (int) date('n', $nextTs); ?>&year=<?php echo (int) date('Y', $nextTs); ?>"
               class="btn btn-light border rounded-end-pill px-2 text-secondary" title="Next month">
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>
    </div>

    <div class="calendar-container">
        <table class="table table-borderless text-center mb-0 bg-white" style="font-size: 0.8125rem;">
            <thead class="text-muted" style="font-size: 0.7rem; letter-spacing: 0.02em;">
                <tr>
                    <th class="text-danger py-2">SUN</th>
                    <th class="py-2">MON</th>
                    <th class="py-2">TUE</th>
                    <th class="py-2">WED</th>
                    <th class="py-2">THU</th>
                    <th class="py-2">FRI</th>
                    <th class="text-primary py-2">SAT</th>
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
                                <td class="text-muted opacity-25"></td>
                            <?php elseif ($currentDay <= $numDays): ?>
                                <?php
                                $dayStr      = str_pad((string) $currentDay, 2, '0', STR_PAD_LEFT);
                                $currentDate = "{$calYear}-{$monthStr}-{$dayStr}";
                                $isToday     = ($currentDate === $today);
                                $cellClass   = $isToday
                                    ? 'bg-primary text-white fw-semibold rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm'
                                    : 'text-dark fw-normal d-inline-flex align-items-center justify-content-center';
                                ?>
                                <td class="py-1.5">
                                    <span style="width: 30px; height: 30px;" class="<?php echo $cellClass; ?> mx-auto">
                                        <?php echo $currentDay; ?>
                                    </span>
                                </td>
                                <?php $currentDay++; ?>
                            <?php else: ?>
                                <td class="text-muted opacity-25"></td>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </tr>
                    <?php if ($currentDay > $numDays) break; ?>
                <?php endfor; ?>
            </tbody>
        </table>
    </div>
</div>
