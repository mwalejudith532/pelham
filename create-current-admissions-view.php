<?php
require_once 'includes/config.php';

echo "<h2>Creating current_admissions View...</h2>";

// Drop the view if it exists
try {
    $conn->query("DROP VIEW IF EXISTS current_admissions");
    echo "<p style='color: gray;'>○ Dropped existing view (if any)</p>";
} catch (Exception $e) {
    echo "<p style='color: orange;'>⚠ " . $e->getMessage() . "</p>";
}

// Create the view with the correct column names
$sql = "
CREATE VIEW current_admissions AS
SELECT 
    a.id,
    a.admission_number,
    CONCAT(u.first_name, ' ', u.last_name) as patient_name,
    u.phone,
    d.name as department,
    b.bed_number,
    CONCAT(doc.first_name, ' ', doc.last_name) as doctor_name,
    a.admission_date,
    a.reason,
    a.status
FROM admissions a
JOIN patients p ON a.patient_id = p.id
JOIN users u ON p.user_id = u.id
LEFT JOIN departments d ON a.department_id = d.id
LEFT JOIN beds b ON a.bed_id = b.id
LEFT JOIN doctors doc_tbl ON a.attending_doctor_id = doc_tbl.id
LEFT JOIN users doc ON doc_tbl.user_id = doc.id
WHERE a.status = 'admitted'
";

try {
    $conn->query($sql);
    echo "<p style='color: green;'>✓ View 'current_admissions' created successfully!</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}

// Test the view
echo "<h3>Testing View...</h3>";
try {
    $result = $conn->query("SELECT COUNT(*) as cnt FROM current_admissions");
    $count = $result->fetch_assoc()['cnt'];
    echo "<p style='color: green;'>✓ View works! Current admissions: $count</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ View test failed: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='receptionist/admissions.php'>Test Admissions Page</a></p>";
?>
