<?php
require_once 'includes/config.php';

echo "<h2>Debug Patient Query</h2>";

// Test the exact query from patients.php
$query = "
    SELECT p.*, u.first_name, u.last_name, u.email, u.phone
    FROM patients p
    JOIN users u ON p.user_id = u.id
    WHERE 1=1
    ORDER BY p.created_at DESC LIMIT 50
";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $patients = $stmt->fetchAll();
    
    echo "<p>Query executed successfully!</p>";
    echo "<p>Number of patients found: " . count($patients) . "</p>";
    
    if (!empty($patients)) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Patient #</th><th>User ID</th><th>Name</th><th>Email</th><th>Phone</th><th>DOB</th><th>Gender</th></tr>";
        foreach ($patients as $patient) {
            echo "<tr>";
            echo "<td>" . $patient['id'] . "</td>";
            echo "<td>" . $patient['patient_number'] . "</td>";
            echo "<td>" . $patient['user_id'] . "</td>";
            echo "<td>" . $patient['first_name'] . " " . $patient['last_name'] . "</td>";
            echo "<td>" . $patient['email'] . "</td>";
            echo "<td>" . ($patient['phone'] ?? 'N/A') . "</td>";
            echo "<td>" . $patient['date_of_birth'] . "</td>";
            echo "<td>" . $patient['gender'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No patients found in database.</p>";
    }
    
    // Check if there are any patients at all
    $count_stmt = $pdo->query("SELECT COUNT(*) as total FROM patients");
    $total = $count_stmt->fetch()['total'];
    echo "<p>Total patients in patients table: $total</p>";
    
    // Check users with patient role
    $user_stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'patient'");
    $user_total = $user_stmt->fetch()['total'];
    echo "<p>Total users with patient role: $user_total</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
