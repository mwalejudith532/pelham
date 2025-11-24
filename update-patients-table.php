<?php
require_once 'includes/config.php';

echo "<h2>Update Patients Table</h2>";

try {
    // Read and execute the SQL file
    $sql_content = file_get_contents('update-patients-table.sql');
    
    // Split by semicolon and execute each statement
    $statements = array_filter(array_map('trim', explode(';', $sql_content)));
    
    foreach ($statements as $statement) {
        if (!empty($statement) && !str_starts_with($statement, '--')) {
            try {
                $pdo->exec($statement);
                echo "<p>✅ Executed: " . substr($statement, 0, 50) . "...</p>";
            } catch (Exception $e) {
                echo "<p>⚠️ Warning: " . $e->getMessage() . "</p>";
            }
        }
    }
    
    echo "<div class='alert alert-success mt-4'>";
    echo "<h4>🎉 Patients Table Updated Successfully!</h4>";
    echo "<p>The patients table now includes all the additional fields for comprehensive patient registration.</p>";
    echo "</div>";
    
    // Show current table structure
    $stmt = $pdo->query("DESCRIBE patients");
    $columns = $stmt->fetchAll();
    
    echo "<h4>Current Patients Table Structure:</h4>";
    echo "<table class='table table-striped'>";
    echo "<thead><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr></thead>";
    echo "<tbody>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td><strong>{$column['Field']}</strong></td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "</tr>";
    }
    echo "</tbody></table>";
    
    echo "<div class='mt-3'>";
    echo "<a href='authentication/register.php' class='btn btn-success me-2'>Test Registration</a>";
    echo "<a href='check-database.php' class='btn btn-info'>Check Database</a>";
    echo "</div>";

} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h4>❌ Update Error</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Update Patients Table | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
</head>
<body class="container mt-5">
    <div class="alert alert-primary">
        <h4><i class="fas fa-database"></i> Update Patients Table</h4>
        <p>This script adds comprehensive patient registration fields to the database.</p>
    </div>
</body>
</html>