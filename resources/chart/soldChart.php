<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div style="padding:10px; margin-top: 20px;">
        <h3>Product Sold Chart</h3>
        <div style="width:100%;">
            <canvas id="salesChart" width="600" height="200" style="margin: 0px 50px;"></canvas>
        </div>
    </div>
    <?php
    include "../config/database.php";

        $sql = "SELECT Product_Sold, SUM(Quantity_Sold) AS Total_Sold FROM sales GROUP BY Product_Sold";
        $result = mysqli_query($connection, $sql);

        $productName = [];
        $sold = [];

        if (mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $productName[] = $row['Product_Sold'];
                $sold[] = $row['Total_Sold'];
            }
        }

        $product = json_encode($productName);
        $sales = json_encode($sold);
    ?>

    <script>
        const labels = <?php echo $product; ?>;
        const data = <?php echo $sales; ?>;
        const ctx = document.getElementById('salesChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Product Sold',
                    data: data,
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>
