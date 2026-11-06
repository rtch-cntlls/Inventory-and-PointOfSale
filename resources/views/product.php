<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/inventory.css?v=<?php echo time(); ?>">
    <title>Products</title>
</head>
<body>
    <?php 
        include "../include/navbar.php";
        include "../config/database.php";
        include "../include/productnav.php";
    ?>
    <div class="container">
        <div class="product-container">
            <div class="search">
                <form method="GET" action="" style="display:flex;justify-content:space-between;width:100%;">
                    <input style="background-color:white;" autofocus type="search" name="search" placeholder="Search" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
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
            <div class="product">
                <?php
                    $searchQuery = isset($_GET['search']) ? "%" . $_GET['search'] . "%" : "%";
                    $card = "SELECT * FROM product WHERE Product_Name LIKE ?";
                    if (!empty($selectedCategory)) {
                        $card .= " AND Product_Category = ?";
                    }

                    if ($stmt = $connection->prepare($card)) {
                        if (!empty($selectedCategory)) {
                            $stmt->bind_param("ss", $searchQuery, $selectedCategory);
                        } else {
                            $stmt->bind_param("s", $searchQuery);
                        }
                        $stmt->execute();
                        $result = $stmt->get_result();

                        if ($result && $result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                $productID = htmlspecialchars($row['Product_ID']);
                                $productName = htmlspecialchars($row['Product_Name']);
                                $productPrice = htmlspecialchars($row['Product_Price']);
                                $imagePath = (!empty($row['Product_Img']) && file_exists('../action/uploads/' . $row['Product_Img']))
                                    ? '../action/uploads/' . $row['Product_Img']
                                    : '../img/placeholder.png';

                                echo "<form method='POST' action=''>";
                                echo "<input type='hidden' name='selectedProductID' value='$productID'>";
                                echo "<button type='submit' style='all: unset; cursor: pointer;'>";
                                echo "<div style='align-items:center;display:flex; justify-content:space-between; width:290px;'>";
                                echo "<div>";
                                echo "<p style='font-size:15px;font-weight:bold;color:#000;padding:5px 0px;'>$productName</p>";
                                echo "<p style='font-size:15px;color: #5b5b5b;'>Price: ₱ <span style='font-size:15px;font-weight:bold;'>$productPrice</span></p>";
                                echo "</div>";
                                echo "<div style='justify-self:end;'>";
                                echo "<img src='$imagePath' alt='$productName' style='width: 80px;  object-fit: cover;'>";
                                echo "</div>";
                                echo "</div>";
                                echo "</button>";
                                echo "</form>";
                            }
                        } else {
                            echo "<div style='text-align:center;width:1000px;'>
                                    <img src='../img/empty.png' alt='No products available'>
                                    <p>No Products</p>
                                  </div>";
                        }

                        $stmt->close();
                    } else {
                        echo "<p>Error preparing the statement.</p>";
                    }
                ?>
            </div>
            <?php
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selectedProductID'])) {
                    $selectedProductID = $_POST['selectedProductID'];

                    $productQuery = "SELECT * FROM product WHERE Product_ID = ?";
                    if ($stmt = $connection->prepare($productQuery)) {
                        $stmt->bind_param("s", $selectedProductID);
                        $stmt->execute();
                        $productResult = $stmt->get_result();

                        if ($productResult && $productResult->num_rows > 0) {
                            $product = $productResult->fetch_assoc();
                            $productName = $product['Product_Name'];
                            $productPrice = number_format($product['Product_Price'], 2);
                            $cost = number_format($product['Cost_Price'], 2);
                            $profit = number_format($product['Profit'], 2);
                            $category = $product['Product_Category'];
                            $description = $product['Description'];
                            $stock = $product['Product_Stock'];

                            $imagePath = (!empty($product['Product_Img']) && file_exists('../action/uploads/' . $product['Product_Img']))
                            ? '../action/uploads/' . $product['Product_Img']
                            : '../img/placeholder.png';

                            echo "<div style='position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; 
                            background-color: rgba(0, 0, 0, 0.5); display: flex; justify-content: center; align-items: center;'>";
                            echo "<div style='background-color: #fff; padding: 10px; border-radius: 10px; text-align: center; width: 700px;'>";
                            echo "<form method='POST' action='' style='text-align:end;padding:10px 0px;'>"; 
                            echo "<button type='submit' style='background-color: darkred; color: #fff; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>Close</button>";
                            echo "</form><hr>";
                            echo "<div style='display:flex;gap:50px;padding:10px;'>
                            <div>
                                <img src='$imagePath' alt='$productName' style='width:100px;'>
                                <h3 style='margin: 20px 0 10px;'>$productName</h3>
                            </div>
                            <div style='padding:10px 0px;text-align:start;'>
                                <p style='margin-bottom:20px'>Product Category: <span style='font-weight:bold;'>$category</span></p>
                                <p style='margin-bottom:20px'>Selling Price: <span style='font-weight:bold;color:green;'>₱ $productPrice</span></p>
                                <p style='margin-bottom:20px'>Cost Price: <span style='font-weight:bold;color:darkred;'>₱ $cost</span></p>
                                <p style='margin-bottom:20px'>Description: <span style='font-weight:bold;'> $description</span></p>
                            </div>
                            <div style='padding:10px 0px;text-align:start;'>
                                <p style='margin-bottom:20px'>Product On hand: <span style='font-weight:bold;'>$stock</span></p>
                                <p style='margin-bottom:20px'>Net Income: <span style='font-weight:bold;color:darkred;'>₱ $profit</span></p>
                            </div>
                            </div><hr>";
                            echo "</div>";
                            echo "</div>";
                        }
                        $stmt->close();
                    }
                }
            ?>
        </div>
    </div>
</body>
</html>
