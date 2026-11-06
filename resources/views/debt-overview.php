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
            <div  style="display:flex;">
                <div style="width:100%;">
                    <div class="debt-card-container">
                        <div class="card">
                            <div style="display:flex;align-items:center;gap:10px;">
                                <i class="fas fa-user-friends" style="font-size:30px;"></i>
                                <h3>Total Debtors</h3>
                            </div>
                            <?php 
                                $sql = "SELECT COUNT(*) as total_trans FROM debt";

                                $result = $connection->query($sql);
                                $row = $result->fetch_assoc();
                                $trans = $row['total_trans'];
                            ?>
                            <div style="text-align:center;padding:10px;">
                                <p><?php echo  $trans ; ?></p>
                            </div>
                        </div>
                        <div class="card">
                            <div style="display:flex;align-items:center;gap:10px;">
                                <i class="fas fa-wallet" style="font-size:30px;"></i>
                                <h3>Total Amount Debt</h3>
                            </div>
                            <?php 
                                $sql = "SELECT SUM(Total_Amount) as total FROM debt";

                                $result = $connection->query($sql);
                                $row = $result->fetch_assoc();
                                $debt = $row['total'];
                            ?>
                            <div style="text-align:center;padding:10px;">
                                <p>₱ <?php echo number_format($debt, 2); ?></p>
                            </div>
                        </div>
                    </div><hr>
                    <div style="display:flex;">
                        <div class="top-selling" style="margin:20px 0px;width:100%;display:flex;
                        overflow:hidden; overflow-y:scroll;height:250px;">
                            <div style="width:100%;">
                            <h3 style="padding:0px 10px;">Debt Products</h3>
                                <?php
                                    $top_selling = "SELECT Product_Name, SUM(Quantity) as total_quantity, 
                                    SUM(Quantity * Item_Price) as total_revenue 
                                    FROM debt 
                                    GROUP BY Product_Name
                                    ORDER BY total_quantity DESC";
                                        $result = $connection->query($top_selling);
                                        echo '<table style="margin:0px 10px;">';
                                        echo '<tr style="background-color: #000;">';
                                        echo '<th style="color:#fff;">Product Name</th>';
                                        echo '<th style="color:#fff;">Quantity</th>';
                                        echo '<th style="color:#fff;">Total Amount</th>';
                                        echo '</tr>';
                                        if ($result->num_rows > 0) {
                                            while ($row = $result->fetch_assoc()) {
                                                echo '<tr>';
                                                echo '<td>' . htmlspecialchars($row['Product_Name']) . '</td>';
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
                        </div>
                    </div>
                </div>
                <div class="chart" style="width:40%;">
                    <?php include "../chart/debt.php"; ?>
                </div>
            </div><hr>
            <div>
               
            </div>
        </div>
    </div>
</body>
</html>