<?php
require_once 'includes/config.php';

echo "<h2>Database Table Check</h2>";

try {
    // Get all tables in the database
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Existing Tables:</h3>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li><strong>$table</strong>";
        
        // Check row count for each table
        try {
            $count_stmt = $pdo->query("SELECT COUNT(*) FROM `$table`");
            $count = $count_stmt->fetchColumn();
            echo " ($count rows)";
        } catch (Exception $e) {
            echo " (error counting rows)";
        }
        
        echo "</li>";
    }
    echo "</ul>";
    
    // Check specifically for medical tables
    $medical_tables = ['medical_history', 'treatment_plans', 'test_results'];
    echo "<h3>Medical Tables Status:</h3>";
    
    foreach ($medical_tables as $table) {
        if (in_array($table, $tables)) {
            $stmt = $pdo->query("SELECT COUNT(*) FROM `$table`");
            $count = $stmt->fetchColumn();
            echo "<p>✅ <strong>$table</strong>: $count records</p>";
        } else {
            echo "<p>❌ <strong>$table</strong>: Table does not exist</p>";
        }
    }
    
    // Check patients table
    if (in_array('patients', $tables)) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM patients");
        $patient_count = $stmt->fetchColumn();
        echo "<p>👥 <strong>patients</strong>: $patient_count patients registered</p>";
        
        if ($patient_count > 0) {
            $stmt = $pdo->query("SELECT id, patient_number, CONCAT(u.first_name, ' ', u.last_name) as name FROM patients p JOIN users u ON p.user_id = u.id LIMIT 5");
            $patients = $stmt->fetchAll();
            echo "<h4>Sample Patients:</h4><ul>";
            foreach ($patients as $patient) {
                echo "<li>ID: {$patient['id']} - {$patient['patient_number']} - {$patient['name']}</li>";
            }
            echo "</ul>";
        }
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error checking database: " . $e->getMessage() . "</p>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Database Check</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
</head>
<body class="container mt-5">
    <div class="alert alert-primary">
        <h4>Database Structure Check</h4>
        <p>This page shows what tables exist in your database and their record counts.</p>
        <a href="setup-medical-data.php" class="btn btn-success">Setup Medical Tables</a>
    </div>
</body>
</html>