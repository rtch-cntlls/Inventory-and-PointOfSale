<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/sales.css?v=<?php echo time(); ?>">
    <title>Sales Tracking</title>
</head>
    <?php 
        include "../include/navbar.php";
        include "../config/database.php";
        include "../include/salenav.php";
    ?>
<body>
    <div class="container">
        <div class="transaction">
            <div class="sales-container" style="padding: 20px;background-color: #fff;height: 100vh;">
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
                            $sales = "SELECT * FROM debt_history";

                            if (isset($_GET['filter_date']) && !empty($_GET['filter_date'])) {
                                $filter_date = $_GET['filter_date'];
                                $sales .= " WHERE DATE(Date) = ?";
                            }
                            $stmt = $connection->prepare($sales);
                            if ($stmt) {
                                if (isset($filter_date)) {
                                    $stmt->bind_param("s", $filter_date);
                                }

                                $stmt->execute();
                                $result = $stmt->get_result();

                                echo '<table>';
                                echo '<tr style="background-color:#000; color: white;">';
                                echo '<th style="color: white;">Transaction ID</th>';
                                echo '<th style="text-align: justify;color: white;">Payment Date</th>';
                                echo '<th style="text-align: justify;color: white;">Customer Name</th>';
                                echo '<th style="color: white;">Amount</th>';
                                echo '</tr>';

                                if ($result->num_rows > 0) {
                                    $rowNumber = 1001;
                                    while ($row = $result->fetch_assoc()) {
                                        echo '<tr>';
                                        echo '<td style="color:black;">H' . $rowNumber . '</td>';
                                        echo '<td style="text-align: justify;">' . htmlspecialchars(date("M-d-y (h:i A)", strtotime($row['Date']))) . '</td>';
                                        echo '<td style="text-align: justify;">' . htmlspecialchars($row['Customer_Name']) . '</td>';
                                        echo '<td style="color:green;">₱' . htmlspecialchars($row['Amount']) . '</td>';
                                        echo '</tr>';
                                        $rowNumber++;
                                    }
                                } else {
                                    echo '<tr><td colspan="4" style="text-align: center;height:100px;">No Payment History found.</td></tr>';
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
