<?php
require_once 'includes/config.php';

echo "<h2>Checking Lab Tables...</h2>";

$tables = ['lab_tests', 'lab_orders', 'lab_order_items', 'lab_results', 'lab_result_files'];

foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✓ Table '$table' exists</p>";
        
        // Count rows
        $count = $conn->query("SELECT COUNT(*) as cnt FROM $table")->fetch_assoc()['cnt'];
        echo "<p style='margin-left: 20px;'>Rows: $count</p>";
    } else {
        echo "<p style='color: red;'>✗ Table '$table' NOT found</p>";
    }
}

echo "<hr>";
echo "<p><a href='receptionist/lab-results.php'>Test Lab Results Page</a></p>";
?>
