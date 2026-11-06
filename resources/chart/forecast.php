<?php
include "../config/database.php";

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Fetch historical sales data
$sql = "
    SELECT 
        MONTH(Date) AS Month, 
        YEAR(Date) AS Year, 
        SUM(Total_Amount) AS Monthly_Sales 
    FROM sales 
    GROUP BY Year, Month
    ORDER BY Year, Month
";
$result = mysqli_query($connection, $sql);

if (!$result) {
    die("Query failed: " . mysqli_error($connection));
}

$months = [];
$sales = [];

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $months[] = $row['Year'] . '-' . str_pad($row['Month'], 2, '0', STR_PAD_LEFT);
        $sales[] = $row['Monthly_Sales'];
    }
}

if (count($sales) < 2) {
    die("Not enough data to calculate growth rate.");
}

// Forecast future sales using simple linear growth
$forecastMonths = [];
$forecastSales = [];
$lastSales = end($sales);
$growthRate = ($lastSales - $sales[count($sales) - 2]) / $sales[count($sales) - 2]; // % Growth

for ($i = 1; $i <= 6; $i++) {
    $forecastMonths[] = date('Y-m', strtotime("+$i months", strtotime(end($months))));
    $lastSales += $lastSales * $growthRate; // Apply growth rate
    $forecastSales[] = round($lastSales, 2);
}

// Merge historical and forecasted data
$allMonths = array_merge($months, $forecastMonths);
$allSales = array_merge($sales, $forecastSales);

$monthsData = json_encode($allMonths);
$salesData = json_encode($allSales);

// Debugging Output
echo "<pre>";
print_r($allMonths);
print_r($allSales);
echo "</pre>";
?>
