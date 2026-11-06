<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/debt.css?v=<?php echo time(); ?>">
    <title>Debt Information</title>
</head>
<body>
    <?php
        include "../include/navbar.php";
        include '../config/database.php';
    ?>
    <div class="container">
        <div class="details">
            <?php
                session_start(); 
                include '../config/database.php';

                if (isset($_SESSION['rfid'])) {
                    $rfid = $_SESSION['rfid'];
                    $query = "SELECT debt.Debt_ID,debt.Customer_Name,debt.RFID_Number,debt.Product_Name,debt.Quantity,debt.Item_Price, 
                    SUM(debt.Total_Amount) AS Total_Amount, debt.Date, debt.Status, debt.Amount_Paid, debt.Balance_Remaining, product.Product_Img
                    FROM debt
                    JOIN product ON debt.Product_Name = product.Product_Name
                    WHERE debt.RFID_Number = ?
                    GROUP BY debt.Debt_ID;";
                    $stmt = $connection->prepare($query);
                
                    if ($stmt) {
                        $stmt->bind_param("s", $rfid); 
                        $stmt->execute();
                        $result = $stmt->get_result();
                
                        if ($result->num_rows > 0) {
                            $row = $result->fetch_assoc();
                            $bgcolor = ($row['Balance_Remaining'] == 0.00) ? '#6cf48a4c' : '#fbbaba';
                                        $color = ($row['Balance_Remaining'] == 0.00) ? 'green' : '#890000';
                                        $newStatus = ($row['Balance_Remaining'] == 0.00) ? 'Paid' : 'Pending';
                                        if ($row['Balance_Remaining'] > 0.00  && $row['Balance_Remaining'] < $row['Total_Amount']) {
                                            $bgcolor = '#f9bc60'; 
                                            $color = '#b60a0a'; 
                                            $newStatus = 'Partially Paid';
                                        }
                            echo "<form method='post'>
                                    <div style='text-align:end;'>
                                        <a href='../view/debt.php' style='font-size:25px;'>&times;</a>
                                    </div>";
                            echo "<div class='head'>
                                    <div style='display:flex;justify-content: space-between;width:100%;align-items:center;'>   
                                            <div>
                                                <p>Debtor Name</p>
                                                <div style='display:flex; font-size:30px;gap:20px;padding:5px 0px'>
                                                    <i class='fas fa-user'></i>
                                                    <p>" . htmlspecialchars($row['Customer_Name']) . "</p>
                                                </div>
                                            </div>
                                            <div style='gap:10px; display:flex; padding:5px 0px;'>
                                                <p style='font-weight:bold;'>RFID Number: </p>
                                                <p> " . htmlspecialchars($rfid) . " </p>
                                            </div>
                                        </div>
                                  </div>";
                
                            $result->data_seek(0); 
                            $counter = 1;
                
                            while ($row = $result->fetch_assoc()) {
                                $id = $row['Debt_ID'];
                                $dateFormatted = date('M-d-y - h:m A', strtotime($row['Date']));
                                $qty = $row['Quantity'];
                                $price = number_format($row['Item_Price'], 2);
                                $product = $row['Product_Name'];
                                $sub = $row['Item_Price'] * $qty = $row['Quantity'];                                ;
                                $subtotal = number_format($sub,2);
                                $imagePath = (!empty($row['Product_Img']) && file_exists('../action/uploads/' . $row['Product_Img'])) 
                                                ? '../action/uploads/' . $row['Product_Img'] 
                                                : '../img/placeholder.png'; 
                                echo "<div style='border:1px solid;margin:10px;padding:10px;'>";
                                echo "<div>
                                    <p style='padding: 0px 10px;color:green;font-weight:bold;'>Product $counter</p>
                                </div>";
                                echo "<div class='body'>
                                        <div>
                                            
                                            <div style='gap:10px; display:flex; padding:5px 0px;'>
                                                <p style='font-weight:bold;'>Date Of Transaction: </p>
                                                <p>$dateFormatted</p>
                                            </div>
                                            <div style='gap:10px; display:flex; padding:5px 0px;'>
                                                <p style='font-weight:bold;'>Unit Price: </p>
                                                <p>₱$price</p>
                                            </div>
                                            <div style='gap:10px; display:flex; padding:5px 0px;'>
                                                <p style='font-weight:bold;'>Product QTY: </p>
                                                <p>$qty</p>
                                            </div>
                                            <div style='gap:10px; display:flex; padding:5px 0px;'>
                                                <p style='font-weight:bold;'>Sub-Total: </p>
                                                <p>₱$subtotal</p>
                                            </div>
                                        </div>
                                        <div>
                                            <div style='text-align:center;'>
                                                <p>$product</p>
                                                <img src='../upload/$imagePath' alt='Product Image' style='width:90px;'>
                                            </div>
                                        </div>
                                      </div>";
                                $counter++;
                                echo "</div>";
                            }
                            echo "</form>";
                        } else {
                            echo "<p>No debts found for this RFID.</p>";
                        }
                        $stmt->close();
                    }
                }
                $connection->close();                              
            ?>
        </div>
    </div>
</body>
</html>