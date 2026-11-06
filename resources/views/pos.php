<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/pos.css?v=<?php echo time(); ?>">
    <title>Point of Sale</title>
</head>
<body style="background-color:#ebebeb;">
    <?php 
        session_start();
        include "../include/navbar.php";
        include "../config/database.php";


        if (isset($_POST['add'])) {
            $productName = htmlspecialchars($_POST['productName']); 
            $productCategory = htmlspecialchars($_POST['productCategory']); 
            $productPrice = $_POST['productPrice'];
            $productStock = $_POST['productStock'];
            $productCost = $_POST['productCost'];
        
            $checkStockQuery = "SELECT InStock FROM product WHERE Product_Name = ?";
            $stmt = $connection->prepare($checkStockQuery);
            $stmt->bind_param("s", $productName);
            $stmt->execute();
            $stockResult = $stmt->get_result();
            $row = $stockResult->fetch_assoc();
        
            if ($row['InStock'] > 0) {
                $newStock = $row['InStock'] - 1;
                $updateStockQuery = "UPDATE product SET InStock = ? WHERE Product_Name = ?";
                $stmt = $connection->prepare($updateStockQuery);
                $stmt->bind_param("is", $newStock, $productName);
                $stmt->execute();
        
                $productFound = false;
                foreach ($_SESSION['selectedProducts'] as &$product) {
                    if ($product['name'] === $productName) {
                        $product['quantity']++;
                        $productFound = true;
                        break;
                    }
                }
                if (!$productFound) {
                    $_SESSION['selectedProducts'][] = [
                        'name' => $productName,
                        'category' => $productCategory,
                        'price' => $productPrice,
                        'cost' => $productCost,
                        'quantity' => 1
                    ];
                }
            } 
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
        
        if (isset($_POST['decrease'])) {
            $decreaseIndex = $_POST['decreaseItem'];
        
            if ($_SESSION['selectedProducts'][$decreaseIndex]['quantity'] > 1) {
                $_SESSION['selectedProducts'][$decreaseIndex]['quantity']--;
                $productName = $_SESSION['selectedProducts'][$decreaseIndex]['name'];
                $restoreStockQuery = "UPDATE product SET InStock = InStock + 1 WHERE Product_Name = ?";
                $stmt = $connection->prepare($restoreStockQuery);
                $stmt->bind_param("s", $productName);
                $stmt->execute();
            } else {
                $productName = $_SESSION['selectedProducts'][$decreaseIndex]['name'];
                $quantityToRestore = $_SESSION['selectedProducts'][$decreaseIndex]['quantity'];
        
                $restoreStockQuery = "UPDATE product SET InStock = InStock + ? WHERE Product_Name = ?";
                $stmt = $connection->prepare($restoreStockQuery);
                $stmt->bind_param("is", $quantityToRestore, $productName);
                $stmt->execute();
        
                unset($_SESSION['selectedProducts'][$decreaseIndex]);
                $_SESSION['selectedProducts'] = array_values($_SESSION['selectedProducts']); 
            }
        
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
        if (isset($_POST['increase'])) {
            $increaseIndex = $_POST['decreaseItem']; 

            $productName = $_SESSION['selectedProducts'][$increaseIndex]['name'];
            $currentQuantity = $_SESSION['selectedProducts'][$increaseIndex]['quantity'];
            $checkStockQuery = "SELECT InStock FROM product WHERE Product_Name = ?";
            $stmt = $connection->prepare($checkStockQuery);
            $stmt->bind_param("s", $productName);
            $stmt->execute();
            $stmt->bind_result($inStock);
            $stmt->fetch();
            $stmt->close();
        
            if ($inStock > 0) {
                $_SESSION['selectedProducts'][$increaseIndex]['quantity']++;
                $reduceStockQuery = "UPDATE product SET InStock = InStock - 1 WHERE Product_Name = ?";
                $stmt = $connection->prepare($reduceStockQuery);
                $stmt->bind_param("s", $productName);
                $stmt->execute();
                $stmt->close();
            }
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } 
        
        if (isset($_POST['delete'])) {
            $deleteIndex = $_POST['deleteIndex'];
            $productName = $_SESSION['selectedProducts'][$deleteIndex]['name'];
            $quantityToRestore = $_SESSION['selectedProducts'][$deleteIndex]['quantity'];
        
            $restoreStockQuery = "UPDATE product SET InStock = InStock + ? WHERE Product_Name = ?";
            $stmt = $connection->prepare($restoreStockQuery);
            $stmt->bind_param("is", $quantityToRestore, $productName);
            $stmt->execute();
        
            unset($_SESSION['selectedProducts'][$deleteIndex]);
            $_SESSION['selectedProducts'] = array_values($_SESSION['selectedProducts']);
        }
        
        if (isset($_POST['cancel'])) {

            foreach ($_SESSION['selectedProducts'] as $product) {
                $productName = $product['name'];
                $quantityToRestore = $product['quantity'];
                $restoreStockQuery = "UPDATE product SET InStock = InStock + ? WHERE Product_Name = ?";
                $stmt = $connection->prepare($restoreStockQuery);
                $stmt->bind_param("is", $quantityToRestore, $productName);
                $stmt->execute();
            }   
            unset($_SESSION['selectedProducts']);
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
        $order = false;
        if (isset($_POST['credit'])) {
            if (!empty($_SESSION['selectedProducts'])) {
                $_SESSION['creditSale'] = $_SESSION['selectedProducts'];
                unset($_SESSION['selectedProducts']);            
                header("Location: ../action/add-debtor.php");
                exit();
            } else {
                $order = true;
            }
        }
        $showModal = false;
       
        if (isset($_POST['pay'])) {
            if (!empty($_SESSION['selectedProducts'])) {
                foreach ($_SESSION['selectedProducts'] as $index => $product) {
                    $name = $product['name'];
                    $category = $product['category'];
                    $quantity = $product['quantity'];
                    $price = $product['price'];
                    $total = $price * $quantity;
                }
                $showModal = true; 
            } else {
                $order = true;
            }
        }        
        if (isset($_POST['confirm'])) {
            if (!empty($_SESSION['selectedProducts'])) {
                $paidAmount = $_POST['paidAmount'] ?? 0; 
                $showModal = true;
                $receiptItems = [];
                $totalDeposit = 0; 
        
                foreach ($_SESSION['selectedProducts'] as $sales) {
                    $productSold = $sales['name'];
                    $category = $sales['category'];
                    date_default_timezone_set('Asia/Manila');
                    $date = date("Y-m-d H:i:s A");
                    $price = $sales['price'];
                    $quantityToRestore = $sales['quantity'];
                    $subtotal = $price * $quantityToRestore;
        
                    $depositAmount = ($category === 'Soft Drinks') ? (5.00 * $quantityToRestore) : 0;
                    $totalAmount = $subtotal + $depositAmount; 
                    $totalDeposit += $depositAmount;
        
                    $cost = $sales['cost'];
                    $profit = ($price - $cost) * $quantityToRestore;
                    $change = $paidAmount - $totalAmount; 
        
                    $insertSalesQuery = "INSERT INTO sales (Product_Sold, Category, Date, Selling_Price, Cost_Price, Quantity_Sold, Total_Amount, Change_Amount, Profit, Deposit) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $connection->prepare($insertSalesQuery);
                    $stmt->bind_param("sssididdid", $productSold, $category, $date, $price, $cost, $quantityToRestore, $totalAmount, $change, $profit, $depositAmount);
                    $stmt->execute();
        
                    $receiptItems[] = [
                        'product' => $productSold,
                        'category' => $category,
                        'quantity' => $quantityToRestore,
                        'price' => $price,
                        'deposit' => $depositAmount, 
                        'total' => $totalAmount
                    ];
                }
        
                $_SESSION['receipt'] = [
                    'date' => $date, 
                    'items' => $receiptItems,
                    'totalDeposit' => $totalDeposit,
                    'change' => $change,
                    'paidAmount' => $paidAmount 
                ];
        
                unset($_SESSION['selectedProducts']);
        
                echo "<script>
                        window.location.href = 'receipt.php';
                      </script>";
                exit;
            } 
        }
        
        
        
    ?>
<main>
    <div class="container">
        <div class="content-container">
            <div class="content1">
                <div class="header" style="margin: 10px 10px;padding: 10px;">
                    <div class="search" style="width:500px;">
                        <form method="GET" action="">
                            <input type="search" name="search" placeholder="Search....." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                            <button type="submit" style="background: none; border: none;">
                            </button>
                        </form>
                    </div>
                </div>
                    <div style="margin: 0px 20px; display:flex; gap:10px; padding:5px; overflow:hidden; overflow-x:scroll;" class="category">
                    <?php
                       $card = "SELECT Category_Name, Category_Img FROM category GROUP BY Category_Name ORDER BY Category_Name ASC";
                        $result = $connection->query($card);

                        if ($result && $result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                $imagePath = (!empty($row['Category_Img']) && file_exists('../action/uploads/' . $row['Category_Img'])) 
                                    ? '../action/uploads/' . $row['Category_Img'] 
                                    : '../img/placeholder.png'; 
                                $categoryName = htmlspecialchars($row['Category_Name']);
                                echo "<a href='?category=" . urlencode($categoryName) . "' style='text-decoration:none;'>";
                                echo "<div class='category-card'>"; 
                                echo "<img src='" . htmlspecialchars($imagePath) . "' alt='" . $categoryName . "'>";
                                echo "<p style='font-size:10px; font-weight:bold; color:#000;'>" . $categoryName . "</p>";
                                echo "</div>";
                                echo "</a>";
                            }
                        } else {
                            echo "<div style='text-align:center; width:1000px;'>
                                    <p>No Category Available</p>
                                </div>";
                        }
                    ?>  
                </div>
                <div class="product">
                    <div class="name" style="padding:10px 20px; display:flex; align-items:center; justify-content:space-between;">
                        <h2>Products</h2>
                    </div>
                    <div class="product-container">
                        <?php
                            $searchTerm = '';
                            $selectedCategory = '';
                            
                            if (isset($_GET['search'])) {
                                $searchTerm = htmlspecialchars($_GET['search']);
                            }
                            if (isset($_GET['category'])) {
                                $selectedCategory = htmlspecialchars($_GET['category']);
                            }

                            $card = "SELECT Product_Name, Product_Category, Product_Price, Cost_Price, InStock, Product_Img, Description 
                                    FROM product 
                                    WHERE Product_Name LIKE ?";

                            if (!empty($selectedCategory)) {
                                $card .= " AND Product_Category = ?";
                            }

                            $stmt = $connection->prepare($card);
                            $searchQuery = '%' . $searchTerm . '%';

                            if (!empty($selectedCategory)) {
                                $stmt->bind_param("ss", $searchQuery, $selectedCategory);
                            } else {
                                $stmt->bind_param("s", $searchQuery);
                            }

                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            if ($result && $result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    $imagePath = (!empty($row['Product_Img']) && file_exists('../action/uploads/' . $row['Product_Img'])) 
                                        ? '../action/uploads/' . $row['Product_Img'] 
                                        : '../img/placeholder.png'; 
                                    echo "<form method='POST'>"; 
                                    echo "<div class='product-card'>"; 
                                    echo "<p style='font-size:14px; font-weight:bold; color:black;'>InStock <span style='color:green;'>" . ($row['InStock']) . "</span></p>";
                                    echo "<div class='img'>
                                            <img src='" . htmlspecialchars($imagePath) . "' alt='" . htmlspecialchars($row['Product_Name']) . "'>
                                        </div>";
                                    echo "<div style='height:35px;'>";
                                    echo "<p style='font-size:14px; font-weight:bold; color:#000;'>" . htmlspecialchars($row['Product_Name']) . "</p>";
                                    echo "<p style='font-size:12px; color:#000; text-align:end;'>" . htmlspecialchars($row['Description']) . "</p>";
                                    echo "</div>";
                                    echo "<p style='font-size:14px; font-weight:bold; color:#b60a0a;'>₱ " . number_format($row['Product_Price'], 2) . "</p>";
                                    echo "<input type='hidden' name='productName' value='" . htmlspecialchars($row['Product_Name']) . "'>";
                                    echo "<input type='hidden' name='productCategory' value='" . htmlspecialchars($row['Product_Category']) . "'>";
                                    echo "<input type='hidden' name='productCost' value='" . htmlspecialchars($row['Cost_Price']) . "'>";
                                    echo "<input type='hidden' name='productPrice' value='" . htmlspecialchars($row['Product_Price']) . "'>";
                                    echo "<input type='hidden' name='productStock' value='" . htmlspecialchars($row['InStock']) . "'>";
                                    echo "<button type='submit' name='add'>Add</button>";
                                    echo "</div>";
                                    echo "</form>";
                                }
                            } else {
                                echo "<div style='text-align:center; width:700px;'>
                                        <img src='../img/empty.png' alt='No products available'>
                                        <p>No Product Available</p>
                                    </div>";
                            }
                        ?>
                    </div>
                </div>
            </div>
            <div class="content2">
                <div class="name" style="margin: 10px;color:#5b5b5b;">
                    <h3>Item Ordered</h3>
                </div>  
                <div class="item">
                    <?php
                        $totalDeposit = 0;
                        if (isset($_SESSION['selectedProducts']) && count($_SESSION['selectedProducts']) > 0) {
                            foreach ($_SESSION['selectedProducts'] as $index => $product) {
                                echo "<div class='order-card'>";

                                echo "<form method='POST'>";
                                echo "<input type='hidden' name='deleteIndex' value='" . $index . "'>";
                                echo "<div class='delete'>";
                                echo "<p style='font-size:15px;font-weight:bold;color:black;padding:5px'><span style='color:#5b5b5b;'>Item:</span> " . $product['name'] . "</p>";
                                echo "<button type='submit' name='delete'><i class='fas fa-trash' style='font-size:18px;'></i></button>";
                                echo "</div>";
                                echo "</form>";

                                echo "<div style='display:flex; align-items:center;justify-content: space-between;'>";
                                echo "<p style='font-size:15px;font-weight:bold;color:black;padding:5px'><span style='color:#5b5b5b;'>Qty:</span> " . $product['quantity'] . "</p>";
                                echo "<form method='POST' style='display:flex;gap:10px;'>";
                                echo "<input type='hidden' name='decreaseItem' value='" . $index . "'>";
                                echo "<button type='submit' name='increase' style='background: none; border: none; color: green; cursor: pointer;'><i class='fas fa-plus-circle' style='font-size:18px;'></i></button>";
                                echo "<button type='submit' name='decrease' style='background: none; border: none; color: red; cursor: pointer;'><i class='fas fa-minus-circle' style='font-size:18px;'></i></button>";
                                echo "</form>";
                                echo "</div>";

                                if ($product['category'] == 'Soft Drinks') {
                                    $depositAmount = 5.00; 
                                    $totalDeposit += $depositAmount * $product['quantity'];
                                    echo "<p style='font-size:15px;font-weight:bold;color:#b60a0a;padding:5px'><span style='color:#5b5b5b;'>Deposit:</span> ₱ " . number_format($totalDeposit, 2) . "</p>";
                                }

                                echo "<p style='font-size:15px;font-weight:bold;color:#b60a0a;padding:5px'><span style='color:#5b5b5b;'>Price:</span> ₱ " . number_format($product['price'], 2) . "</p>";
                                echo "</div>";
                            }
                        } else {
                            echo "<p style='text-align:center;'>No items ordered yet.</p>";
                        }
                    ?>
                </div>
                <div class="transaction">
                    <div class="total">
                        <?php
                            $totalPrice = 0;
                            if (isset($_SESSION['selectedProducts'])) {
                                foreach ($_SESSION['selectedProducts'] as $product) {
                                    $totalPrice += $product['price'] * $product['quantity'];
                                }
                            }
                            $finalTotal = $totalPrice + $totalDeposit;
                            echo "<span style='color:#5b5b5b;'>Total Price:</span><p style='font-size:15px;font-weight:bold;color:green;'> ₱ " . number_format($finalTotal, 2) . "</p>";
                        ?>
                    </div>
                    <div class="btn">
                        <form action="" method="post">
                            <button type="submit" name="cancel" style="background-color:#b60a0a;">Cancel</button>
                            <button type="submit" name="credit" style="background-color:#e88802;">Credit Sale</button>
                            <button type="submit" name="pay" style="background-color:#00a2ff;">Pay</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php if ($showModal): ?>
        <div class="modal" style="display:flex;">
            <form action="" method="post">
                <div class="modal-content">
                    <div class="pay" style="display:flex; justify-content:space-between; align-items:center;">
                        <h3>Order Confirmation</h3>
                        <a href="pos.php" style="font-size:30px;">&times;</a>
                    </div>
                    <div style="display:flex;">
                        <div>
                            <div class="input-group">
                                <div style="width: 100%; margin-bottom: 10px;
                                overflow:hidden;overflow-y:scroll;height:230px">
                                   <table>
                                        <tr style="background-color: #000;">
                                            <th style="color: #fff;">Product Name</th>
                                            <th style="color: #fff;">Quantity</th>
                                            <th style="color: #fff;">Item Price</th>
                                            <th style="color: #fff;">Deposit</th>
                                            <th style="color: #fff;">Subtotal</th>
                                        </tr>
                                        <?php 
                                        $totalAmount = 0; 
                                        if (count($_SESSION['selectedProducts']) > 0): 
                                            foreach ($_SESSION['selectedProducts'] as $item): 
                                                $subtotal = $item['price'] * $item['quantity'];
                                                $totalAmount += $subtotal;
                                                
                                                if ($item['category'] == 'Soft Drinks') {
                                                    $depositAmount = 5.00 * $item['quantity']; 
                                                } else {
                                                    $depositAmount = 0; 
                                                }
                                        ?>
                                        <tr>
                                            <td style="color:#000; text-align: start;"><?php echo htmlspecialchars($item['name']); ?></td>
                                            <td style="color:#000;"><?php echo htmlspecialchars($item['quantity']); ?></td>
                                            <td style="color:#000; text-align: justify;">₱<?php echo htmlspecialchars(number_format($item['price'], 2)); ?></td>
                                            <td style="color:#000; text-align: justify;">₱<?php echo htmlspecialchars(number_format($depositAmount, 2)); ?></td>
                                            <td style="color:#000; text-align: justify;">₱<?php echo htmlspecialchars(number_format($subtotal + $depositAmount, 2)); ?></td> <!-- Include deposit in subtotal -->
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </table>
                                </div>
                            </div>
                            <div>
                                <div style="display:flex; justify-content:space-between;padding:10px;">
                                    <p>Total Amount</p>
                                    <div class="input">
                                    <input style="text-align:center;" type="text" name="total" value="₱<?php echo htmlspecialchars(number_format($totalAmount + $totalDeposit, 2)); ?>" readonly>
                                    </div>
                                </div>
                                <hr>
                                <div class="change-display" style="display:flex; justify-content:space-between; padding:10px;">
                                    <p>Change</p>
                                    <div class="input">
                                        <input id="changeAmount" style="text-align:center;" type="text" name="change" value="₱ 0.00" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="compute">
                            <div class="input-group">
                                <input id="paidAmount" name="paidAmount" type="number" autofocus required>
                            </div>
                            <div class="calculator">
                                <button type="button" class="calc-btn" data-value="1">1</button>
                                <button type="button" class="calc-btn" data-value="2">2</button>
                                <button type="button" class="calc-btn" data-value="3">3</button>
                                <button type="button" class="calc-btn" data-value="4">4</button>
                                <button type="button" class="calc-btn" data-value="5">5</button>
                                <button type="button" class="calc-btn" data-value="6">6</button>
                                <button type="button" class="calc-btn" data-value="7">7</button>
                                <button type="button" class="calc-btn" data-value="8">8</button>
                                <button type="button" class="calc-btn" data-value="9">9</button>
                                <button type="button" class="calc-btn" data-value="0">0</button>
                                <button type="reset" class="calc-btn" data-value="CLEAR" style="width:210%;">CLEAR</button>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="debtId" value="<?php echo $_POST['debtId'] ?? ''; ?>">
                    <div class="btn" style="padding: 0px 10px;">
                        <button type="submit" name="confirm" id="confirmButton" disabled style="background-color:green; width:100%;">Confirm Order</button>
                    </div>
                </div>
            </form>
        </div>
        <?php endif; ?>
        <?php if ($order): ?>
            <div class="modal" id="rfidModal" style="display: flex;">
                <form action="" method="post" style="width:200px;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <i style="font-size: 30px; color:orange;" class="fas fa-exclamation-triangle"></i>
                        <p style="font-weight:bold;">No items ordered</p>
                    </div>
                    <div class="btn">
                        <button style="width:100%;background-color:darkred; width:100%;">Close</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </main>
    <script>
        const totalAmount = <?php echo $totalAmount; ?>; 
        const totalDeposit = <?php echo $totalDeposit; ?>;
        const finalAmount = totalAmount + totalDeposit;

        const paidAmountInput = document.getElementById("paidAmount");
        const changeInput = document.getElementById("changeAmount");
        const calculatorButtons = document.querySelectorAll(".calc-btn");
        const confirmButton = document.getElementById("confirmButton"); 

        function calculateChange() {
            const paidAmount = parseFloat(paidAmountInput.value) || 0;
            const change = paidAmount - finalAmount; 

            changeInput.value = `₱ ${change >= 0 ? change.toFixed(2) : "0.00"}`;

            if (paidAmount === finalAmount) {
                confirmButton.disabled = false;
            } else {
                confirmButton.disabled = change <= 0;
            }
        }

        function handleCalculatorClick(event) {
            const value = event.target.dataset.value;

            if (value === "CLEAR") {
                paidAmountInput.value = "";
            } else {
                paidAmountInput.value += value;
            }

            calculateChange(); 
        }

        calculatorButtons.forEach((button) => {
            button.addEventListener("click", handleCalculatorClick);
        });

        paidAmountInput.addEventListener("input", calculateChange);
    </script>
</body>
</html>
