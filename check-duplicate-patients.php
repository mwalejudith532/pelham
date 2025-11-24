<?php
/**
 * Check for and remove duplicate patients
 */

require_once 'includes/config.php';

try {
    echo "<h2>Checking for Duplicate Patients...</h2>";
    
    // Check for duplicate patients by user_id
    $stmt = $pdo->query("
        SELECT user_id, COUNT(*) as count, GROUP_CONCAT(id) as patient_ids
        FROM patients
        GROUP BY user_id
        HAVING count > 1
    ");
    $duplicates = $stmt->fetchAll();
    
    if (empty($duplicates)) {
        echo "<p style='color: green;'>✓ No duplicate patients found!</p>";
    } else {
        echo "<h3>Found Duplicate Patients:</h3>";
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
        echo "<tr><th>User ID</th><th>Count</th><th>Patient IDs</th></tr>";
        foreach ($duplicates as $dup) {
            echo "<tr>";
            echo "<td>{$dup['user_id']}</td>";
            echo "<td>{$dup['count']}</td>";
            echo "<td>{$dup['patient_ids']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<br><p style='color: orange;'>Would you like to remove these duplicates?</p>";
        echo "<p><a href='remove-duplicate-patients.php' style='padding: 10px 20px; background: #dc3545; color: white; text-decoration: none; border-radius: 5px;'>Yes, Remove Duplicates</a></p>";
    }
    
    // Show all patients
    echo "<h3>All Patients in Database:</h3>";
    $stmt = $pdo->query("
        SELECT p.id, p.patient_number, p.user_id, CONCAT(u.first_name, ' ', u.last_name) as name, u.email
        FROM patients p
        JOIN users u ON p.user_id = u.id
        ORDER BY p.id
    ");
    $allPatients = $stmt->fetchAll();
    
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr><th>Patient ID</th><th>Patient Number</th><th>User ID</th><th>Name</th><th>Email</th></tr>";
    foreach ($allPatients as $patient) {
        echo "<tr>";
        echo "<td>{$patient['id']}</td>";
        echo "<td>{$patient['patient_number']}</td>";
        echo "<td>{$patient['user_id']}</td>";
        echo "<td>{$patient['name']}</td>";
        echo "<td>{$patient['email']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><p>Total patients: " . count($allPatients) . "</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
