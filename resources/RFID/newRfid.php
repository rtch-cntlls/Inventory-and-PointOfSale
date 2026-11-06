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

        if (isset($_POST['new'])) {
            $rfid_number = ($_POST['rfid']);
            $rfid = 'admin';

            $check_query = "SELECT * FROM rfid WHERE rfid_number = ?";
            $stmt_check = mysqli_prepare($connection, $check_query);
            mysqli_stmt_bind_param($stmt_check, "i", $rfid_number);
            mysqli_stmt_execute($stmt_check);
            $result_check = mysqli_stmt_get_result($stmt_check);

            if (mysqli_num_rows($result_check) > 0) {
                echo "<script>alert('RFID card is already in used.');</script>";
            } else {
                $insert = "INSERT INTO rfid (rfid_Name, rfid_number) VALUES (?, ?)";
                $stmt = mysqli_prepare($connection, $insert);
                mysqli_stmt_bind_param($stmt, "si", $rfid, $rfid_number);
                $result = mysqli_stmt_execute($stmt);

                if ($result) {
                    echo "<script>
                            alert('Registration Successful');
                            window.location.href = 'loginRfid.php';
                        </script>";
                    exit;
                } 
            }
            mysqli_stmt_close($stmt_check);
            mysqli_close($connection);
        }
    ?>
    <main>
        <div class="container">
            <div class="back">
                <a href="loginRfid.php"><i class="fas fa-times"></i></a>
            </div>
            <div class="logo">
                <img src="../img/logo.png" alt="logo" style="width:80px;">
                <h2>Store Portal</h2>
            </div>
            <form action="" method="post" id="rfid-login">
                <div class="input-group" style="display: flex; flex-direction: column; align-items: center; 
                justify-content: center; padding:10px 50px 100px 50px;">
                    <label for="rfid" style="font-weight:bold;color:rgb(2, 185, 66);">REGISTER NEW RFID CARD</label>
                    <div class="input" style="position: relative; width: 200px;">
                        <input type="number" name="rfid" autofocus 
                            style="width: 90%; height: 50px; position: relative; z-index: 1;">
                        <div style="position: absolute; top: 0; left: 0; z-index: 2; width: 100%; height: 100%;">
                            <img style="width: 100%;" src="../img/scan2.jpg" alt="Scan your RFID">
                        </div>
                    </div>
                    <?php if (!empty($error['password'])): ?>
                        <p class="error"><?php echo $error['password']; ?></p>
                    <?php endif; ?>
                </div>
                <div class="btn">
                    <div>
                        <button name="new" type="submit" style="display:none;background-color:rgb(30, 120, 61);">Register New Card</button>
                    </div>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
