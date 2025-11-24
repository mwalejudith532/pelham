<?php
/**
 * Add missing 'notes' column to invoices table
 */

require_once 'includes/config.php';

try {
    echo "<h2>Fixing Invoices Table...</h2>";
    
    // Check if notes column exists in invoices table
    $stmt = $pdo->query("SHOW COLUMNS FROM invoices LIKE 'notes'");
    $columnExists = $stmt->fetch();
    
    if ($columnExists) {
        echo "<p style='color: green;'>✓ 'notes' column already exists in invoices table</p>";
    } else {
        echo "<p style='color: blue;'>Adding 'notes' column to invoices table...</p>";
        
        // Add the notes column
        $pdo->exec("
            ALTER TABLE invoices 
            ADD COLUMN notes TEXT NULL
        ");
        
        echo "<p style='color: green;'>✓ Successfully added 'notes' column to invoices table</p>";
    }
    
    // Show current table structure
    echo "<h3>Current Invoices Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE invoices");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><p style='color: green;'><strong>✓ Invoices table is now fixed!</strong></p>";
    echo "<p>You can now record payments without errors.</p>";
    echo "<p><a href='receptionist/payments.php'>Go to Payments Page</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
