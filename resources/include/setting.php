<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/setting.css?v=<?php echo time(); ?>">
    <title>System Setting</title>
</head>
<body style="background-color:#ebebeb;">
    <?php
        include "../include/navbar.php";
        include "../config/database.php";
    ?>
        <div class="container">
            <div class="setting">
                <div class="setting-nav">
                    <li><a href="../view/account.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'account.php' ? 'settings' : ''; ?>">
                        Account Settings
                    </a></li>
                    <li><a href="../view/store.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'store.php' ? 'settings' : ''; ?>">
                        Store Settings
                    </a></li>
                </div>
            </div>
        </div>
</body>
</html>