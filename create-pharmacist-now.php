<?php
require_once 'includes/config.php';

echo "<h2>Creating Pharmacist Account...</h2>";

try {
    $pdo->beginTransaction();
    
    // Check if user exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = 'pharmacist@pelham.com'");
    $stmt->execute();
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<p>✅ User already exists with ID: " . $user['id'] . "</p>";
        $user_id = $user['id'];
        
        // Update password just in case
        $password = password_hash('pharmacist123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, role = 'pharmacist' WHERE id = ?");
        $stmt->execute([$password, $user_id]);
        echo "<p>✅ Updated password and role</p>";
    } else {
        // Create new user
        $password = password_hash('pharmacist123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, 'pharmacist', 'Sarah', 'Mwansa', '0979918045')");
        $stmt->execute(['pharmacist@pelham.com', $password]);
        $user_id = $pdo->lastInsertId();
        echo "<p>✅ Created new user with ID: " . $user_id . "</p>";
    }
    
    // Create pharmacists table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pharmacists (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL UNIQUE,
            pharmacist_number VARCHAR(20) NOT NULL UNIQUE,
            license_number VARCHAR(100) NOT NULL,
            specialization VARCHAR(255) NULL,
            prescribing_authority BOOLEAN DEFAULT FALSE,
            avatar VARCHAR(500) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    echo "<p>✅ Pharmacists table ready</p>";
    
    // Check if pharmacist profile exists
    $stmt = $pdo->prepare("SELECT id FROM pharmacists WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $pharmacist = $stmt->fetch();
    
    if ($pharmacist) {
        echo "<p>✅ Pharmacist profile already exists</p>";
    } else {
        // Create pharmacist profile
        $stmt = $pdo->prepare("INSERT INTO pharmacists (user_id, pharmacist_number, license_number, specialization, prescribing_authority) VALUES (?, 'PH0001', 'PHLIC001', 'Clinical Pharmacy', 1)");
        $stmt->execute([$user_id]);
        echo "<p>✅ Created pharmacist profile</p>";
    }
    
    $pdo->commit();
    
    // Verify the account
    $stmt = $pdo->prepare("SELECT u.*, p.pharmacist_number FROM users u LEFT JOIN pharmacists p ON u.id = p.user_id WHERE u.email = 'pharmacist@pelham.com'");
    $stmt->execute();
    $verify = $stmt->fetch();
    
    echo "<div style='background: #d4edda; padding: 20px; margin: 20px 0; border-radius: 10px; border-left: 5px solid #28a745;'>";
    echo "<h3 style='color: #155724; margin-top: 0;'>✅ SUCCESS!</h3>";
    echo "<p><strong>Account Details:</strong></p>";
    echo "<ul>";
    echo "<li>Email: <strong>pharmacist@pelham.com</strong></li>";
    echo "<li>Password: <strong>pharmacist123</strong></li>";
    echo "<li>Role: <strong>" . $verify['role'] . "</strong></li>";
    echo "<li>Name: <strong>" . $verify['first_name'] . " " . $verify['last_name'] . "</strong></li>";
    if ($verify['pharmacist_number']) {
        echo "<li>Pharmacist Number: <strong>" . $verify['pharmacist_number'] . "</strong></li>";
    }
    echo "</ul>";
    echo "<p style='margin-top: 20px;'>";
    echo "<a href='pharmacist-access.php' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px; display: inline-block; font-weight: 600;'>🔐 Login to Pharmacist Portal</a>";
    echo "</p>";
    echo "</div>";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<div style='background: #f8d7da; padding: 20px; margin: 20px 0; border-radius: 10px; border-left: 5px solid #dc3545;'>";
    echo "<h3 style='color: #721c24; margin-top: 0;'>❌ ERROR</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Pharmacist Account</title>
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
            max-width: 700px;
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
        .icon {
            text-align: center;
            font-size: 4rem;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">💊</div>
    </div>
</body>
</html>