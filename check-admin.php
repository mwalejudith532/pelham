<?php
require_once 'includes/config.php';

echo "<h2>Checking Admin Account...</h2>";

// Check if admin exists
$stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'admin'");
$stmt->execute();
$admins = $stmt->fetchAll();

if (empty($admins)) {
    echo "<p style='color: orange;'>⚠ No admin account found. Creating one...</p>";
    
    // Create admin account
    $email = 'admin@pelhamclinic.com';
    $password = 'admin123'; // Change this after first login
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO users (email, password_hash, role, first_name, last_name, phone) 
            VALUES (?, ?, 'admin', 'System', 'Administrator', '+260 XXX XXX XXX')
        ");
        $stmt->execute([$email, $password_hash]);
        
        echo "<div style='background: #d4edda; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
        echo "<h3 style='color: #155724;'>✓ Admin Account Created Successfully!</h3>";
        echo "<p><strong>Email:</strong> $email</p>";
        echo "<p><strong>Password:</strong> $password</p>";
        echo "<p style='color: #856404; background: #fff3cd; padding: 10px; border-radius: 5px;'>";
        echo "<strong>⚠ IMPORTANT:</strong> Please change this password after your first login!";
        echo "</p>";
        echo "</div>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Error creating admin: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color: green;'>✓ Admin account(s) found:</p>";
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; margin: 20px 0;'>";
    echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Name</th><th>Email</th><th>Phone</th></tr>";
    foreach ($admins as $admin) {
        echo "<tr>";
        echo "<td>" . $admin['id'] . "</td>";
        echo "<td>" . $admin['first_name'] . " " . $admin['last_name'] . "</td>";
        echo "<td>" . $admin['email'] . "</td>";
        echo "<td>" . $admin['phone'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 10px; margin: 20px 0;'>";
    echo "<p><strong>To login as admin:</strong></p>";
    echo "<p>Use the email and password for one of the accounts above.</p>";
    echo "<p>If you forgot the password, you can reset it using the database or create a new admin account.</p>";
    echo "</div>";
}

echo "<hr>";
echo "<h3>Login Links:</h3>";
echo "<p><a href='authentication/login.php' style='display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 10px;'>Go to Login Page</a></p>";
echo "<p><a href='portal-access.php' style='display: inline-block; padding: 10px 20px; background: #7FFFD4; color: #2c3e50; text-decoration: none; border-radius: 10px;'>Admin Portal Access</a></p>";
?>
