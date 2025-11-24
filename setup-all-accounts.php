<?php
require_once 'includes/config.php';

echo "<h2>Setting Up All Portal Accounts...</h2>";

try {
    $pdo->beginTransaction();
    
    $accounts_created = [];
    
    // 1. DOCTOR ACCOUNT
    echo "<h3>1. Doctor Account</h3>";
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = 'doctor@pelham.com'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $password = password_hash('doctor123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, 'doctor', 'John', 'Banda', '0979918045')");
        $stmt->execute(['doctor@pelham.com', $password]);
        $doctor_user_id = $pdo->lastInsertId();
        
        // Create doctor profile
        $stmt = $pdo->prepare("INSERT INTO doctors (user_id, doctor_number, specialization, license_number) VALUES (?, 'DR0001', 'General Medicine', 'LIC001')");
        $stmt->execute([$doctor_user_id]);
        
        echo "<p>✅ Doctor account created</p>";
        $accounts_created[] = "Doctor";
    } else {
        echo "<p>ℹ️ Doctor account already exists</p>";
    }
    
    // 2. RECEPTIONIST ACCOUNT
    echo "<h3>2. Receptionist Account</h3>";
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = 'receptionist@pelham.com'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $password = password_hash('receptionist123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, 'receptionist', 'Mary', 'Mwansa', '0979918046')");
        $stmt->execute(['receptionist@pelham.com', $password]);
        
        echo "<p>✅ Receptionist account created</p>";
        $accounts_created[] = "Receptionist";
    } else {
        echo "<p>ℹ️ Receptionist account already exists</p>";
    }
    
    // 3. PHARMACIST ACCOUNT
    echo "<h3>3. Pharmacist Account</h3>";
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = 'pharmacist@pelham.com'");
    $stmt->execute();
    $pharm_user = $stmt->fetch();
    if (!$pharm_user) {
        $password = password_hash('pharmacist123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, 'pharmacist', 'Sarah', 'Phiri', '0979918047')");
        $stmt->execute(['pharmacist@pelham.com', $password]);
        $pharm_user_id = $pdo->lastInsertId();
        
        // Create pharmacist profile
        $stmt = $pdo->prepare("INSERT INTO pharmacists (user_id, pharmacist_number, license_number, specialization, prescribing_authority) VALUES (?, 'PH0001', 'PHLIC001', 'Clinical Pharmacy', 1)");
        $stmt->execute([$pharm_user_id]);
        
        echo "<p>✅ Pharmacist account created</p>";
        $accounts_created[] = "Pharmacist";
    } else {
        echo "<p>ℹ️ Pharmacist account already exists</p>";
    }
    
    // 4. ADMIN ACCOUNT
    echo "<h3>4. Admin Account</h3>";
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = 'admin@pelham.com'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, 'admin', 'Admin', 'User', '0979918048')");
        $stmt->execute(['admin@pelham.com', $password]);
        
        echo "<p>✅ Admin account created</p>";
        $accounts_created[] = "Admin";
    } else {
        echo "<p>ℹ️ Admin account already exists</p>";
    }
    
    $pdo->commit();
    
    // Display all accounts
    echo "<div style='background: #d4edda; padding: 30px; margin: 30px 0; border-radius: 15px; border-left: 5px solid #28a745;'>";
    echo "<h2 style='color: #155724; margin-top: 0;'>🎉 ALL ACCOUNTS READY!</h2>";
    
    echo "<div style='background: white; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h3>👨‍⚕️ DOCTOR PORTAL</h3>";
    echo "<p><strong>URL:</strong> <a href='doctor-access.php' target='_blank'>http://localhost/pelham/doctor-access.php</a></p>";
    echo "<p><strong>Email:</strong> doctor@pelham.com</p>";
    echo "<p><strong>Password:</strong> doctor123</p>";
    echo "<a href='doctor-access.php' style='background: #667eea; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; display: inline-block;'>Login as Doctor →</a>";
    echo "</div>";
    
    echo "<div style='background: white; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h3>🖥️ RECEPTIONIST PORTAL</h3>";
    echo "<p><strong>URL:</strong> <a href='receptionist-access.php' target='_blank'>http://localhost/pelham/receptionist-access.php</a></p>";
    echo "<p><strong>Email:</strong> receptionist@pelham.com</p>";
    echo "<p><strong>Password:</strong> receptionist123</p>";
    echo "<a href='receptionist-access.php' style='background: #7FFFD4; color: #2c3e50; padding: 10px 20px; text-decoration: none; border-radius: 8px; display: inline-block; font-weight: bold;'>Login as Receptionist →</a>";
    echo "</div>";
    
    echo "<div style='background: white; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h3>💊 PHARMACIST PORTAL</h3>";
    echo "<p><strong>URL:</strong> <a href='pharmacist-access.php' target='_blank'>http://localhost/pelham/pharmacist-access.php</a></p>";
    echo "<p><strong>Email:</strong> pharmacist@pelham.com</p>";
    echo "<p><strong>Password:</strong> pharmacist123</p>";
    echo "<a href='pharmacist-access.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; display: inline-block;'>Login as Pharmacist →</a>";
    echo "</div>";
    
    echo "<div style='background: white; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h3>👤 PATIENT PORTAL</h3>";
    echo "<p><strong>Registration:</strong> <a href='authentication/register.php' target='_blank'>http://localhost/pelham/authentication/register.php</a></p>";
    echo "<p><strong>Note:</strong> Register a new patient account</p>";
    echo "<a href='authentication/register.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; display: inline-block;'>Register Patient →</a>";
    echo "</div>";
    
    echo "</div>";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<div style='background: #f8d7da; padding: 20px; margin: 20px 0; border-radius: 10px; border-left: 5px solid #dc3545;'>";
    echo "<h3 style='color: #721c24;'>❌ Error</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Setup All Accounts | Pelham Clinic</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
            margin: 0;
        }
        .container {
            max-width: 900px;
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