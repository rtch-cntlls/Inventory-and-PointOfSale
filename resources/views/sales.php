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
    ?>
    <div class="container">
        <div class="overview">
            <div class="card-container">
                <div class="card" >
                    <div style="display:flex;align-items:center;gap:10px;">
                        <i class="fas fa-coins" style="font-size:30px;"></i>
                        <h3>Total Revenue</h3>
                    </div>
                    <?php 
                        $sql = "SELECT SUM(Selling_Price * Quantity_Sold) AS total FROM sales";
                        $sql1 = "SELECT SUM(Product_Price * Product_Stock) AS total_earnings FROM product";

                        $result = $connection->query($sql);
                        $result1 = $connection->query($sql1);

                        $revenue = 0;
                        $earnings = 0;

                        if ($result && $row = $result->fetch_assoc()) {
                            $revenue = $row['total'] ?? 0;
                        }

                        if ($result1 && $row1 = $result1->fetch_assoc()) {
                            $earnings = $row1['total_earnings'] ?? 0;
                        }
                        $percentage = $earnings > 0 ? ($revenue / $earnings) * 100 : 0;
                    ?>

                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <p>₱ <?php echo number_format($revenue, 2); ?></p>
                        <p style="padding:22px 8px;background-color:#000; font-size:14px; color:white; border-radius:50%; font-weight:bold;">
                            <?php echo number_format($percentage, 2); ?>%
                        </p>
                    </div>
                </div>
                <div class="card">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <i class="fas fa-chart-line" style="font-size:30px;"></i>
                        <h3>Total Profit</h3>
                    </div>
                    <?php 
                        $sql = "SELECT SUM((Selling_Price - Cost_Price) * Quantity_Sold) AS total_profit FROM sales";
                        $result = $connection->query($sql);

                        $profit = 0;

                        if ($result && $row = $result->fetch_assoc()) {
                            $profit = $row['total_profit'] ?? 0; 
                        }
                    ?>

                    <div style="padding:12px 0px;text-align:center;">
                        <p>₱ <?php echo number_format($profit, 2); ?></p>
                    </div>
                </div>
                <div class="card">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <i class="fas fa-credit-card" style="font-size:30px;"></i>
                        <h3>Total Transaction</h3>
                    </div>
                    <?php 
                        $sql = "SELECT COUNT(*) as total_trans FROM sales";

                        $result = $connection->query($sql);
                        $row = $result->fetch_assoc();
                        $trans = $row['total_trans'];
                    ?>
                    <div style="text-align:center;padding:10px;">
                        <p><?php echo  $trans ; ?></p>
                    </div>
                </div>
            </div><hr>
            <div style="margin: 10px;">
                <h3>Financial Summary Table</h3>
            </div>
            <div class="table">
                <table>
                    <tr style="background-color: #000; ">
                        <th style="color:#fff;">Category</th>
                        <th style="color:#fff;">Amount</th>
                    </tr>
                    <tr>
                        <td>Total Estimated Revenue</td>
                        <?php 
                            $sql = "SELECT SUM(Product_Price * Product_Stock) AS total_earnings
                                  FROM product";
                            $result = $connection->query($sql);
                            $row = $result->fetch_assoc();
                        ?>
                        <td>₱ <?php echo number_format($row['total_earnings'],2) ?></td>
                    </tr>
                    <tr>
                        <td>Total Product Cost</td>
                        <?php 
                            $sql = "SELECT SUM(Cost_Price * Product_Stock) AS total_cost
                                  FROM product";
                            $result = $connection->query($sql);
                            $row = $result->fetch_assoc();
                        ?>
                        <td>₱ <?php echo number_format($row['total_cost'],2) ?></td>
                    </tr>
                    <tr>
                        <td>Total Estimated Profit</td>
                        <?php 
                            $sql = "SELECT SUM((Product_Price - Cost_Price) * Product_Stock) AS total_profit
                                  FROM product";
                            $result = $connection->query($sql);
                            $row = $result->fetch_assoc();
                        ?>
                        <td>₱ <?php echo number_format($row['total_profit'],2) ?></td>
                    </tr>
                </table>
            </div>
            <div class="chart">
                <?php include "../chart/category.php"; ?>
            </div><hr>   
            <div class="top-selling" style="margin:20px 0px;">
                <div style="padding:10px 10px;">
                    <h3>Top Selling Product</h3>
                </div>
                <?php
                $top_selling = "SELECT Product_Sold, SUM(Quantity_Sold) as total_quantity, 
                SUM(Quantity_Sold * Selling_Price) as total_revenue 
                FROM sales 
                GROUP BY Product_Sold
                ORDER BY total_quantity DESC 
                LIMIT 5";
                    $result = $connection->query($top_selling);
                    echo '<table style="margin:0px 10px;">';
                    echo '<tr style="background-color: #000;">';
                    echo '<th style="color:#fff;">Product Name</th>';
                    echo '<th style="color:#fff;">Quantity Sold</th>';
                    echo '<th style="color:#fff;">Revenue</th>';
                    echo '</tr>';
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            echo '<tr>';
                            echo '<td>' . htmlspecialchars($row['Product_Sold']) . '</td>';
                            echo '<td>' . htmlspecialchars($row['total_quantity']) . '</td>';
                            echo '<td>₱' . number_format($row['total_revenue'], 2) . '</td>';
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="3" style="text-align: center; padding: 8px;">No Recent Product Sold.</td></tr>';
                    }
                    echo '</table>';
                ?>
            </div>
            <div class="chart">
                <?php include "../chart/soldChart.php"; ?>
            </div><hr> 
        </div>
    </div>
</body>
</html>