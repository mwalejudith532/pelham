<?php
session_start();
require_once '../includes/config.php';

echo "<h2>Debug Doctor Session</h2>";

echo "<h3>Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    echo "<h3>User Info:</h3>";
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    echo "<pre>";
    print_r($user);
    echo "</pre>";
    
    echo "<h3>Appointments for this doctor (user_id = $user_id):</h3>";
    $stmt = $pdo->prepare("
        SELECT a.*, 
               CONCAT(u.first_name, ' ', u.last_name) as patient_name,
               p.patient_number
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE a.doctor_id = ?
        ORDER BY a.appointment_date DESC
    ");
    $stmt->execute([$user_id]);
    $appointments = $stmt->fetchAll();
    
    echo "<p>Found " . count($appointments) . " appointments</p>";
    
    if ($appointments) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Patient</th><th>Date</th><th>Status</th></tr>";
        foreach ($appointments as $appt) {
            echo "<tr>";
            echo "<td>" . $appt['id'] . "</td>";
            echo "<td>" . $appt['patient_name'] . " (#" . $appt['patient_number'] . ")</td>";
            echo "<td>" . $appt['appointment_date'] . "</td>";
            echo "<td>" . $appt['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}
?>
