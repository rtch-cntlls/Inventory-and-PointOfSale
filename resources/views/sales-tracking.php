<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/sales.css?v=<?php echo time(); ?>">
    <title>Sales Tracking</title>
</head>
<body>
    <?php 
        include "../include/navbar.php";
        include "../config/database.php";
        include "../include/salenav.php";
    ?>
    <?php
        if (isset($_GET['id']) && isset($_GET['action']) && $_GET['action'] === 'delete') {
            $sale_id = $_GET['id'];

            $delete_query = "DELETE FROM sales WHERE Sale_ID = ?";
            $stmt = $connection->prepare($delete_query);

            if ($stmt) {
                $stmt->bind_param("i", $sale_id);

                if ($stmt->execute()) {
                    echo "<script>
                        alert('Sale record has been successfully deleted.');
                    </script>";
                    exit();
                } else {
                    echo "Error deleting record: " . $stmt->error;
                }

                $stmt->close();
            } 
        }
    ?>
    <div class="container">
        <div class="transaction">
            <div class="sales-container" style=" padding: 20px;background-color: #fff; height: 100vh;">
                <div class="search" style="padding:10px 0px; text-align:end;">
                    <form method="GET" action="" id="filterForm">
                        <label for="filter_date">Filter by Date:</label>
                        <input type="date" name="filter_date" id="filter_date" 
                            value="<?php echo isset($_GET['filter_date']) ? htmlspecialchars($_GET['filter_date']) : ''; ?>" 
                            style="width: 120px;" 
                            onchange="document.getElementById('filterForm').submit();">
                    </form>
                </div>
                <div class="sales-view">
                    <div style="overflow: hidden; overflow-y: scroll; height: 550px;">
                        <?php
                        $filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : null;
                        $query = "SELECT * FROM sales";
                        if ($filter_date) {
                            $query .= " WHERE DATE(Date) = ?";
                        }
                        
                        $stmt = $connection->prepare($query);
                        
                        if ($stmt) {
                            if ($filter_date) {
                                $stmt->bind_param("s", $filter_date);
                            }
                            
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            echo '<table>';
                            echo '<tr style="background-color:#000; color: white;">';
                            echo '<th style="color: white;">Transaction ID</th>';
                            echo '<th style="text-align: justify;color: white;">Transaction Date</th>';
                            echo '<th style="text-align: justify;color: white;">Product Sold</th>';
                            echo '<th style="color: white;">Selling Price</th>';
                            echo '<th style="color: white;">Quantity Sold</th>';
                            echo '<th style="color: white;">Total Amount</th>';
                            echo '<th style="color: white;">Action</th>';
                            echo '</tr>';
                            
                            if ($result->num_rows > 0) {
                                $rowNumber = 1001;
                                while ($row = $result->fetch_assoc()) {
                                    echo '<tr>';
                                    echo '<td style="color:black;">TR' . $rowNumber . '</td>';
                                    echo '<td style="text-align: justify;">' . htmlspecialchars(date("M-d-y (h:i A)", strtotime($row['Date']))) . '</td>';
                                    echo '<td style="text-align: justify;">' . htmlspecialchars($row['Product_Sold']) . '</td>';
                                    echo '<td style="color:green;">₱' . htmlspecialchars($row['Selling_Price']) . '</td>';
                                    echo '<td style="color:#b60a0a;">' . htmlspecialchars($row['Quantity_Sold']) . '</td>';
                                    echo '<td style="color:green;">₱' . htmlspecialchars($row['Total_Amount']) . '</td>';
                                    echo '<td>';
                                    echo '<a href="?id=' . urlencode($row['Sale_ID']) . '&action=delete" onclick="return confirm(\'Are you sure you want to delete this Transaction?\');">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>';
                                    echo '</td>';
                                    echo '</tr>';
                                    $rowNumber++;
                                }
                            } else {
                                echo '<tr><td colspan="7" style="text-align: center; height:100px;">No Sales Transactions found.</td></tr>';
                            }
                            
                            echo '</table>';
                            $stmt->close();
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>