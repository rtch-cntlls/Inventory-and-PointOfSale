<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debt Analysis</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div style="margin: 20px;">
        <div style="width: 300px;">
            <canvas id="debtDoughnutChart" width="400" height="200"></canvas>
        </div>
        <div id="summary" style="margin-top: 20px; font-size: 1.2rem;"></div>
    </div>

    <?php
        include "../config/database.php";
        $sql = "
            SELECT 
                Total_Amount,
                Balance_Remaining
            FROM debt";

        $result = mysqli_query($connection, $sql);
        $totalDebt = 0;
        $totalBalance = 0;
        $averageDebt = 0;
        $totalItems = 0;

        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $totalDebt += $row['Total_Amount'];
                $totalBalance += $row['Balance_Remaining'];
                $totalItems++;
            }

            if ($totalItems > 0) {
                $averageDebt = $totalDebt / $totalItems;
                $balancePercentage = ($totalBalance / $totalDebt) * 100;
            } else {
                $averageDebt = 0;
                $balancePercentage = 0;
            }
        }

        $totalDebtJson = json_encode($totalDebt);
        $averageDebtJson = json_encode($averageDebt);
        $totalBalanceJson = json_encode($totalBalance);
        $balancePercentageJson = json_encode($balancePercentage);

        mysqli_close($connection);
    ?>

    <script>
        const totalDebt = <?php echo $totalDebtJson; ?>;
        const averageDebt = <?php echo $averageDebtJson; ?>;
        const totalBalance = <?php echo $totalBalanceJson; ?>;
        const balancePercentage = <?php echo $balancePercentageJson; ?>;

        const ctx = document.getElementById('debtDoughnutChart').getContext('2d');
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: ['Remaining Balance', 'Paid Amount'],
                datasets: [{
                    label: 'Debt Breakdown',
                    data: [totalBalance, totalDebt - totalBalance],
                    backgroundColor: [
                        'rgba(19, 19, 19, 0.98)',  
                        'rgba(0, 83, 236, 0.79)'  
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
                                return tooltipItem.label + ': ' + tooltipItem.raw.toFixed(2);
                            }
                        }
                    },
                    legend: {
                        display: true,
                        position: 'top'
                    }
                }
            }
        });
    </script>
</body>
</html>
