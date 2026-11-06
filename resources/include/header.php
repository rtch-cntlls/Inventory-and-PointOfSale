<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <title>header</title>
</head>
    <style>
        .container{
            position: relative;
            left: 180px;
            width: calc(100% - 180px);
        }
        .dashboard-header{
            background-color: #fff;
            padding: 12px;
            margin: 20px;
            border-radius: 10px;
        }
        .btn button{
            font-size: 15px;
            padding: 10px 20px;
            border: none;
            gap: 10px;
            border-radius: 5px;
            color: white;
            align-items: center;
            display: flex;
        }
        .btn span{
            font-size: 12px;
        }
    </style>
<body>
    <?php
        session_start();   
        include "../include/navbar.php";
        include "../config/database.php";
    ?>
    <div class="container">
        <div class="dashboard-header">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <h3>Quick Actions</h3>
                <div style="display:flex;align-items:center;">
                    <?php                
                        if (isset($_SESSION['username'])) {
                            $username = $_SESSION['username'];
                            $sql = "SELECT fullname, email FROM admin WHERE username = ?";
                            $stmt = $connection->prepare($sql);
                            if ($stmt) {
                                $stmt->bind_param("s", $username);
                                $stmt->execute();
                                $result = $stmt->get_result();

                                if ($result->num_rows > 0) {
                                    $row = $result->fetch_assoc();
                                    $fullname = $row['fullname']; 
                                    $email = $row['email'];  
                                    $firstLetter = strtoupper($fullname[0]);
                                    echo "<div style='padding: 5px 9px; background-color: #008cff; 
                                    margin: 0px 7px; border-radius: 50px; font-weight: bold;color:#fff;font-size:14px;'
                                    >$firstLetter</div>";
                                    echo "<span style='font-size: 12px;'><strong>$fullname</strong><p style='color:#757575;'>$email</p></span>";
                                } else {
                                    echo "User not found.";
                                }
                                $stmt->close();
                            }
                        }
                    ?>
                </div>
            </div>
            <div class="btn" style="display:flex;justify-content:space-between; align-items:center;">
                <div style="padding: 10px 0px;display:flex;gap:20px;">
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
                    <a href="../view/rfid.php">
                        <button style="background-color: #232946;">
                            <i style="margin:0;padding:0;" class='bx bx-scan'></i>
                            <span>RFID Scan for Debt</span>
                        </button>
                    </a>
                </div>
               <div>
                    <a href="../LogOut.php" style="padding: 0px 35px;">
                        <i style="margin:0;padding:0;" class="fas fa-sign-out-alt"></i>
                        <span> Logout</span>        
                    </a>
               </div>
            </div>
        </div>
    </div>
</body>
</html>