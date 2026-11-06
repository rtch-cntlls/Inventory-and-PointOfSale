<div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">

    <div class="col">
        <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
            <div class="card-body p-3.5">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-medium" style="font-size: 0.8125rem;">Total Products</span>
                    <div class="rounded-2 p-2 bg-light text-dark">
                        <i class="bi bi-box-seam" style="font-size: 0.95rem;"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <h3 class="fw-semibold text-dark mb-0 fs-4 tracking-tight"><?php echo number_format($totalProducts); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="col">
        <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
            <div class="card-body p-3.5">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-medium" style="font-size: 0.8125rem;">Total Revenue</span>
                    <div class="rounded-2 p-2 bg-light text-dark">
                        <i class="bi bi-wallet2" style="font-size: 0.95rem;"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <h3 class="fw-semibold text-dark mb-0 fs-4 tracking-tight">₱<?php echo number_format($totalRevenue, 2); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="col">
        <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
            <div class="card-body p-3.5">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-medium" style="font-size: 0.8125rem;">Total Debtors</span>
                    <div class="rounded-2 p-2 bg-light text-dark">
                        <i class="bi bi-credit-card" style="font-size: 0.95rem;"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <h3 class="fw-semibold text-dark mb-0 fs-4 tracking-tight"><?php echo number_format($totalDebtors); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="col">
        <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
            <div class="card-body p-3.5">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-medium" style="font-size: 0.8125rem;">Categories</span>
                    <div class="rounded-2 p-2 bg-light text-dark">
                        <i class="bi bi-grid" style="font-size: 0.95rem;"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <h3 class="fw-semibold text-dark mb-0 fs-4 tracking-tight"><?php echo number_format($totalCategories); ?></h3>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card border-0 shadow-sm rounded-3 mb-3 bg-white">
            <div class="card-header bg-white border-bottom-0 py-3 px-4 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="fw-semibold text-dark mb-0 fs-6">Recent Sales</h5>
                    <p class="text-muted small mb-0" style="font-size: 0.775rem;">Latest product transactions recorded</p>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                        <thead class="bg-light text-uppercase text-muted" style="font-size: 0.7rem; letter-spacing: 0.03em;">
                            <tr>
                                <th class="py-2.5 px-4 fw-semibold border-bottom">Product Name</th>
                                <th class="py-2.5 fw-semibold border-bottom">Price</th>
                                <th class="py-2.5 fw-semibold border-bottom">Qty</th>
                                <th class="py-2.5 px-4 fw-semibold border-bottom">Total Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentSales)): ?>
                                <?php foreach ($recentSales as $row): ?>
                                    <tr>
                                        <td class="px-4 fw-medium text-dark"><?php echo htmlspecialchars($row['Product_Sold']); ?></td>
                                        <td class="text-muted">₱<?php echo number_format($row['Selling_Price'], 2); ?></td>
                                        <td><span class="badge bg-light text-secondary border-0 px-2 py-1"><?php echo htmlspecialchars($row['Quantity_Sold']); ?></span></td>
                                        <td class="px-4 fw-semibold text-dark">₱<?php echo number_format($row['Total_Amount'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted small">No recent product sales recorded.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                    <div class="card-header bg-white border-bottom-0 py-3 px-4 d-flex justify-content-between align-items-center">
                        <h6 class="fw-semibold text-dark mb-0" style="font-size: 0.875rem;">Recent Products</h6>
                        <a href="/inventory" class="small text-decoration-none fw-medium text-primary">View all</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                                <thead class="bg-light text-uppercase text-muted" style="font-size: 0.675rem; letter-spacing: 0.03em;">
                                    <tr>
                                        <th class="py-2 px-3 fw-semibold border-bottom">Category</th>
                                        <th class="py-2 px-3 fw-semibold border-bottom">Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($recentProducts)): ?>
                                        <?php foreach ($recentProducts as $row): ?>
                                            <tr>
                                                <td class="px-3 fw-medium text-dark"><?php echo htmlspecialchars($row['Product_Category']); ?></td>
                                                <td class="px-3 text-muted">₱<?php echo number_format($row['Product_Price'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="2" class="text-center py-3 text-muted small">No recent products found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                    <div class="card-header bg-white border-bottom-0 py-3 px-4 d-flex justify-content-between align-items-center">
                        <h6 class="fw-semibold text-dark mb-0" style="font-size: 0.875rem;">Recent Debtors</h6>
                        <a href="/debt" class="small text-decoration-none fw-medium text-primary">View all</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                                <thead class="bg-light text-uppercase text-muted" style="font-size: 0.675rem; letter-spacing: 0.03em;">
                                    <tr>
                                        <th class="py-2 px-3 fw-semibold border-bottom">Customer Name</th>
                                        <th class="py-2 px-3 fw-semibold border-bottom">Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($recentDebtors)): ?>
                                        <?php foreach ($recentDebtors as $row): ?>
                                            <tr>
                                                <td class="px-3 fw-medium text-dark"><?php echo htmlspecialchars($row['Customer_Name']); ?></td>
                                                <td class="px-3 text-muted" style="font-size: 0.775rem;"><?php echo htmlspecialchars(date("m-d-Y", strtotime($row['Date']))); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="2" class="text-center py-3 text-muted small">No recent debtors found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 px-2 pt-1">
                <h5 class="fw-semibold text-dark mb-0 fs-6">Calendar</h5>
                <span class="badge bg-light text-secondary border-0 fw-medium px-2.5 py-1" style="font-size: 0.75rem;"><?php echo date("F Y"); ?></span>
            </div>
            <div class="calendar-container">
                <?php
                    function generate_calendar($month, $year) {
                        $first_day = strtotime("$year-$month-01");
                        $num_days = date('t', $first_day);
                        $start_day = date('w', $first_day);
                        $today = date('Y-m-d'); 
                        
                        echo "<table class='table table-borderless text-center mb-0 bg-white' style='font-size: 0.8125rem;'>";
                        echo "<thead class='text-muted' style='font-size: 0.7rem; letter-spacing: 0.02em;'><tr>
                                <th class='text-danger py-2'>SUN</th>
                                <th class='py-2'>MON</th>
                                <th class='py-2'>TUE</th>
                                <th class='py-2'>WED</th>
                                <th class='py-2'>THU</th>
                                <th class='py-2'>FRI</th>
                                <th class='text-primary py-2'>SAT</th>
                              </tr></thead><tbody>";
                      
                        $current_day = 1;
                        for ($i = 0; $i < 6; $i++) {
                            echo "<tr>";
                            for ($j = 0; $j < 7; $j++) {
                                if ($i == 0 && $j < $start_day) {        
                                    echo "<td class='text-muted opacity-25'></td>";
                                } elseif ($current_day <= $num_days) {
                                    $current_date = "$year-$month-" . str_pad($current_day, 2, '0', STR_PAD_LEFT);
                                    $isToday = ($current_date == $today);
                                    
                                    $class = $isToday ? "bg-dark text-white fw-semibold rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm" : "text-dark fw-normal"; 

                                    echo "<td class='py-1.5'><span style='width: 28px; height: 28px;' class='$class mx-auto'>" . $current_day . "</span></td>";
                                    $current_day++;
                                } else {
                                    echo "<td class='text-muted opacity-25'></td>";
                                }
                            }
                            echo "</tr>";
                            if ($current_day > $num_days) break;
                        }
                        echo "</tbody></table>";
                    }

                    $month = isset($_GET['month']) ? $_GET['month'] : date('m');
                    $year = isset($_GET['year']) ? $_GET['year'] : date('Y');
                    
                    generate_calendar($month, $year);
                ?>
            </div>
        </div>
    </div>
</div>