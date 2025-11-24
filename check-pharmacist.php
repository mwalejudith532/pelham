<?php
require_once 'includes/config.php';

echo "<h2>Checking Pharmacist Account Status</h2>";

try {
    // Check if user exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = 'pharmacist@pelham.com'");
    $stmt->execute();
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<div style='background: #d1ecf1; padding: 15px; margin: 10px 0; border-radius: 8px;'>";
        echo "<h3>✅ User Found</h3>";
        echo "<p>ID: " . $user['id'] . "</p>";
        echo "<p>Email: " . $user['email'] . "</p>";
        echo "<p>Role: " . $user['role'] . "</p>";
        echo "<p>Name: " . $user['first_name'] . " " . $user['last_name'] . "</p>";
        
        // Test password
        $test_password = 'pharmacist123';
        if (password_verify($test_password, $user['password_hash'])) {
            echo "<p style='color: green;'><strong>✅ Password 'pharmacist123' is CORRECT</strong></p>";
        } else {
            echo "<p style='color: red;'><strong>❌ Password 'pharmacist123' is WRONG</strong></p>";
            echo "<p>Let me fix it now...</p>";
            
            // Fix the password
            $new_hash = password_hash('pharmacist123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$new_hash, $user['id']]);
            echo "<p style='color: green;'><strong>✅ Password has been reset to 'pharmacist123'</strong></p>";
        }
        
        echo "</div>";
        
        // Check pharmacist profile
        $stmt = $pdo->prepare("SELECT * FROM pharmacists WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $pharmacist = $stmt->fetch();
        
        if ($pharmacist) {
            echo "<div style='background: #d4edda; padding: 15px; margin: 10px 0; border-radius: 8px;'>";
            echo "<h3>✅ Pharmacist Profile Found</h3>";
            echo "<p>Pharmacist Number: " . $pharmacist['pharmacist_number'] . "</p>";
            echo "<p>License: " . $pharmacist['license_number'] . "</p>";
            echo "</div>";
        } else {
            echo "<div style='background: #fff3cd; padding: 15px; margin: 10px 0; border-radius: 8px;'>";
            echo "<h3>⚠️ No Pharmacist Profile</h3>";
            echo "<p>Creating profile now...</p>";
            
            $stmt = $pdo->prepare("INSERT INTO pharmacists (user_id, pharmacist_number, license_number, specialization, prescribing_authority) VALUES (?, 'PH0001', 'PHLIC001', 'Clinical Pharmacy', 1)");
            $stmt->execute([$user['id']]);
            echo "<p style='color: green;'><strong>✅ Pharmacist profile created!</strong></p>";
            echo "</div>";
        }
        
    } else {
        echo "<div style='background: #f8d7da; padding: 15px; margin: 10px 0; border-radius: 8px;'>";
        echo "<h3>❌ User NOT Found</h3>";
        echo "<p>Creating pharmacist account now...</p>";
        
        // Create user
        $password = password_hash('pharmacist123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, 'pharmacist', 'Sarah', 'Mwansa', '0979918045')");
        $stmt->execute(['pharmacist@pelham.com', $password]);
        $user_id = $pdo->lastInsertId();
        
        echo "<p style='color: green;'><strong>✅ User created with ID: " . $user_id . "</strong></p>";
        
        // Create pharmacist profile
        $stmt = $pdo->prepare("INSERT INTO pharmacists (user_id, pharmacist_number, license_number, specialization, prescribing_authority) VALUES (?, 'PH0001', 'PHLIC001', 'Clinical Pharmacy', 1)");
        $stmt->execute([$user_id]);
        
        echo "<p style='color: green;'><strong>✅ Pharmacist profile created!</strong></p>";
        echo "</div>";
    }
    
    echo "<div style='background: #28a745; color: white; padding: 20px; margin: 20px 0; border-radius: 10px; text-align: center;'>";
    echo "<h2>🎉 READY TO LOGIN!</h2>";
    echo "<p style='font-size: 1.2rem; margin: 20px 0;'>";
    echo "<strong>Email:</strong> pharmacist@pelham.com<br>";
    echo "<strong>Password:</strong> pharmacist123";
    echo "</p>";
    echo "<a href='pharmacist-access.php' style='background: white; color: #28a745; padding: 15px 30px; text-decoration: none; border-radius: 8px; display: inline-block; font-weight: bold; margin-top: 10px;'>LOGIN NOW →</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; margin: 10px 0; border-radius: 8px;'>";
    echo "<h3>❌ Error</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Check Pharmacist Account</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            min-height: 100vh;
            padding: 40px 20px;
            margin: 0;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h2 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <div class="container">
    </div>
</body>
</html>