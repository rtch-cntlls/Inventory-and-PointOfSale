<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <title>Add Product</title>
</head>
<body style="background-color:#ebebeb;">
    <?php
        include "../include/navbar.php";
        include "../config/database.php";
        $errors = []; 
        $category = '';
        function validate($condition, $message, &$errors, $key){
            if($condition){
                $errors[$key] = $message;
            }
        }
        if(isset($_POST['add']) && isset($_FILES['cimg'])){
            $category = ($_POST['category']);
            $imagecategory = $_FILES['cimg']['name'];

            $targetDir = "uploads/";
            $targetFile2 = $targetDir . basename($imagecategory);
            if (!file_exists($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            validate(empty($category), "Category Name is required.", $errors, 'category');

            if(empty($errors)){
                if (!empty($imagecategory) && !move_uploaded_file($_FILES['cimg']['tmp_name'], $targetFile2)) {
                    $errors['cimg'] = "Failed to upload category image.";
                }
                    $insert = "INSERT INTO category (Category_Name, Category_Img) VALUES (?,?)";
                    $ins = mysqli_prepare($connection, $insert);
                    if($ins){
                        mysqli_stmt_bind_param($ins, "ss", $category, $imagecategory);
                        if(mysqli_stmt_execute($ins)){
                            header("Location: " . $_SERVER['PHP_SELF']);
                            exit; 
                        }
                        mysqli_stmt_close($ins);
                    }
              
                }
            }
        if(isset($_POST['delete'])){
            $categoryId = $_POST['category_id'];
            $deleteQuery = "DELETE FROM category WHERE Category_ID = ?";
            $stmt = $connection->prepare($deleteQuery);
            $stmt->bind_param('i', $categoryId);

            if ($stmt->execute()) {
                echo "<script>alert('Category deleted successfully');</script>";
            } else {
                echo "<script>alert('Failed to delete category');</script>";
            }
            $stmt->close();
        }
        if(isset($_POST['back'])){
            header("Location: ../view/category.php");
        }
    ?>
    <main>
        <div class="container">
            <div class="content">
                <div class="category">
                    <form action="" method="post" enctype="multipart/form-data" class="form">
                        <h2>Add New Category</h2>
                        <div class="input-group">
                            <div style="width: 310px;">
                                <label for="">Category Name</label>
                                <div class="input" style="display:flex;">
                                    <input type="text" name="category" value="<?php echo htmlspecialchars($category); ?>">
                                </div>
                                <?php if (!empty($errors['category'])): ?>
                                    <p class="error"><?php echo $errors['category']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="input-group">
                            <div>
                                <label for="">Category Image</label>
                                <div class="input" style="display:flex;">
                                    <input type="file" name="cimg" style="width:100%;">
                                </div>
                            </div>
                        </div><hr>
                        <div class="btn" style="padding: 20px 0px;text-align:center;gap: 10px;">
                            <button type="submit" name="back" style="background-color:#e74141;width:150px;">Cancel</button>
                            <button type="submit" name="add" style="background-color:#008cff;width:150px;">Add Product</button>
                        </div>
                    </form>
                    <div class="categoryList">
                        <div class="category-container">
                            <h2>Category List</h2>
                            <div style="overflow:hidden;overflow-y: scroll;height: 230px;padding:10px;">
                                <?php
                                    $card = "SELECT Category_ID, Category_Name, Category_Img  FROM category";
                                    $result = $connection->query($card);

                                    if ($result) {
                                        $count = 1;
                                        while ($row = $result->fetch_assoc()) {
                                            $imagePath = (!empty($row['Category_Img']) && file_exists('../action/uploads/' . $row['Category_Img'])) 
                                            ? '../action/uploads/' . $row['Category_Img'] 
                                            : '../img/placeholder.png'; 
                                            echo "<div class='category-card'>"; 
                                            echo "<p style='padding:0px 0px 0px 20px;font-weight:bold;'> $count. </p>";
                                            echo "<img src='" . htmlspecialchars($imagePath) . "' alt='" . htmlspecialchars($row['Category_Name']) . "'>";
                                            echo "<p style='font-size:15px;font-weight:bold;color:green;'>" . htmlspecialchars($row['Category_Name']) . "</p>";
                                            echo "<form method='POST'>";
                                            echo "<input type='hidden' name='category_id' value='" . htmlspecialchars($row['Category_ID']) . "'>";
                                            echo "<button type='submit' name='delete' style='border:none;justify-self: end;'><i class='fas fa-trash' style='font-size:18px;'></i></button>";
                                            echo "</form>";
                                            echo "</div>";
                                            $count++;
                                        }
                                    }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
