<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="style.css">
    <title>Store Portal</title>
</head>
<body>
    <?php
        session_start();
        include "../config/database.php";

        if(isset($_POST['rfidlogin'])){
            $rfid_number = $_POST['rfid']; 

            $selectRfid = "SELECT rfid_number FROM rfid WHERE rfid_number=?";
            $stmt = mysqli_prepare($connection, $selectRfid);
            mysqli_stmt_bind_param($stmt, "i", $rfid_number); 
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if(mysqli_num_rows($result) > 0) { 
                echo "<script>
                        alert('Log In Successful. Press OK to continue');
                        window.location.href = '../view/dashboard.php';
                    </script>";
                exit();
            } else {
                $error = 'Invalid RFID card.';
            }
        }

        if (isset($_POST['newrfid'])) {
            header("Location: newRfid.php");
            exit();
        }
    ?>

    <main>
        <div class="container">
        <div class="back">
            <a href="../Index.php"><i class="fas fa-times"></i></a>
        </div>
        <div class="logo">
            <img src="../img/logo.png" alt="logo" style="width:80px;">
            <h2>Store Portal</h2>
        </div>
        <form action="" method="post" id="rfid-login">
            <div class="input-group" style="display: flex; flex-direction: column; align-items: center; 
            justify-content: center; padding:10px 50px 50px 50px;">
                <label for="rfid" style="font-weight:bold;color:rgb(0, 106, 227);">SCAN YOUR RFID</label>
                <?php if (!empty($error)): ?>
                    <p class="error"><?php echo $error; ?></p>
                <?php endif; ?>
                <div class="input" style="position: relative; width: 200px;">
                    <input type="password" name="rfid" autofocus 
                        style="width: 100%; height: 50px; position: relative; z-index: 1;">
                    <div style="position: absolute; top: 0; left: 0; z-index: 2; background-color: black; width: 100%; height: 100%;">
                        <img style="width: 100%;" src="../img/scan.jpg" alt="Scan your RFID">
                    </div>
                </div>
            </div>
            <div class="btn">
                <div>
                    <button type="submit" name="rfidlogin" style="background-color:rgb(33, 108, 132); display: none;">SCAN RFID</button>
                </div>
                <div class="div">
                    <hr> or <hr>
                </div>
                <div>
                    <button name="newrfid" type="submit" style="background-color:rgb(30, 120, 61);">Register New Card</button>
                </div>
            </div>
        </form>
    </div>
    </main>
</body>
</html>
