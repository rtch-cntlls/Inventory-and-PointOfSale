<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/inventory.css?v=<?php echo time(); ?>">
    <title>Store Inventory</title>
</head>
<body style="background-color:#ebebeb;">
    <?php 
        include "../include/navbar.php";
        include "../config/database.php";
        $product = null;

        if(isset($_GET['id'])){
            $id = $_GET['id'];
            $action = $_GET['action'];
            if ($action === 'productModal') {
                $sql = "SELECT 
                        p.Product_ID, 
                        p.Product_Name, 
                        p.Product_Stock, 
                        p.InStock, 
                        p.Product_Stock, 
                        p.Product_Price, 
                        p.Cost_Price, 
                        COALESCE(SUM(s.Quantity_Sold), 0) AS Total_Quantity_Sold,
                        COALESCE(COUNT(d.Product_Name), 0) AS Total_Debt_Count
                    FROM 
                        product p
                    LEFT JOIN 
                        sales s ON p.Product_Name = s.Product_Sold
                    LEFT JOIN 
                        debt d ON p.Product_Name = d.Product_Name
                    WHERE 
                        p.Product_ID = ?";
                
                $stmt = $connection->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param("i", $id); 
                    $stmt->execute();
                    $result = $stmt->get_result();
                    if ($result->num_rows > 0) {
                        $product = $result->fetch_assoc();
                        $sold = $product['Total_Quantity_Sold'];
                        $debt = $product['Total_Debt_Count'];
                    }
                    $stmt->close();
                }
            }
        }
        if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
            $productIdToDelete = $_GET['id'];

            $deleteQuery = "DELETE FROM product WHERE Product_ID = ?";
            if ($stmtDelete = mysqli_prepare($connection, $deleteQuery)) {
                mysqli_stmt_bind_param($stmtDelete, "i", $productIdToDelete);
                

                if (mysqli_stmt_execute($stmtDelete)) {
                    echo "<script>alert('Product successfully deleted.');</script>";
        
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                } else {
                    echo "<script>alert('Error deleting product.');</script>";
                }
                mysqli_stmt_close($stmtDelete);
            }
        }
        $showModal = false;
        if (isset($_POST['update'])) {
            $id = $_POST['id'];
            $newStock = $_POST['newStock'];
        
            if ($newStock == null || $newStock == "") {
                $showModal = true;
            } else {
                $update = "UPDATE product 
                           SET InStock = InStock + ?, 
                               Product_Stock = Product_Stock + ? 
                           WHERE Product_ID = ?";
                
                $stmt = mysqli_prepare($connection, $update);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "iii", $newStock, $newStock, $id);
                    if (mysqli_stmt_execute($stmt)) {
                        $cost = $_POST['cost'];
                        $price = $_POST['price'];
                        $stock = $_POST['stock'];
                        $new = $stock + $newStock;
                        $profit = ($price - $cost) * $new;
                        $updateProfit = "UPDATE product 
                                         SET Profit = ? 
                                         WHERE Product_ID = ?";
                        
                        $stmtProfit = mysqli_prepare($connection, $updateProfit);
                        if ($stmtProfit) {
                            mysqli_stmt_bind_param($stmtProfit, "di", $profit, $id);  
                            if (mysqli_stmt_execute($stmtProfit)) {
                                header("Location: " . $_SERVER['PHP_SELF']);
                                exit();
                            }
                            mysqli_stmt_close($stmtProfit);
                        }
                        header("Location: " . $_SERVER['PHP_SELF']);
                        exit();
                    }
                    mysqli_stmt_close($stmt);   
                }
            }
        }        
        
    ?>
    <main>
        <div class="container">    
            <div class="header">
                <div style="width:300px;">
                    <h2>Inventory Management</h2>
                </div>
            </div>
            <div class="inventory-container"> 
                <div class="search">
                    <form method="GET" action="" style="display:flex;justify-content:space-between;width:100%;">
                        <input style="background-color:white;" autofocus type="search" name="search" placeholder="Search" value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
                        <div class="filter">
                            <?php
                                $categoryQuery = "SELECT Category_Name FROM category";
                                $categoryResult = $connection->query($categoryQuery);
                                $selectedCategory = isset($_GET['category']) ? $_GET['category'] : '';
                            ?>
                            <select name="category" onchange="this.form.submit()">
                                <option value="">All Categories</option>
                                <?php
                                    if ($categoryResult->num_rows > 0) {
                                        while ($category = $categoryResult->fetch_assoc()) {
                                            $isSelected = ($selectedCategory == $category['Category_Name']) ? 'selected' : '';
                                            echo '<option value="' . htmlspecialchars($category['Category_Name']) . '" ' . $isSelected . '>' . htmlspecialchars($category['Category_Name']) . '</option>';
                                        }
                                    }
                                ?>
                            </select>
                        </div>
                    </form>
                </div>
                <div style="margin: 0px 20px;">
                    <div style="overflow: hidden; overflow-y: scroll;height: 100vh;">
                        <?php
                            $select = "SELECT * FROM product";
                            $search = isset($_GET['search']) ? $_GET['search'] : '';
                            $whereClauses = [];

                            if (!empty($selectedCategory)) {
                                $whereClauses[] = "Product_Category = ?";
                            }
                            if (!empty($search)) {
                                $whereClauses[] = "Product_Name LIKE ?";
                            }
                            if (count($whereClauses) > 0) {
                                $select .= " WHERE " . implode(' AND ', $whereClauses);
                            }
                            $stmt = $connection->prepare($select);
                            if ($stmt) {
                                $paramArray = [];
                                if (!empty($selectedCategory)) {
                                    $paramArray[] = $selectedCategory;
                                }
                                if (!empty($search)) {
                                    $paramArray[] = "%" . $search . "%"; 
                                }

                                if (count($paramArray) > 0) {
                                    $stmt->bind_param(str_repeat("s", count($paramArray)), ...$paramArray);
                                }

                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo '<table>';
                                echo '<tr style="background-color:#000; color: white;">';
                                echo '<th style="color: white;">ID</th>';
                                echo '<th style="text-align: justify;color:white;">Product Name</th>';
                                echo '<th style="color: white;text-align: justify;">Category</th>';
                                echo '<th style="color: white;text-align: justify;">Unit Price</th>';
                                echo '<th style="color: white;">On Hand</th>';
                                echo '<th style="color: white;">Available</th>';
                                echo '<th style="color: white;">Status</th>';
                                echo '<th style="color: white;">Action</th>';
                                echo '<th style="color: white;"></th>';
                                echo '</tr>';

                                if ($result->num_rows > 0) {
                                    $rowNumber = 1001;
                                    while ($row = $result->fetch_assoc()) {
                                        $statusBackgroundColor = ($row['InStock'] == 0) ? '#fbbaba' : '#6cf48a4c';
                                        $color = ($row['InStock'] == 0) ? '#890000' : 'green';
                                        $newStatus = ($row['InStock'] == 0) ? 'Out of Stock' : 'Active';
                                        echo '<tr>';
                                        echo '<td style="color:black; text-align: center;">PD' . $rowNumber . '</td>';
                                        echo '<td style="color:black; text-align: justify;">' . htmlspecialchars($row['Product_Name']) . '</td>';
                                        echo '<td style="color:black; text-align: justify;">' . htmlspecialchars($row['Product_Category']) . '</td>';
                                        echo '<td style="color:#00a2ff;text-align: justify;">₱ ' . number_format($row['Product_Price'], 2) . '</td>';
                                        echo '<td style="color:black; text-align: center;">' . htmlspecialchars($row['Product_Stock']) . '</td>';
                                        echo '<td style="color:black; text-align: center;">' . htmlspecialchars($row['InStock']) . '</td>';
                                        echo '<td>
                                                <p style="background-color:' . $statusBackgroundColor . ';
                                                padding:5px; border-radius:50px; color:' . $color . ';font-weight:bold">
                                                ' . htmlspecialchars($newStatus) . '</p>
                                            </td>';
                                        echo '<td style="text-align: center;">';
                                        echo '<a style="padding:5px 15px 5px 0px;background-color:green;color:white; font-size: 15px;
                                        font-weight:bold;border-radius:20px;" href="?id=' . urlencode($row['Product_ID']) . '&action=productModal">
                                        <span style="background-color:white;color:green;padding:5px 8px;border-radius:50px;">+</span> Stock</a>';
                                        echo '</td>';
                                        echo '<td>';
                                        echo '<a href="?id=' . urlencode($row['Product_ID']) . '&action=delete" onclick="return confirm(\'Are you sure you want to delete this product?\');">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>';
                                        echo '</td>';
                                        echo '</tr>';
                                        $rowNumber++;
                                    }
                                } else {
                                    echo '<tr><td colspan="9" style="text-align: center;height:100px;"><img src="../img/empty.png" alt="No products available"></td></tr>';
                                }                                
                                echo '</table>';
                                $stmt->close();
                            }
                            $connection->close();
                        ?>
                    </div>
                </div>
            </div>
        </div>
        <?php if($product != null): ?>
        <div class="modal">
            <div class="content">
                <form action="" method="post">
                    <div style="padding:10px;display:flex; justify-content:space-between; align-items:center;">
                        <h2 style="color: #008cff;">Stock Detail</h2>
                        <a href="inventory.php" style="aign-items:center;background-color:#f1f1f1; padding: 3px 6px; border-radius: 50px;"><i class="fas fa-times"></i></a>
                    </div><hr>
                    <input  type="hidden"; name="cost" value="<?= htmlspecialchars($product['Cost_Price']); ?>">
                    <input  type="hidden"; name="price" value="<?= htmlspecialchars($product['Product_Price']); ?>">
                    <input  type="hidden"; name="stock" value="<?= htmlspecialchars($product['Product_Stock']); ?>">
                    <input  type="hidden"; name="id" value="<?= htmlspecialchars($product['Product_ID']); ?>">
                    <div class="input-group">
                        <div style="display:width: 200px;margin-right: 10px;">
                            <label for="">Product Name</label>
                            <div class="input" style="display:flex;">
                                <input type="text" name="name" value="<?= htmlspecialchars($product['Product_Name']); ?>" readonly>
                            </div>
                        </div>
                        <div style="display:width: 200px;margin-right: 10px;">
                            <label for="">On Hand</label>
                            <div class="input" style="display:flex;">
                                <input type="text" name="category" value="<?= htmlspecialchars($product['Product_Stock']); ?>" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="input-group">
                        <div style="display:width: 200px;margin-right: 10px;">
                            <label for="">Available Stock</label>
                            <div class="input" style="display:flex;">
                                <input type="text" name="name" value="<?= htmlspecialchars($product['InStock'] ?? 0); ?>" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="input-group">
                        <div style="display:width: 200px;margin-right: 10px;">
                            <label for="">On Credit</label>
                            <div class="input" style="display:flex;">
                                <input type="text" name="name" value="<?= htmlspecialchars($debt); ?>" readonly>
                            </div>
                        </div>
                        <div style="display:width: 200px;margin-right: 10px;">
                            <label for="">Product Sold</label>
                            <div class="input" style="display:flex;">
                                <input type="text" name="category" value="<?= htmlspecialchars($sold); ?>" readonly>
                            </div>
                        </div>
                    </div><hr>
                    <div style="padding:10px;display:flex; justify-content:space-between; align-items:center;">
                        <h2 style="color: green;">Add New Stock</h2>
                    </div>
                    <div class="input-group">
                        <div style="display:width: 200px;margin-right: 10px;">
                            <label for="">New Stock </label>
                            <div class="input" style="display:flex;">
                                <input type="number" name="newStock" >
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="btn" style="padding: 20px 10px;text-align:end;gap: 10px;">
                        <button type="submit" name="update" style="background-color:#008cff;width:100%;">Add Stock</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

        <?php if ($showModal): ?>
            <div class="modal" id="rfidModal" style="display: flex;">
                <form action="" method="post">
                    <div style="display:flex;align-items:center;gap:10px;padding:10px 0px;">
                        <i style="font-size: 30px; color:orange;" class="fas fa-exclamation-triangle"></i>
                        <p style="font-weight:bold;">Invalid Input Stock</p>
                    </div>
                    <div class="btn">
                        <button style="width:100%;background-color:darkred;">Close</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>