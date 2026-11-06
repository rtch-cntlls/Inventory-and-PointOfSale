<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <title>RECEIPT</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 500px;
            margin: 20px auto;
            padding: 50px;
            border: 1px solid #ddd;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            padding: 8px;
        }
        .total {
            justify-self: end;
            width: 300px;
            text-align: end;
        }
        .print{
            background-color:green;
            padding: 10px;
            color: white;
            font-weight: bold;
            text-decoration: none;
            display: block;
            text-align: center;
            margin: 10px 0px;
        }
        .print:hover{
            background-color: #00a2ff;
        }
        @media print {
            .print {
                display: none;
            }
        }
    </style>
</head>
    <?php
        session_start();
        $receipt = $_SESSION['receipt'];
        $date = date("m-d-Y");
        $items = $receipt['items'] ?? [];
        $change = $receipt['change'] ?? 0;
        $depositAmount = $receipt['totalDeposit'] ?? 0;
        $paidAmount =  $receipt['paidAmount'] ?? 0;
        
        $totalAmount = 0;
        foreach ($items as $item) {
            $totalAmount += $item['total'];
            $cash =  $paidAmount;
            $change = $paidAmount - $totalAmount;
        }
        $receiptId = random_int(10000, 99999);
    ?>

    <body>
        <div style="display:flex; justify-content:space-between;align-items:center;">
            <div>
                <p style="margin:0;">Retail Store</p>
                <p style="margin:0;">Barangay Lutac,</p>
                <p style="margin:0;">City of Naga</p>
            </div>
            <div>
                <img style="width:100px;" src="../img/logo.png" alt="logo">
            </div>
        </div>
        <h2 style="margin:0;color:green;">RECEIPT</h2>
        <div style="display:flex; justify-content:space-between;">
            <div>
                <p>Sold to: N/A</p>
                <p>Address: N/A</p>
            </div>
            <div>
                <p>Receipt #: <?php echo htmlspecialchars($receiptId); ?></p>
                <p>Receipt Date: <?php echo htmlspecialchars($date); ?></p>
            </div>
        </div>
        <table>
            <tr style="background-color:green; color:white;">
                <th style="text-align: center;">QTY</th>
                <th style="width:150px;text-align: left;">Item</th>
                <th style="text-align: right;">Unit Price</th>
                <th style="text-align: right;">Deposit</th>
                <th style="text-align: right;">Subtotal</th>
            </tr>
            <?php foreach ($items as $item): ?>
            <tr>
                <td style="text-align: center;"><?php echo htmlspecialchars($item['quantity']); ?></td>
                <td><?php echo htmlspecialchars($item['product']); ?></td>
                <td style="text-align: right;">₱<?php echo number_format($item['price'], 2); ?></td>
                <td style="text-align: right;">₱<?php echo number_format($item['deposit'], 2); ?></td>
                <td style="text-align: right;">₱<?php echo number_format($item['total'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
        </table><hr style="border: none; border-top: 2px dashed #000;">
        <table>
            <tr>
                <td></td>
                <td></td>
                <td style="width:10px;; text-align: left;">Total</td>
                <td style="width:100px;;text-align: right;font-weight:bold;">₱<?php echo number_format($totalAmount, 2); ?></td>
            </tr>
            <tr>
                <td></td>
                <td></td>
                <td style="text-align: left;">Cash</td>
                <td style="text-align: right;">₱<?php echo number_format($cash, 2); ?></td>
            </tr>
            <tr>
                <td></td>
                <td></td>
                <td style="text-align: left;">Change</td>
                <td style="text-align: right;">₱<?php echo number_format($change, 2); ?></td>
            </tr>
        </table><hr style="border: none; border-top: 2px dashed #000;">
        <div>
            <p style="color:green;">Notes</p>
            <p>Thank you for shopping!</p>
        </div>
        <div style="padding:10px 0px;">
            <a href="#" class="print" onclick="window.print()">Print Receipt</a>
            <a style=" background-color: darkred; "href="pos.php" class="print">Skip</a>
        </div>
    </body>
</html>
