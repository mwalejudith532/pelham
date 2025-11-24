<?php
require_once 'includes/config.php';

echo "<h2>Check Doctor Registration Setup</h2>";

try {
    // Check users table structure
    echo "<h3>Users Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<ul>";
    foreach ($columns as $col) {
        echo "<li>{$col['Field']} - {$col['Type']}</li>";
    }
    echo "</ul>";

    // Check if doctors table exists
    echo "<h3>Doctors Table:</h3>";
    $stmt = $pdo->query("SHOW TABLES LIKE 'doctors'");
    if ($stmt->fetch()) {
        echo "<p>✅ Doctors table exists</p>";

        // Show doctors table structure
        $stmt = $pdo->query("DESCRIBE doctors");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<ul>";
        foreach ($columns as $col) {
            echo "<li>{$col['Field']} - {$col['Type']}</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>❌ Doctors table does not exist</p>";
        echo "<p>Run setup-complete-database.php to create it.</p>";
    }

    // Check if password_hash column exists
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    if (in_array('password_hash', $columns)) {
        echo "<p>✅ password_hash column exists in users table</p>";
    } else {
        echo "<p>❌ password_hash column missing in users table</p>";
        echo "<p>Run fix-password-column.php to fix it.</p>";
    }

    // Test insert simulation
    echo "<h3>Test Registration:</h3>";
    $test_email = 'test' . time() . '@example.com';
    $test_password = password_hash('test123', PASSWORD_DEFAULT);

    $pdo->beginTransaction();

    try {
        // Insert test user
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, 'doctor', 'Test', 'Doctor', '123456')");
        $stmt->execute([$test_email, $test_password]);
        $user_id = $pdo->lastInsertId();

        // Insert test doctor
        $stmt = $pdo->prepare("INSERT INTO doctors (user_id, doctor_number, specialization, license_number) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, 'TEST001', 'Test Spec', 'TESTLIC']);

        $pdo->rollBack(); // Don't actually insert
        echo "<p>✅ Database insert test passed</p>";
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p>❌ Database insert test failed: " . $e->getMessage() . "</p>";
    }

} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h4>❌ Error</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Check Doctor Registration | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
</head>
<body class="container mt-5">
</body>
</html>