<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../style/inventory.css?v=<?php echo time(); ?>">
    <title></title>
</head>
<body>
    <?php 
        include "../include/navbar.php";
        include "../config/database.php";
    ?>
   <div class="container">
        <div class="header">
            <div style="width:250px;">
                <div style="justify-content:space-between;display:flex;padding:10px;">
                    <a style="font-weight: bold;" href="product.php">
                        PRODUCT
                    </a>
                    <a  style="font-weight: bold;" href="category.php">
                        CATEGORY
                    </a>
                </div>
            </div>
            <div class="btn" style="display: flex;gap: 20px;">
                <a href="../action/add-product.php">
                    <button style="background-color:  #008cff;">
                        <i style="margin:0;padding:0;" class="fas fa-box"></i>
                        <span>Add Product</span>
                    </button>
                </a>
                <a href="../action/add-category.php">
                    <button style="background-color: green;">
                        <i style="margin:0;padding:0;" class='bx bxs-category'></i>
                        <span>Add Category</span>
                    </button>
                </a>
            </div>
        </div>
   </div>
</body>
</html>