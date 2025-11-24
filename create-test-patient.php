<?php
require_once 'includes/config.php';

try {
    $pdo->beginTransaction();
    
    // Check if test patient exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = 'patient@test.com'");
    $stmt->execute();
    
    if (!$stmt->fetch()) {
        // Create test patient user
        $password = password_hash('patient123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, 'patient', 'Test', 'Patient', '0979918050')");
        $stmt->execute(['patient@test.com', $password]);
        $user_id = $pdo->lastInsertId();
        
        // Create patient profile
        $stmt = $pdo->prepare("INSERT INTO patients (user_id, patient_number, date_of_birth, gender, address) VALUES (?, 'P000001', '1990-01-01', 'male', 'Lusaka, Zambia')");
        $stmt->execute([$user_id]);
        
        $pdo->commit();
        
        echo "<div style='background: #d4edda; padding: 30px; margin: 50px auto; max-width: 600px; border-radius: 15px; text-align: center; font-family: Arial;'>";
        echo "<h2 style='color: #155724;'>✅ Test Patient Created!</h2>";
        echo "<p style='font-size: 1.2rem; margin: 20px 0;'>";
        echo "<strong>Email:</strong> patient@test.com<br>";
        echo "<strong>Password:</strong> patient123";
        echo "</p>";
        echo "<a href='authentication/login.php' style='background: #17a2b8; color: white; padding: 15px 30px; text-decoration: none; border-radius: 10px; display: inline-block; font-weight: bold; margin-top: 20px;'>Login as Patient →</a>";
        echo "</div>";
    } else {
        echo "<div style='background: #fff3cd; padding: 30px; margin: 50px auto; max-width: 600px; border-radius: 15px; text-align: center; font-family: Arial;'>";
        echo "<h2>ℹ️ Test Patient Already Exists</h2>";
        echo "<p style='font-size: 1.2rem; margin: 20px 0;'>";
        echo "<strong>Email:</strong> patient@test.com<br>";
        echo "<strong>Password:</strong> patient123";
        echo "</p>";
        echo "<a href='authentication/login.php' style='background: #17a2b8; color: white; padding: 15px 30px; text-decoration: none; border-radius: 10px; display: inline-block; font-weight: bold; margin-top: 20px;'>Login as Patient →</a>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<div style='background: #f8d7da; padding: 20px; margin: 50px auto; max-width: 600px; border-radius: 10px; text-align: center; font-family: Arial;'>";
    echo "<h3>❌ Error</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>