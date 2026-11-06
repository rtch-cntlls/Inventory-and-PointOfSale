<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <title>Document</title>
    <style>
        .container{
            position: relative;
            left: 180px;
            width: calc(100% - 180px);
        }
        .sales{
            margin: 20px 20px 0px 20px;
            border-radius: 10px;
            box-shadow: 0px 0px 5px #c4c3c3;
        }
        .sales-nav{
            background-color: #fff;
            padding: 20px 50px;
            font-weight: bold;
            display: flex;
            flex-wrap: wrap;
            gap: 0px 50px;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <?php 
        include "../include/navbar.php";
        include "../config/database.php";
    ?>
    <div class="container">
        <div class="sales">
            <div class="sales-nav">
                <a href="sales.php">SALES OVERVIEW</a>
                <a  href="sales-tracking.php" >SALES TRACKING</a>
                <a  href="report.php" >SALES REPORT</a>
                <a  href="debt-overview.php" >DEBT OVERVIEW</a>
                <a  href="debt-history.php" >HISTORY</a>
            </div>
        </div>
    </div>
</body>
</html>