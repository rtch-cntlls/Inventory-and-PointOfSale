<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/Global.css?v=<?php echo time(); ?>">
    <title>Add Product</title>
</head>
<body style="background-color:#ebebeb;">
    <?php
        include "../include/navbar.php";
        include "../config/database.php";
        $errors = []; 
        $name = $category = $price = $stock = $cost ='';
        function validate($condition, $message, &$errors, $key){
            if($condition){
                $errors[$key] = $message;
            }
        }
        if(isset($_POST['add']) && isset($_FILES['pimg'])){
            $name = ($_POST['name']);
            $category = ($_POST['category']);
            $price = floatval($_POST['price']);
            $cost = floatval($_POST['cost']);
            $stock = intval($_POST['stock']);
            $profit =  ($price - $cost) * $stock;
            $imageproduct = $_FILES['pimg']['name'];
            $description = ($_POST['description']);
            if(empty($description)){
                $description = "No description.";
            }
            $targetDir = "uploads/";
            $targetFile1 = $targetDir . basename($imageproduct);
            if (!file_exists($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            validate(empty($name), "Product name is required.", $errors, 'name');
            validate(empty($category), "Category is required.", $errors, 'category');
            validate(empty($price) || !is_numeric($price) || $price <= 0, "Selling Price is required.", $errors, 'price');
            validate(empty($cost) || !is_numeric($cost) || $price <= 0, "Cost Price is required.", $errors, 'cost');
            validate(empty($stock) || $stock < 0, "Stock is required.", $errors, 'stock');

            if(empty($errors)){
                if (!empty($imageproduct) && !move_uploaded_file($_FILES['pimg']['tmp_name'], $targetFile1)) {
                    $errors['pimg'] = "Failed to upload product image.";
                }
                    $insert = "INSERT INTO product (Product_Name, Product_Category, Product_Price, Cost_Price, Profit, 
                    Product_Stock, InStock, Product_Img, Description) VALUES ( ?,?,?,?,?,?,?,?,?)";
                    $ins = mysqli_prepare($connection, $insert);
                    if($ins){
                        mysqli_stmt_bind_param($ins, "ssdidiiss", $name, $category, $price, $cost, $profit  ,$stock ,$stock, $imageproduct, $description);
                        if(mysqli_stmt_execute($ins)){
                            header("Location: ../view/inventory.php"); 
                            exit();
                        }
                        mysqli_stmt_close($ins);
                    }
              
                }
            }
        if(isset($_POST['back'])){
            header("Location: ../view/product.php");
        }
    ?>
    <main>
        <div class="container">
            <div class="content">
                <form action="" method="post" enctype="multipart/form-data">
                    <div style="padding:10px;">
                        <h2 style="color: #008cff;">Add New Product</h2>
                    </div><hr>
                    <div class="input-group">
                        <div style="width: 200px;margin-right: 10px;">
                            <label for="">Name</label>
                            <div class="input" style="display:flex;">
                                <input type="text" name="name" value="<?php echo htmlspecialchars($name); ?>">
                            </div>
                            <?php if (!empty($errors['name'])): ?>
                                <p class="error"><?php echo $errors['name']; ?></p>
                            <?php endif; ?>
                        </div>
                        <div style="width: 200px;margin-right: 10px;">
                            <label for="">Category</label>
                            <?php
                                $categoryQuery = "SELECT Category_Name FROM category";
                                $categoryResult = $connection->query($categoryQuery);
                                $selectedCategory = isset($_GET['category']) ? $_GET['category'] : '';
                            ?>
                            <select name="category">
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
                            <?php if (!empty($errors['category'])): ?>
                                <p class="error"><?php echo $errors['category']; ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="input-group">
                        <div style="width: 200px;margin-right: 10px;">
                            <label for="">Cost Price</label>
                            <div class="input" style="display:flex;">
                                <input type="number" name="cost" value="<?php echo htmlspecialchars($cost); ?>">
                            </div>
                            <?php if (!empty($errors['cost'])): ?>
                                <p class="error"><?php echo $errors['cost']; ?></p>
                            <?php endif; ?>
                        </div>
                        <div style="width: 200px;margin-right: 10px;">
                            <label for="">Seeling Price</label>
                            <div class="input" style="display:flex;">
                                <input type="number" name="price" value="<?php echo htmlspecialchars($price); ?>">
                            </div>
                            <?php if (!empty($errors['price'])): ?>
                                <p class="error"><?php echo $errors['price']; ?></p>
                            <?php endif; ?>
                        </div>
                        <div style="width: 200px;margin-right: 10px;">
                            <label for="">Stock</label>
                            <div class="input" style="display:flex;">
                                <input type="number" name="stock" value="<?php echo htmlspecialchars($stock); ?>">
                            </div>
                            <?php if (!empty($errors['stock'])): ?>
                                <p class="error"><?php echo $errors['stock']; ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="input-group">
                        <div style="width: 200px;margin-right: 10px;">
                            <label for="">Description</label>
                            <div class="input" style="display:flex;width:400px;">
                                <textarea name="description" id=""></textarea>
                            </div>
                        </div>
                    </div>
                    <div style="padding:10px;">
                        <h2>Optional</h2>
                    </div><hr>
                    <div class="input-group">
                        <div style="display:flex;gap:30px;width: 100%;margin-right: 10px;">
                            <div>
                                <label for="">Product Image</label>
                                <div class="input" style="display:flex;">
                                    <input type="file" name="pimg">
                                </div>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="btn" style="padding: 20px 20px;text-align:end;gap: 10px;">
                        <button type="submit" name="back" style="background-color:#e74141;width:150px;">Cancel</button>
                        <button type="submit" name="add" style="background-color:#008cff;width:150px;">Add Product</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
