<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <title>Sales Growth Chart</title>
</head>
<body>
    <div style="padding:10px; margin-top: 20px;">
        <h3>Sales Growth Chart (Per Week)</h3>
        <div style="width:100%;">
            <canvas id="salesGrowthChart" width="600" height="200" style="margin: 0px 50px;"></canvas>
        </div>
    </div>
    <?php
    include "../config/database.php";
    $sql = "
        SELECT 
            WEEK(Date) AS Week_Number, 
            SUM(Total_Amount) AS Weekly_Sales 
        FROM sales 
        GROUP BY WEEK(Date)
        ORDER BY Week_Number
    ";
    $result = mysqli_query($connection, $sql);

    $weeks = [];
    $weeklySales = [];

    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $weeks[] = 'Week ' . $row['Week_Number'];
            $weeklySales[] = $row['Weekly_Sales'];
        }
    }

    $weeksData = json_encode($weeks);
    $salesData = json_encode($weeklySales);
    ?>

    <script>
        const weekLabels = <?php echo $weeksData; ?>;
        const weeklySalesData = <?php echo $salesData; ?>;
        const ctx = document.getElementById('salesGrowthChart').getContext('2d');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: weekLabels,
                datasets: [{
                    label: 'Weekly Sales (₱)',
                    data: weeklySalesData,
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 2,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    }
                },
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Weeks'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Sales (₱)'
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>
