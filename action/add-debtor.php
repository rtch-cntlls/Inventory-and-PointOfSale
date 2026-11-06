<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/Global.css?v=<?php echo time(); ?>">
    <title>Debt Info</title>
</head>
<body>
    <?php 
        session_start();
        if (!isset($_SESSION['creditSale'])) {
            $_SESSION['creditSale'] = [];
        }
        include "../include/navbar.php";
        include "../config/database.php";

        $customerName = '';
        $errors = [];

        function validate($condition, $message, &$errors, $key){
            if ($condition) {
                $errors[$key] = $message;
            }
        }

        if (count($_SESSION['creditSale']) > 0) {
            $creditSaleItems = $_SESSION['creditSale'];
            $productName = $creditSaleItems[0]['name'];
            $productPrice = $creditSaleItems[0]['price'];
            $productQty = $creditSaleItems[0]['quantity'];
            $totalAmount = $productPrice * $productQty;
            $timeZone = new DateTimeZone('Asia/Manila');
            $debtDate = new DateTime('now', $timeZone);
            $debtDate = $debtDate->format('Y-m-d H:i:s'); 
        }
        
        if (isset($_POST['add'])) {
            $customerName = $_POST['customername'];
            $paid = floatval($_POST['paid']);
            $rfid = $_POST['rfid'];
            $totalAmount = 0;
            $date = $debtDate ?? '';
            $errors = [];
        
            validate(empty($customerName), "Customer Name is required.", $errors, 'customername');
            validate(empty($rfid), "RFID is required.", $errors, 'rfid');
        
            if (!empty($_SESSION['creditSale'])) {
                foreach ($_SESSION['creditSale'] as $item) {
                    $totalAmount += $item['price'] * $item['quantity'];
                }
            }
        
            if (empty($paid)) {
                $balance = $totalAmount;
            } else {
                validate($paid > $totalAmount, "Amount cannot exceed the Total Amount.", $errors, 'paid');
                $balance = $totalAmount - $paid;
            }
        
            $rfidCheckQuery = "SELECT * FROM debt WHERE RFID_Number = ?";
            $stmt = $connection->prepare($rfidCheckQuery);
            $stmt->bind_param("s", $rfid);
            $stmt->execute();
            $result = $stmt->get_result();
        
            if ($result->num_rows > 0) {
                $rfidCustomerCheckQuery = "SELECT * FROM debt WHERE RFID_Number = ? AND Customer_Name = ?";
                $stmt = $connection->prepare($rfidCustomerCheckQuery);
                $stmt->bind_param("ss", $rfid, $customerName);
                $stmt->execute();
                $customerResult = $stmt->get_result();

                if ($customerResult->num_rows > 0) {
                    
                } else {
                    $errors['rfid'] = "RFID Card is already used.";
                }
            } else {
                $message = "RFID is available. Proceeding with the new record.";
            }
        
            if (count($errors) === 0) {
                foreach ($_SESSION['creditSale'] as $item) {
                    $productName = $item['name'];
                    $productCategory = $item['category'];
                    $quantity = $item['quantity'];
                    $price = $item['price'];
                    $subtotal = $quantity * $price;
        
                    $sql = "INSERT INTO debt (Customer_Name, Category, RFID_Number, Product_Name, Quantity, Item_Price, Total_Amount, Date, Amount_Paid, Balance_Remaining) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $connection->prepare($sql);
                    $stmt->bind_param("ssssiddsdd", $customerName, $productCategory, $rfid, $productName, $quantity, $price, $subtotal, $date, $paid, $balance);
                    $stmt->execute();

                }
        
                unset($_SESSION['creditSale']);
                header("Location: ../view/debt.php");
                exit();
            }
        }
        if (isset($_POST['back'])) {
            if (count($_SESSION['creditSale']) > 0) {
                foreach ($_SESSION['creditSale'] as $product) {
                    $productName = $product['name'];
                    $quantityToRestore = $product['quantity'];

                    $restoreStockQuery = "UPDATE product SET InStock = InStock + ? WHERE Product_Name = ?";
                    $stmt = $connection->prepare($restoreStockQuery);
                    $stmt->bind_param("is", $quantityToRestore, $productName);
                    $stmt->execute();
                }
                unset($_SESSION['creditSale']);
            }
            header("Location: ../view/pos.php");
            exit();
        }
    ?>
    <main>
        <div class="container">
            <div class="content">
                <form action="" method="post">
                    <div style="padding:10px;">         
                        <h3>Debt Info</h3>
                    </div><hr>
                    <div style="display:flex; gap:30px;">
                        <div style="overflow:hidden; overflow-y:scroll;height:250px;">
                            <div class="input-group">
                                <div style="width: 100%; margin-bottom: 10px;">
                                    <table>
                                        <tr style="background-color: #000;">
                                            <th style="color: #fff;">Product Name</th>
                                            <th style="color: #fff;">Quantity</th>
                                            <th style="color: #fff;">Item Price</th>
                                            <th style="color: #fff;">Subtotal</th>
                                        </tr>
                                        <?php 
                                        $totalAmount = 0; 
                                        if (count($_SESSION['creditSale']) > 0): 
                                            foreach ($_SESSION['creditSale'] as $item): 
                                                $subtotal = $item['price'] * $item['quantity'];
                                                $totalAmount += $subtotal; 
                                        ?>
                                        <tr>
                                            <td style="color:#000; text-align: justify;"><?php echo htmlspecialchars($item['name']); ?></td>
                                            <td style="color:#000;"><?php echo htmlspecialchars($item['quantity']); ?></td>
                                            <td style="color:#000; text-align: justify;">₱<?php echo htmlspecialchars(number_format($item['price'], 2)); ?></td>
                                            <td style="color:#000; text-align: justify;">₱<?php echo htmlspecialchars(number_format($subtotal, 2)); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <tr>
                                            <td colspan="3" style="color:#000;">Total Amount</td>
                                            <td style="color:darkred;font-weight:bold;">₱<?php echo htmlspecialchars(number_format($totalAmount, 2)); ?></td>
                                        </tr>
                                        <?php endif; ?>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div>
                            <div style="padding:10px;">         
                                <h3>Customer Detail</h3>
                            </div><hr>
                            <div class="input-group">
                                <div style="display:width: 200px;margin-right: 10px;">
                                    <label for="customername">Customer Name</label>
                                    <div class="input" style="display:flex;">
                                        <input type="text" name="customername" value="<?php echo htmlspecialchars($customerName); ?>">
                                    </div>
                                    <?php if (isset($errors['customername'])): ?>
                                        <p style="color: red;font-size:12px;"><?php echo $errors['customername']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div style="display:width: 200px;margin-right: 10px;">
                                    <label for="amount">RFID Card</label>
                                    <div class="input" style="display:flex;">
                                        <input type="number" name="rfid">
                                    </div>
                                    <?php if (isset($errors['rfid'])): ?>
                                        <p style="color: red; font-size:12px;"><?php echo $errors['rfid']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div style="padding:10px;">         
                                <h3>Optional</h3>
                            </div><hr>
                            <div class="input-group">
                                <div style="display:width: 200px;margin-right: 10px;">
                                    <label for="amount">Partial Payment</label>
                                    <div class="input" style="display:flex;">
                                        <input type="number" name="paid">
                                    </div>
                                    <?php if (isset($errors['paid'])): ?>
                                        <p style="color: red;font-size:12px;"><?php echo $errors['paid']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="btn" style="padding: 20px 20px;text-align:end;gap: 10px;">
                        <button type="submit" name="add" style="background-color:#008cff;width:150px;">Confirm</button>
                        <button type="submit" name="back" style="background-color:rgb(163, 41, 1);width:150px;">Cancel</button> 
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
