<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/debt.css?v=<?php echo time(); ?>">
    <title>Debt Management</title>
</head>
<body>
    <?php 
        session_start();
        include "../config/database.php";
        include "../include/navbar.php";
        
        $debtAddpayment = null;
        $errors = [];

        function validate($condition, $message, &$errors, $key){
            if ($condition) {
                $errors[$key] = $message;
            }
        }

        if (isset($_GET['id']) && isset($_GET['action'])) {
            $debtId = $_GET['id'];
            $action = $_GET['action'];

            if ($action === 'addPayment') {
                $selectQuery = "SELECT * FROM debt WHERE Debt_ID = ?";
                $stmt = $connection->prepare($selectQuery);
                $stmt->bind_param("i", $debtId);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    $debtAddpayment = $result->fetch_assoc();
                    $balance_amount = $debtAddpayment['Balance_Remaining'];
                }
                $stmt->close();
            }
        }
        $invalid = false;

        if (isset($_POST['pay'])) {
            if (isset($_POST['pay'])) {
                $amount = $_POST['amount'];
                $debtId = $_POST['debtId'];

                $selectQuery = "SELECT Balance_Remaining, Customer_Name, RFID_Number FROM debt WHERE Debt_ID = ?";
                $stmt = $connection->prepare($selectQuery);
                $stmt->bind_param("i", $debtId);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($amount <= 0) {
                    $invalid = true;
                } else if ($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $balance = $row['Balance_Remaining'];
                    $customerName = $row['Customer_Name'];
                    $rfid = $row['RFID_Number'];
            
                    if ($amount > $balance) {
                        $errors['paymentError'] = "Amount cannot exceed the Balance Amount.";
                    } else {
                        $newBalance = $balance - $amount;

                        $updateQuery = "UPDATE debt 
                                        SET Amount_Paid = Amount_Paid + ?, 
                                            Balance_Remaining = ? 
                                        WHERE Debt_ID = ?";
                        $stmt = $connection->prepare($updateQuery);
                        $stmt->bind_param("iii", $amount, $newBalance, $debtId);
            
                        if ($stmt->execute()) {
                            $insertHistoryQuery = "INSERT INTO debt_history (Customer_Name, Amount, Date, RFID_Number) 
                                                   VALUES (?, ?, NOW(), ?)";
                            $stmtHistory = $connection->prepare($insertHistoryQuery);
                            $stmtHistory->bind_param("ssd", $customerName,  $amount, $rfid,);
                            $stmtHistory->execute();
                            $stmtHistory->close();
                            header("Location: debt.php");
                            exit;
                        }
                        $stmt->close();
                    }
                } else {
                    echo "<script>alert('Debt ID not found.');</script>";
                }
            
                $stmt->close();
            }          
        }  
        if (isset($_GET['id']) && $_GET['action'] === 'delete') {
            $debtIdToDelete = $_GET['id'];
            
            if (is_numeric($debtIdToDelete)) {
                
                $selectQuery = "SELECT Customer_Name FROM debt WHERE Debt_ID = ?";
                $stmt = $connection->prepare($selectQuery);
                $stmt->bind_param("i", $debtIdToDelete);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $customerName = $row['Customer_Name'];
                    
                    $deleteHistoryQuery = "DELETE FROM debt_history WHERE Customer_Name = ?";
                    $stmtHistory = $connection->prepare($deleteHistoryQuery);
                    $stmtHistory->bind_param("s", $customerName);
                    $historyDeleted = $stmtHistory->execute();
                    $stmtHistory->close();

                    $deleteQuery = "DELETE FROM debt WHERE Debt_ID = ?";
                    $stmt = $connection->prepare($deleteQuery);
                    $stmt->bind_param("i", $debtIdToDelete);
                    $debtDeleted = $stmt->execute();
                    $stmt->close();
                    
                    if ($historyDeleted && $debtDeleted) {
                        echo "<script>alert('Record deleted successfully.'); window.location.href='debt.php';</script>";
                    } else {
                        echo "<script>alert('Error deleting record.'); window.location.href='debt.php';</script>";
                    }
                } else {
                    echo "<script>alert('Debt ID not found.');</script>";
                }
                
                $stmt->close();
            } else {
                echo "<script>alert('Invalid Debt ID.');</script>";
            }
        }             

        $showModal = false;
        if (isset($_GET['open_modal'])) {
            $showModal = true; 
        }
        if (isset($_POST['scan'])) {
            $rfid = $_POST['rfid']; 
            $_SESSION['rfid'] = $rfid;
            $query = "SELECT * FROM debt WHERE RFID_Number = ?";
            $stmt = $connection->prepare($query); 
            $stmt->bind_param("s", $rfid);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                header("Location: ../action/debt-detail.php");
                exit;
            } else {
                $error = "RFID does not exist.";
            }
        }
    ?>
    <main>
        <div class="container">
            <div class="header">
                <div>
                    <h2>Debt Management</h2>
                </div>
                <div class="btn" style="display: flex; gap: 20px;">
                    <a href="?open_modal=true"><i class="fas fa-qrcode"></i>RFID SCAN</a>
                </div>
            </div>
            <div class="debt-container" >
                <div class="search">
                    <form method="get">
                        <input type="search" name="search" placeholder="Search" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    </form>
                </div>
                <div style="margin: 0px 20px;">
                    <div style="overflow: hidden; overflow-y: scroll; height: 550px;">
                        <?php
                            $searchTerm = isset($_GET['search']) ? $_GET['search'] : '';
                            $searchTerm = "%" . $searchTerm . "%";

                            $select = "SELECT * FROM debt WHERE Customer_Name LIKE ?";
                            $stmt = $connection->prepare($select);

                            if ($stmt) {
                                $stmt->bind_param("s", $searchTerm);
                                $stmt->execute();
                                $result = $stmt->get_result();

                                echo '<table>';
                                echo '<tr style="background-color:#000; color: white;">';
                                echo '<th style="color: white;">Debt ID</th>';
                                echo '<th style="text-align: justify;color: white;">Customer Name</th>';
                                echo '<th style="text-align: justify;color: white;">Product Name</th>';
                                echo '<th style="color: white;">Amount Debt</th>';
                                echo '<th style="color: white;">Status</th>';
                                echo '<th style="color: white;">Action</th>';
                                echo '</tr>';

                                if ($result->num_rows > 0) {
                                    while ($row = $result->fetch_assoc()) {
                                        $newStatus = ($row['Balance_Remaining'] == 0.00) ? 'Paid' : 'Pending';
                                        $bgcolor = ($row['Balance_Remaining'] == 0.00) ? '#6cf48a4c' : '#fbbaba';
                                        $color = ($row['Balance_Remaining'] == 0.00) ? 'green' : '#890000';

                                        if ($row['Balance_Remaining'] > 0.00 && $row['Balance_Remaining'] < $row['Total_Amount']) {
                                            $newStatus = 'Partially Paid';
                                            $bgcolor = '#f9bc60';
                                            $color = '#b60a0a';
                                        }
                                        $updateSql = "UPDATE debt SET Status = ? WHERE Debt_ID = ?";
                                        $updateStmt = $connection->prepare($updateSql);
                                        $updateStmt->bind_param("si", $newStatus, $row['Debt_ID']);
                                        $updateStmt->execute();

                                        echo '<tr>';
                                        echo '<td style="color:black;">' . htmlspecialchars($row['Debt_ID']) . '</td>';
                                        echo '<td style="color:#00a2ff; text-align: justify;">' . htmlspecialchars($row['Customer_Name']) . '</td>';
                                        echo '<td style="color:#00a2ff; text-align: start;">' . htmlspecialchars($row['Product_Name']) . '</td>';
                                        echo '<td style="color:#b60a0a;">₱' . htmlspecialchars(number_format($row['Total_Amount'], 2)) . '</td>';
                                        echo '<td><p style="padding:5px; border-radius:50px; font-weight:bold; background-color:' . $bgcolor . '; color:' . $color . ';">' . htmlspecialchars($newStatus) . '</p></td>';
                                        echo '<td>
                                                <a style="padding:0px 10px;" href="?id=' . urlencode($row['Debt_ID']) . '&action=addPayment"><i class="fas fa-wallet"></i></a>
                                                <a style="padding:0px 10px;" href="?id=' . urlencode($row['Debt_ID']) . '&action=delete" 
                                                    onclick="return confirm(\'Are you sure you want to delete this record?\');">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>';
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="7" style="text-align: center;height:100px;"><img src="../img/empty.png" alt="No products available"></td></tr>';
                                }
                                echo '</table>';
                                $stmt->close();
                            } else {
                                echo "Error preparing statement: " . $connection->error;
                            }

                            $connection->close();
                        ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($showModal): ?>
            <div class="modal" id="rfidModal" style="display: flex;">
                <form action="" method="post">
                    <div>
                        <a href="debt.php" style="font-size:30px;">&times;</a>
                    </div>
                    <div class="modal-content" style="height:250px;">
                        <div class="pay" style="display:flex; justify-content:center; align-items:center;color:green;">
                            <h3>Scan Your RFID Card</h3>
                        </div>
                        <div class="input-group" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding:10px 50px 50px 50px;">
                            <?php if (!empty($error)): ?>
                                <p class="error" style="color:red;"><?php echo $error; ?></p>
                            <?php endif; ?>
                            <div class="input" style="position: relative; width: 200px;">
                                <input type="password" name="rfid" autofocus style="width: 10%; height: 50px; position: relative; z-index: 1;">
                                <div style="position: absolute; top: 0; left: 0; z-index: 2;width: 100%; height: 100%;">
                                    <img style="width: 100%;" src="../img/rfid.jpg" alt="Scan your RFID">
                                </div>
                            </div>
                        </div>
                        <div class="btn" style="padding: 0px 10px;display:none;">
                            <button type="submit" name="scan" style="background-color:green; width:100%;">RFID</button>
                        </div>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($debtAddpayment): ?>
        <div class="modal" style="display:flex;">
            <form action="" method="post">
                <div class="modal-content">
                    <div class="pay" style="display:flex; justify-content:space-between; align-items:center;">
                        <h3>Add Payment</h3>
                        <a href="debt.php" style="font-size:30px;">&times;</a>
                    </div>
                    <div class="input-group">
                        <label for="amount">Customer Name</label>
                        <input style="color:#00a2ff; font-weight:bold;" type="text" name="name" id="name" readonly value="<?php echo $debtAddpayment['Customer_Name']; ?>">
                        <label style="margin: 10px 0px;" for="amount">Balance</label>
                        <input style="color:#b60a0a; font-weight:bold;" type="text" name="name" id="name" readonly value="₱ <?php echo $debtAddpayment['Balance_Remaining']; ?>">
                        <label style="margin: 10px 0px;" for="amount">Amount</label>
                        <input type="number" name="amount" id="amount"   <?php echo (number_format($balance_amount,2) == 0) ? 'readonly' : ''; ?>>
                        <?php if (isset($errors['paymentError'])): ?>
                            <p style="color: red;font-size:12px;"><?php echo $errors['paymentError']; ?></p>
                        <?php endif; ?>
                    </div>
                    <input type="hidden" name="debtId" value="<?php echo $debtAddpayment['Debt_ID']; ?>">
                    <div class="btn" style="padding: 0px 10px;">
                        <button type="submit" name="pay" style="background-color:green; width:100%;">Add Amount</button>
                    </div>
                </div>
            </form>
        </div>
        <?php endif; ?>
        <?php if ($invalid): ?>
            <div class="modal" id="rfidModal" style="display: flex;">
                <form action="" method="post" style="width:200px;">
                    <div style="display:flex;align-items:center;gap:10px;padding:10px 0px;">
                        <i style="font-size: 30px; color:orange;" class="fas fa-exclamation-triangle"></i>
                        <p style="font-weight:bold;">Invalid Input Amount</p>
                    </div>
                    <div class="btn">
                        <button style="width:100%;background-color:darkred; width:100%;">Close</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>