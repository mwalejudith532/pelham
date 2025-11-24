<?php
require_once 'includes/config.php';

echo "<h2>Checking ADT Tables...</h2>";

$tables = ['departments', 'beds', 'admissions', 'discharges', 'transfers'];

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

// Check views
echo "<h3>Checking Views...</h3>";
$views = ['bed_occupancy', 'current_admissions'];
foreach ($views as $view) {
    $result = $conn->query("SHOW TABLES LIKE '$view'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✓ View '$view' exists</p>";
    } else {
        echo "<p style='color: red;'>✗ View '$view' NOT found</p>";
    }
}

echo "<hr>";
echo "<p><a href='receptionist/bed-occupancy.php'>Test Bed Occupancy Page</a></p>";
?>
