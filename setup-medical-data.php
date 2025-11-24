<?php
require_once 'includes/config.php';

try {
    // Read the SQL file
    $sql = file_get_contents('databases/create-medical-tables.sql');
    
    // Split into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    echo "<h2>Setting up Medical Data Tables...</h2>";
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            try {
                $pdo->exec($statement);
                
                // Determine what type of statement this is
                if (stripos($statement, 'CREATE TABLE') !== false) {
                    preg_match('/CREATE TABLE.*?(\w+)/i', $statement, $matches);
                    $table = $matches[1] ?? 'unknown';
                    echo "<p>✅ Created table: <strong>$table</strong></p>";
                } elseif (stripos($statement, 'INSERT INTO') !== false) {
                    preg_match('/INSERT INTO\s+(\w+)/i', $statement, $matches);
                    $table = $matches[1] ?? 'unknown';
                    echo "<p>✅ Inserted sample data into: <strong>$table</strong></p>";
                }
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'already exists') !== false) {
                    echo "<p>ℹ️ Table already exists, skipping creation</p>";
                } else {
                    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
                }
            }
        }
    }
    
    echo "<h3>✅ Setup Complete!</h3>";
    echo "<p>Medical history, treatment plans, and test results tables have been created with sample data.</p>";
    echo "<p><a href='patient/view-records.php'>View Medical Records</a> | <a href='doctor/medical-records.php'>Doctor Medical Records</a></p>";
    
} catch (Exception $e) {
    echo "<h3>❌ Setup Failed</h3>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Medical Data Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
</head>
<body class="container mt-5">
    <div class="alert alert-info">
        <h4>Medical Data Setup</h4>
        <p>This script creates the necessary database tables for medical records and adds sample data.</p>
    </div>
</body>
</html>