<?php
require_once 'includes/config.php';

echo "<h2>Setup Pharmacist Account</h2>";

try {
    // First, run the pharmacy system SQL
    echo "<h3>Setting up Pharmacy System...</h3>";
    
    // Check if pharmacist user exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['pharmacist@pelham.com']);
    $existing_user = $stmt->fetch();
    
    if (!$existing_user) {
        // Create pharmacist user
        $password = password_hash('pharmacist123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, 'pharmacist', ?, ?, ?)");
        $stmt->execute(['pharmacist@pelham.com', $password, 'Sarah', 'Mwansa', '0979918045']);
        $user_id = $pdo->lastInsertId();
        echo "<p>✅ Created pharmacist user account</p>";
    } else {
        $user_id = $existing_user['id'];
        echo "<p>ℹ️ Pharmacist user already exists</p>";
    }
    
    // Check if pharmacists table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'pharmacists'");
    if ($stmt->rowCount() == 0) {
        // Create pharmacists table
        $pdo->exec("
            CREATE TABLE pharmacists (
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
        echo "<p>✅ Created pharmacists table</p>";
    } else {
        echo "<p>ℹ️ Pharmacists table already exists</p>";
    }
    
    // Check if pharmacist record exists
    $stmt = $pdo->prepare("SELECT id FROM pharmacists WHERE user_id = ?");
    $stmt->execute([$user_id]);
    if (!$stmt->fetch()) {
        // Create pharmacist record
        $stmt = $pdo->prepare("INSERT INTO pharmacists (user_id, pharmacist_number, license_number, specialization, prescribing_authority) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, 'PH0001', 'PHLIC001', 'Clinical Pharmacy', true]);
        echo "<p>✅ Created pharmacist profile</p>";
    } else {
        echo "<p>ℹ️ Pharmacist profile already exists</p>";
    }
    
    echo "<div class='alert alert-success mt-4' style='background: #d4edda; padding: 20px; border-radius: 10px; border-left: 4px solid #28a745;'>";
    echo "<h4>🎉 Pharmacist Account Setup Complete!</h4>";
    echo "<p><strong>Access the Pharmacist Portal:</strong></p>";
    echo "<p>URL: <a href='pharmacist-access.php' target='_blank'>http://localhost/pelham/pharmacist-access.php</a></p>";
    echo "<p><strong>Login Credentials:</strong></p>";
    echo "<p>Email: <strong>pharmacist@pelham.com</strong><br>";
    echo "Password: <strong>pharmacist123</strong></p>";
    echo "</div>";
    
    echo "<div class='mt-4'>";
    echo "<a href='pharmacist-access.php' class='btn btn-success' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px; display: inline-block;'>Access Pharmacist Portal</a> ";
    echo "<a href='index.php' class='btn btn-primary' style='background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px; display: inline-block;'>Back to Home</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger' style='background: #f8d7da; padding: 20px; border-radius: 10px; border-left: 4px solid #dc3545;'>";
    echo "<h4>❌ Setup Error</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Setup Pharmacist | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            padding: 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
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
            margin-bottom: 30px;
        }
        .btn {
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div style="text-align: center; margin-bottom: 30px;">
            <i class="fas fa-pills" style="font-size: 4rem; color: #28a745;"></i>
        </div>
    </div>
</body>
</html>