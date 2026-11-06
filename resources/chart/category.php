<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="shortcut icon" href="../img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../style/sales.css?v=<?php echo time(); ?>">
    <title>Sales Overview - Product Category Contributions</title>
</head>
<body>
    <?php 
        include "../config/database.php";
        $sql = "SELECT Category, SUM(Quantity_Sold) AS total_quantity
        FROM sales
        GROUP BY Category;";
        $result = $connection->query($sql);

        $categories = [];
        $quantityData = []; 

        while ($row = $result->fetch_assoc()) {
            $categories[] = $row['Category'];
            $quantityData[] = $row['total_quantity'];
        }

        $sql = "SELECT Category, SUM(Selling_Price * Quantity_Sold) AS total_sales
        FROM sales
        GROUP BY Category;";
        $result = $connection->query($sql);

        $categories = [];
        $salesData = [];

        while ($row = $result->fetch_assoc()) {
            $categories[] = $row['Category'];
            $salesData[] = $row['total_sales'];
        }
    ?>

    <div style="padding:10px; margin-top: 0px;">
        <div style="display: flex; justify-content: space-around;">
            <div style="width: 50%; padding: 10px;">
                <canvas id="categoryChart" width="200" height="100"></canvas>
                <h3 style="text-align:center;">Category Sales</h3>
            </div>
            
            <div style="width: 100%; padding: 10px;">
                <canvas id="salesBarChart" width="200" height="100"></canvas>
                <h3 style="text-align:center;">Quantity Sold</h3>
            </div>
        </div>
    </div>

    <script>
       <?php
            echo "var categories = " . json_encode($categories) . ";";
            echo "var salesData = " . json_encode($salesData) . ";";
        ?>
        
        var colors = [];
        for (var i = 0; i < categories.length; i++) {
            colors.push('#' + Math.floor(Math.random()*16777215).toString(16)); 
        }

        var ctx1 = document.getElementById('categoryChart').getContext('2d');
        var categoryChart = new Chart(ctx1, {
            type: 'pie',
            data: {
                labels: categories,
                datasets: [{
                    data: salesData,
                    backgroundColor: colors, 
                    borderColor: '#fff',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'left',
                    },
                }
            }
        });
        <?php
            echo "var categories = " . json_encode($categories) . ";";
            echo "var quantityData = " . json_encode($quantityData) . ";";
        ?>
        var ctx2 = document.getElementById('salesBarChart').getContext('2d');
        var salesBarChart = new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: categories,
                datasets: [{
                    label: 'Sold by Category',
                    data: quantityData,  
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString(); 
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>
