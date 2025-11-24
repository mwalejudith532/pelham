<?php
require_once 'includes/config.php';

echo "<h2>Checking Admissions Table Structure...</h2>";

$result = $conn->query('DESCRIBE admissions');
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
while($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Check if admission_number exists
$result = $conn->query("SHOW COLUMNS FROM admissions LIKE 'admission_number'");
if ($result->num_rows == 0) {
    echo "<p style='color: red;'>✗ Column 'admission_number' is MISSING!</p>";
    echo "<p>Adding column...</p>";
    
    try {
        $conn->query("ALTER TABLE admissions ADD COLUMN admission_number VARCHAR(50) UNIQUE AFTER id");
        echo "<p style='color: green;'>✓ Column 'admission_number' added successfully!</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color: green;'>✓ Column 'admission_number' exists!</p>";
}
?>
