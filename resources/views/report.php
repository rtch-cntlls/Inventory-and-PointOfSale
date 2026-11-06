<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/sales.css?v=<?php echo time(); ?>">
    <title>Sales Overview</title>
</head>
<body>
    <?php 
        include "../include/navbar.php";
        include "../config/database.php";
        include "../include/salenav.php";

        $filter = isset($_GET['filter']) ? $_GET['filter'] : 'daily';
        switch ($filter) {
            case 'weekly':
                $revenue = "<i class='fas fa-coins'></i> Weekly Revenue";
                $query_revenue = "SELECT SUM(Selling_Price * Quantity_Sold) AS total_revenue 
                                  FROM sales 
                                  WHERE YEARWEEK(Date, 1) = YEARWEEK(CURDATE(), 1)";
                $sold = "<i class='fas fa-shopping-bag'></i> Weekly Products Sold";
                $query_sold = "SELECT SUM(Quantity_Sold) AS total_products_sold 
                               FROM sales 
                               WHERE YEARWEEK(Date, 1) = YEARWEEK(CURDATE(), 1)";
                $profit = "<i class='fas fa-chart-line'></i> Weekly Profit";
                $query_profit = "SELECT SUM((Selling_Price - Cost_Price) * Quantity_Sold) AS total_profit 
                                 FROM sales 
                                 WHERE YEARWEEK(Date, 1) = YEARWEEK(CURDATE(), 1)";
                break;
        
            case 'monthly':
                $revenue = "<i class='fas fa-coins'></i> Monthly Revenue";
                $query_revenue = "SELECT SUM(Selling_Price * Quantity_Sold) AS total_revenue 
                                  FROM sales 
                                  WHERE MONTH(Date) = MONTH(CURDATE()) AND YEAR(Date) = YEAR(CURDATE())";
                $sold = "<i class='fas fa-shopping-bag'></i> Monthly Products Sold";
                $query_sold = "SELECT SUM(Quantity_Sold) AS total_products_sold 
                               FROM sales 
                               WHERE MONTH(Date) = MONTH(CURDATE()) AND YEAR(Date) = YEAR(CURDATE())";
                $profit = "<i class='fas fa-chart-line'></i> Monthly Profit";
                $query_profit = "SELECT SUM((Selling_Price - Cost_Price) * Quantity_Sold) AS total_profit 
                                 FROM sales 
                                 WHERE MONTH(Date) = MONTH(CURDATE()) AND YEAR(Date) = YEAR(CURDATE())";
                break;
        
            case 'daily':
            default:
                $revenue = "<i class='fas fa-coins'></i> Today Revenue";
                $query_revenue = "SELECT SUM(Selling_Price * Quantity_Sold) AS total_revenue 
                                  FROM sales 
                                  WHERE DATE(Date) = CURDATE()";
                $sold = "<i class='fas fa-shopping-bag'></i> Today Products Sold";
                $query_sold = "SELECT SUM(Quantity_Sold) AS total_products_sold 
                               FROM sales 
                               WHERE DATE(Date) = CURDATE()";
                $profit = "<i class='fas fa-chart-line'></i> Today Profit";
                $query_profit = "SELECT SUM((Selling_Price - Cost_Price) * Quantity_Sold) AS total_profit 
                                 FROM sales 
                                 WHERE DATE(Date) = CURDATE()";
                break;
        }
        
        $result_revenue = $connection->query($query_revenue);
        $result_sold = $connection->query($query_sold);
        $result_profit = $connection->query($query_profit);
        

        $row_revenue = $result_revenue->fetch_assoc();
        $row_sold = $result_sold->fetch_assoc();
        $row_profit = $result_profit->fetch_assoc();
        
        $total_revenue = $row_revenue['total_revenue'] ?? 0;
        $total_sold = $row_sold['total_products_sold'] ?? 0;
        $total_profit = $row_profit['total_profit'] ?? 0;
    ?>
    <div class="container">
        <div class="overview">
            <div class="filter">
                <form method="GET" action="">
                    <select id="revenue-filter" name="filter" onchange="this.form.submit()">
                        <option value="daily" <?= $filter == 'daily' ? 'selected' : '' ?>>Today</option>
                        <option value="weekly" <?= $filter == 'weekly' ? 'selected' : '' ?>>Weekly</option>
                        <option value="monthly" <?= $filter == 'monthly' ? 'selected' : '' ?>>Monthly</option>
                    </select>
                </form>
            </div>
            <div class="card-container">
                <div class="card" style="color: #2d334a;">
                    <h3><?= $revenue ?></h3>
                    <p>₱ <?= number_format($total_revenue, 2) ?></p>
                </div>
                <div class="card" style=" color: #2d334a;">
                    <h3><?= $profit ?></h3>
                    <p>₱ <?=  number_format($total_profit, 2) ?></p>
                </div>
                <div class="card" style=" color: #2d334a;">
                    <h3><?= $sold ?></h3>
                    <p><?= $total_sold ?></p>
                </div>
            </div><hr>
            <div class="chart">
                <?php include "../chart/growthChart.php"; ?>
            </div><hr>
        </div>
    </div>
</body>
</html>