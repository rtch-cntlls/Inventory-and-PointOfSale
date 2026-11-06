<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        * {
            padding: 0;
            margin: 0;
            font-family: sans-serif;
            text-decoration: none;
            list-style: none;
            outline: none;
        }
        body {
            background-color: #ebebeb;
        }
        .nav {
            position: fixed;
            left: 0;
            background-color: white;
            top: 0;
            bottom: 0;
            width: 180px;
            height: 100%;
            box-shadow: 0px 0px 15px #c3c2c2;
        }
        .logo {
            display: flex;
            align-items: center;
            padding: 20px 40px;
            color: black;
        }
        .logo img {
            width: 40px;
        }
        li a {
            padding: 5px 25px;
            margin: 5px 0px;
            display: flex;
            font-size: 15px;
            color: #5b5b5b;
            align-items: center;
        }
        .active {
            background-color: #008cff;
            color: white;
        } 
        a i{
            padding: 5px;
            margin: 5px;
        }
    </style>
</head>
<body>
    <div class="nav">
        <div class="logo">
            <img src="../img/logo.png" alt="logo">
            <h2>Store</h2>
        </div>
        <li><a href="../view/dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-pie"></i><span>Dashboard</span>
        </a></li>
        <li><a href="../view/pos.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'pos.php' ? 'active' : ''; ?>">
            <i class="fas fa-cash-register"></i> POS
        </a></li>
        <li><a href="../view/inventory.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'inventory.php' ? 'active' : ''; ?>">
            <i class="fas fa-boxes"></i>  Inventory
        </a></li>
        <li><a href="../view/product.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'product.php' ? 'active' : ''; ?>">
            <i class="fas fa-box"></i>  Product
        </a></li>
        <li><a href="../view/sales.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'sales.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i> Sales
        </a></li>
        <li><a href="../view/debt.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'debt.php' ? 'active' : ''; ?>">
            <i class="fas fa-coins"></i> Debt
        </a></li>
        <li><a href="../view/account.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'setting.php' ? 'active' : ''; ?>">
            <i class="fas fa-sliders-h"></i> Settings
        </a></li><hr>
        <li><a href="../LogOut.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'Index.php' ? 'active' : ''; ?>">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a></li>
    </div>
</body>
</html>
