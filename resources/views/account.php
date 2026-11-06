<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/account.css?v=<?php echo time(); ?>">
    <title>Account Setting</title>
</head>
    <?php
        session_start();
        include "../include/navbar.php";
        include "../config/database.php";
        
        if (isset($_SESSION['username'])) {
            $username = $_SESSION['username'];
            $sql = "SELECT Admin_ID, fullname, password, email FROM admin WHERE username = ?";
            $stmt = $connection->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("s", $username);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $id = $row['Admin_ID'];
                    $fullname = $row['fullname']; 
                    $email = $row['email'];  
                    $password = $row['password']; 
                    $imagePath = (!empty($row['Profile']) && file_exists('../action/uploads/' . $row['Profile'])) 
                                            ? '../action/uploads/' . $row['Profile'] 
                                            : '../img/admin.jpg';             
                } 
                $stmt->close();
            }
        }
        
        $editable = false;
        if (isset($_POST['edit'])) {
            $editable = true;
        }
        
        if (isset($_POST['close'])) {
            $editable = false;
        }
        
        if (isset($_POST['save'])) {
            $updatedUsername = $_POST['username'];
            $updatedFullname = $_POST['fname'];
            $updatedEmail = $_POST['email'];

            if (!empty($updatedUsername) && !empty($updatedFullname) && !empty($updatedEmail)) {
                $updateSql = "UPDATE admin SET username = ?, fullname = ?, email = ? WHERE Admin_ID = ?";
                $updateStmt = $connection->prepare($updateSql);
                if ($updateStmt) {
                    $updateStmt->bind_param("sssi", $updatedUsername, $updatedFullname, $updatedEmail, $id);
                    $updateStmt->execute();
                    $updateStmt->close();
                    echo "<script>alert('Account updated successfully! You want to log out?'); window.location.href = '../Index.php';</script>";
                    exit();
                }
            } else {
                echo "<script>alert('Error:');</script>";
            }
        }
    ?>
<body>
    <div class="account-container">
        <div class="account-detail">
            <div class="head">
                <form action="" method="post">
                    <div style="display:flex; justify-content:space-between;">
                        <p style="color: #5b5b5b;padding:0px 10px;">Admin Account</p>
                        <button name="edit" type="submit">Edit</button>
                    </div>
                    <div class="head-content">
                        <div class='profile'>
                            <img src="<?php echo htmlspecialchars($imagePath); ?>" alt="">
                        </div>
                        <div class="detail">
                            <div class="detail-group">
                                <div style="width:50%;">
                                    <label for="" style="color: #5b5b5b;">Username</label>
                                    <div class="input">
                                        <input type="text" disabled value="<?php echo $username ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="detail-group" style="display:flex;">
                                <div style="width:50%;">
                                    <label for="" style="color: #5b5b5b;">Full Name</label>
                                    <div class="input">
                                        <input type="text" disabled value="<?php echo $fullname ?>">
                                    </div>
                                </div>
                                <div style="width:50%;">
                                    <label for="" style="color: #5b5b5b;">Email Address</label>
                                    <div class="input">
                                        <input type="text" disabled value="<?php echo $email ?>">
                                    </div>
                                </div>
                            </div>
                        </div>  
                    </div>
                </form>
            </div>
        </div>

        <?php if ($editable): ?>
            <div class="account-detail">
                <div class="head">
                    <form action="" method="post">
                        <div style="display:flex; justify-content:space-between;">
                            <p style="color: #5b5b5b;padding:0px 10px;">Admin Account</p>
                            <div>
                                <button name="save" type="submit" style="background-color:green;">Save</button>
                                <button name="close" type="submit" style="background-color:darkred;">Cancel</button>
                            </div>
                        </div>
                        <div class="head-content">
                            <div class='profile'>
                                <img src="<?php echo htmlspecialchars($imagePath); ?>" alt="">
                            </div> 
                            <div class="detail">
                                <div class="detail-group">
                                    <div style="width:50%;">
                                        <label for="" style="color: #5b5b5b;">Username</label>
                                        <div class="input">
                                            <input type="text" value="<?php echo $username ?>" name="username">
                                        </div>
                                    </div>
                                </div>
                                <div class="detail-group" style="display:flex;">
                                    <div style="width:50%;">
                                        <label for="" style="color: #5b5b5b;">Full Name</label>
                                        <div class="input">
                                            <input type="text" value="<?php echo $fullname ?>" name="fname">
                                        </div>
                                    </div>
                                    <div style="width:50%;">
                                        <label for="" style="color: #5b5b5b;">Email Address</label>
                                        <div class="input">
                                            <input type="email" value="<?php echo $email ?>" name="email">
                                        </div>
                                    </div>
                                </div>
                            </div>  
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
