<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/debt.css?v=<?php echo time(); ?>">
    <title>Debt Management</title>
</head>
<body>
    <?php 
        session_start();
        include "../config/database.php";
        include "../include/navbar.php";
        
        $showModal = false;
        if (isset($_GET['open_modal'])) {
            $showModal = true; 
        }
        if (isset($_POST['scan'])) {
            $rfid = $_POST['rfid']; 
            $_SESSION['rfid'] = $rfid;
            $query = "SELECT * FROM debt WHERE RFID_Number = ?";
            $stmt = $connection->prepare($query); 
            $stmt->bind_param("s", $rfid);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                header("Location: ../action/debt-detail.php");
                exit;
            } else {
                $error = "RFID does not exist.";
            }
        }
    ?>
    <main>
        <div class="container">
            <div class="action">
                <form action="" method="post" style="background-color:white;padding:10px;">
                    <div>
                        <a href="dashboard.php" style="font-size:30px;">&times;</a>
                    </div>
                    <div class="modal-content" style="height:250px;">
                        <div class="pay" style="display:flex; justify-content:center; align-items:center;color:green;">
                            <h3>Scan Your RFID Card</h3>
                        </div>
                        <div class="input-group" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding:10px 50px 50px 50px;">
                            <?php if (!empty($error)): ?>
                                <p class="error" style="color:red;"><?php echo $error; ?></p>
                            <?php endif; ?>
                            <div class="input" style="position: relative; width: 200px;">
                                <input type="password" name="rfid" autofocus style="width: 10%; height: 50px; position: relative; z-index: 1;">
                                <div style="position: absolute; top: 0; left: 0; z-index: 2;width: 100%; height: 100%;">
                                    <img style="width: 100%;" src="../img/rfid.jpg" alt="Scan your RFID">
                                </div>
                            </div>
                        </div>
                        <div class="btn" style="padding: 0px 10px;display:none;">
                            <button type="submit" name="scan" style="background-color:green; width:100%;">RFID</button>
                        </div>
                    </div>
                </form>
            </div>      
        </div>
    </main>
</body>
</html>