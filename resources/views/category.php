<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/inventory.css?v=<?php echo time(); ?>">

    <title>Add Product</title>
</head>
<body>
    <?php
        include '../include/navbar.php';
        include '../config/database.php';
        include "../include/productnav.php";
    ?>
    <div class="container">
            <div class="category-container">
                <div class="category">
                    <?php
                            $card = "SELECT 
                                    c.Category_Name, 
                                    c.Category_Img, 
                                COUNT(p.Product_Category) AS ProductCount
                                FROM category c
                                LEFT JOIN product p ON c.Category_Name = p.Product_Category
                                GROUP BY c.Category_Name, c.Category_Img";
                            $result = $connection->query($card);

                            if ($result && $result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                $imagePath = (!empty($row['Category_Img']) && file_exists('../action/uploads/' . $row['Category_Img'])) 
                                ? '../action/uploads/' . $row['Category_Img']: '../img/placeholder.png'; 
                                echo "<div class='category-card'>"; 
                                echo "<div style='text-align:end;width:100%;'>
                                <p style='font-size:16px;font-weight:bold;color:#b60a0a;'>" . $row['ProductCount'] . "</p>
                                </div>";
                                echo "<img src='" . htmlspecialchars($imagePath) . "' alt='" . htmlspecialchars($row['Category_Name']) . "'>";
                                echo "<p style='font-size:15px;font-weight:bold;color:green;'>" . htmlspecialchars($row['Category_Name']) . "</p>";
                                echo "</div>";
                            }
                        }else{
                            echo "<div style='text-align:center;width:1000px;'>
                                <img src='../img/empty.png' alt='No products available'>
                                <p>No Category</p>
                            </div>";
                        }
                    ?>  
                </div>
            </div>
    </div>
</body>
</html>