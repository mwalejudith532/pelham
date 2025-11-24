<?php
session_start();
require_once 'includes/config.php';

// Manually set session for testing
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = 'pharmacist@pelham.com'");
$stmt->execute();
$user = $stmt->fetch();

if ($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = 'pharmacist';
    $_SESSION['name'] = $user['first_name'] . ' ' . $user['last_name'];
    
    echo "<h2>Session Set Successfully!</h2>";
    echo "<p>User ID: " . $_SESSION['user_id'] . "</p>";
    echo "<p>Role: " . $_SESSION['role'] . "</p>";
    echo "<p>Name: " . $_SESSION['name'] . "</p>";
    
    echo "<p><a href='pharmacist/index.php' style='background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 10px; display: inline-block; font-weight: bold; margin-top: 20px;'>Go to Pharmacist Dashboard →</a></p>";
} else {
    echo "<h2>Error: Pharmacist user not found!</h2>";
}
?>