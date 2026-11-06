<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revenue Percentage by Product</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div style="margin: 20px;">
       <div style="">
            <h2>Revenue Percentage by Product</h2>
            <div style="width:300px;">
                <canvas id="revenueDoughnutChart" width="400" height="200" ></canvas>
            </div>
       </div>
    </div>

    <?php
        include "../config/database.php";
        $sql = "
            SELECT 
                Product_Sold,
                SUM(Quantity_Sold * Selling_Price) AS TotalRevenue
            FROM sales
            GROUP BY Product_Sold
        ";

        $result = mysqli_query($connection, $sql);
        $products = [];
        $revenues = [];
        $totalRevenue = 0;

        if (mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $products[] = $row['Product_Sold'];
                $revenues[] = $row['TotalRevenue'];
                $totalRevenue += $row['TotalRevenue']; 
            }
        }
        $revenuePercentage = array_map(function($revenue) use ($totalRevenue) {
            return ($revenue / $totalRevenue) * 100;
        }, $revenues);
        $productsJson = json_encode($products);
        $revenuePercentageJson = json_encode($revenuePercentage);

        mysqli_close($connection);
    ?>

    <script>
        const labels = <?php echo $productsJson; ?>;
        const data = <?php echo $revenuePercentageJson; ?>;

        const ctx = document.getElementById('revenueDoughnutChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Revenue Percentage',
                    data: data,
                    backgroundColor: [
                        'rgba(250, 81, 117, 0.2)',
                        'rgba(33, 162, 248, 0.2)',
                        'rgba(250, 199, 71, 0.2)',
                        'rgba(75, 192, 192, 0.2)',
                        'rgba(153, 102, 255, 0.2)',
                        'rgba(255, 159, 64, 0.2)'
                    ],
                    borderColor: [
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 206, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(153, 102, 255, 1)',
                        'rgba(255, 159, 64, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(tooltipItem) {
                                return tooltipItem.label + ': ' + tooltipItem.raw.toFixed(2) + '%';
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>
