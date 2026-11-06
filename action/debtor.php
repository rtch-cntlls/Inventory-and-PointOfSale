<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/Global.css?v=<?php echo time(); ?>">
    <title>Debt Management</title>
</head>
<body>
    <?php 
        include "../include/navbar.php";
        include "../config/database.php";
        $errors = []; 
        $customerName = $product = $price = $qty = $totalAmount = $paid = '';
        function validate($condition, $message, &$errors, $key){
            if($condition){
                $errors[$key] = $message;
            }
        }

        if(isset($_POST['add'])){
            $customerName = $_POST['customerName'];
            $product = $_POST['product'];
            $price = $_POST['price'];
            $qty = $_POST['qty'];
            $totalAmount = $_POST['totalAmount'];
            $date = $_POST['date'];
            $paid = $_POST['paid'];
            
            validate(empty($customerName), "Customer name is required.", $errors, 'customerName');
            validate(empty($product), "Product is required.", $errors, 'product');
            validate(empty($price), "Price is required.", $errors, 'price');
            validate(empty($qty), "Quantity is required.", $errors, 'qty');
            validate(empty($totalAmount), "Total Amount is required.", $errors, 'totalAmount');
            validate(empty($paid), "Customer name is required.", $errors, 'paid');

            if(empty($errors)){
                    $insert = "INSERT INTO debt (Customer_Name, Product_Name, Quantity,
                    Item_Price, Total_Amount, Date, Amount_Paid) VALUES (?,?,?,?,?,?,?)";
                    $ins = mysqli_prepare($connection, $insert);
                    if($ins){
                        mysqli_stmt_bind_param($ins, "ssdidsd", $customerName, $product, $qty,  $price, $totalAmount, $date, $paid);
                        if(mysqli_stmt_execute($ins)){
                            header("Location: ../view/debt.php"); 
                            exit();
                        }
                        mysqli_stmt_close($ins);
                    }
              
                }
        }
        if (isset($_POST['back'])) {
            header("Location: ../view/debt.php");
            exit();
        }
        
    ?>
    <main>
        <div class="container">
            <div class="content">
                <form action="" method="post">
                    <div style="padding:10px;">
                        <h2>Add Debtor</h2>
                    </div><hr>
                    <div class="input-group">
                        <div style="display:width: 200px;margin-right: 10px;">
                            <label for="customername">Customer Name</label>
                            <div class="input" style="display:flex;" >
                                <input type="text" name="customerName">
                            </div>
                            <?php if (!empty($errors['customerName'])): ?>
                                <p class="error"><?php echo $errors['customerName']; ?></p>
                            <?php endif; ?>
                        </div>
                        <div style="display:width: 200px;margin-right: 10px;">
                            <label for="product">Product</label>
                            <div class="input" style="display:flex; width:205px">
                                <?php
                                    $selectedproduct = $_POST['product'] ?? '';
                                    $productQuery = "SELECT Product_Name FROM product";
                                    $productResult = $connection->query($productQuery);
                                ?>
                                <select name="product" onchange="this.form.submit()">
                                    <option value="">Select Product</option>
                                    <?php
                                        if ($productResult->num_rows > 0) {
                                            while ($product = $productResult->fetch_assoc()) {
                                                $isSelected = ($selectedproduct == $product['Product_Name']) ? 'selected' : '';
                                                echo '<option value="' . htmlspecialchars($product['Product_Name']) . '" ' . $isSelected . '>' . htmlspecialchars($product['Product_Name']) . '</option>';
                                            }
                                        }
                                    ?>
                                </select>
                            </div>
                            <?php if (!empty($errors['product'])): ?>
                                <p class="error"><?php echo $errors['product']; ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="input-group">
                        <div style="display:width: 200px;margin-right: 10px;">
                            <label for="qty">Quantity</label>
                            <div class="input" style="display:flex;">
                                <input type="text" name="qty" >
                            </div>
                            <?php if (!empty($errors['qty'])): ?>
                                <p class="error"><?php echo $errors['qty']; ?></p>
                            <?php endif; ?>
                        </div>
                        <div style="display:width: 200px;margin-right: 10px;">
                        <label for="amount">Item Price</label>
                        <?php 
                            $selectedproduct = $_POST['product'] ?? ''; 
                            $productPrice = ''; 
                            $total = '';
                            if (!empty($selectedproduct)) {
                                $selectedproduct = mysqli_real_escape_string($connection, $selectedproduct);
                                $ItemPriceQuery = "SELECT Product_Price FROM product WHERE Product_Name = '$selectedproduct'";
                                $ItemPriceResult = $connection->query($ItemPriceQuery);
                                if ($ItemPriceResult && $ItemPriceResult->num_rows > 0) {
                                    $row = $ItemPriceResult->fetch_assoc();
                                    $productPrice = $row['Product_Price'];
                                    $qty = isset($_POST['qty']) ? intval($_POST['qty']) : 0;
                                    $total = $productPrice * $qty;
                                }
                            }
                        ?>
                        <div class="input" style="display:flex;">
                            <input type="text" name="price" readonly value="<?php echo $productPrice ?>">
                        </div>

                        </div>
                    </div>
                    <div class="input-group">
                        <div style="display:width: 200px;margin-right: 10px;">
                            <label for="amount">Total Amount</label>
                            <div class="input" style="display:flex;">
                                <input type="text" name="totalAmount" readonly value="<?php echo htmlspecialchars($total); ?>">
                            </div>
                        </div>
                        <div style="display:width: 200px;margin-right: 10px;">
                            <label for="product">Date</label>
                            <div class="input" style="display:flex;">
                                <div class="input" style="display:flex;">
                                    <input type="text" name="date" value="<?php echo date('m-d-Y'); ?> " readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="input-group">
                        <div style="display:width: 200px;margin-right: 10px;">
                            <label for="amount">Amount Paid</label>
                            <div class="input" style="display:flex;">
                                <input type="number" name="paid">
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="btn" style="padding: 20px 20px;text-align:end;gap: 10px;">
                        <button  name="back" style="background-color:#e74141;width:150px;">Cancel</button>
                        <button type="submit" name="add" style="background-color:#008cff;width:150px;">Add</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
