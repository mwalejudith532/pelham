<?php
require_once 'includes/config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Pelham Clinic - System Health Check</title>
    <link href='https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap' rel='stylesheet'>
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: white; border-radius: 20px; padding: 40px; }
        h1 { color: #2c3e50; text-align: center; }
        .section { background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 20px 0; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #667eea; color: white; }
        .btn { background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; display: inline-block; margin: 5px; }
    </style>
</head>
<body>
<div class='container'>
<h1>🏥 Pelham Clinic ECMS - System Health Check</h1>";

$issues = [];
$working = [];

// 1. CHECK DATABASE CONNECTION
echo "<div class='section'><h2>1. Database Connection</h2>";
try {
    $pdo->query("SELECT 1");
    echo "<p class='success'>✅ Database connection: WORKING</p>";
    $working[] = "Database Connection";
} catch (Exception $e) {
    echo "<p class='error'>❌ Database connection: FAILED - " . $e->getMessage() . "</p>";
    $issues[] = "Database Connection";
}
echo "</div>";

// 2. CHECK REQUIRED TABLES
echo "<div class='section'><h2>2. Database Tables</h2>";
$required_tables = ['users', 'patients', 'doctors', 'appointments', 'prescriptions', 'pharmacists'];
echo "<table><tr><th>Table</th><th>Status</th><th>Rows</th></tr>";
foreach ($required_tables as $table) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
        $count = $stmt->fetch()['count'];
        echo "<tr><td>$table</td><td class='success'>✅ EXISTS</td><td>$count rows</td></tr>";
        $working[] = "Table: $table";
    } catch (Exception $e) {
        echo "<tr><td>$table</td><td class='error'>❌ MISSING</td><td>-</td></tr>";
        $issues[] = "Table: $table";
    }
}
echo "</table></div>";

// 3. CHECK USER ACCOUNTS
echo "<div class='section'><h2>3. Portal Accounts</h2>";
$roles = ['doctor', 'receptionist', 'pharmacist', 'patient', 'admin'];
echo "<table><tr><th>Role</th><th>Status</th><th>Email</th></tr>";
foreach ($roles as $role) {
    try {
        $stmt = $pdo->prepare("SELECT email FROM users WHERE role = ? LIMIT 1");
        $stmt->execute([$role]);
        $user = $stmt->fetch();
        if ($user) {
            echo "<tr><td>$role</td><td class='success'>✅ EXISTS</td><td>{$user['email']}</td></tr>";
            $working[] = "Account: $role";
        } else {
            echo "<tr><td>$role</td><td class='warning'>⚠️ NO ACCOUNT</td><td>-</td></tr>";
            $issues[] = "Account: $role";
        }
    } catch (Exception $e) {
        echo "<tr><td>$role</td><td class='error'>❌ ERROR</td><td>-</td></tr>";
        $issues[] = "Account: $role";
    }
}
echo "</table></div>";

// 4. CHECK PORTAL FILES
echo "<div class='section'><h2>4. Portal Files</h2>";
$portals = [
    'Doctor' => 'doctor/index.php',
    'Receptionist' => 'receptionist/index.php',
    'Patient' => 'patient/index.php',
    'Pharmacist' => 'pharmacist/index.php'
];
echo "<table><tr><th>Portal</th><th>Dashboard File</th><th>Status</th></tr>";
foreach ($portals as $name => $file) {
    if (file_exists($file)) {
        echo "<tr><td>$name</td><td>$file</td><td class='success'>✅ EXISTS</td></tr>";
        $working[] = "Portal: $name";
    } else {
        echo "<tr><td>$name</td><td>$file</td><td class='error'>❌ MISSING</td></tr>";
        $issues[] = "Portal: $name";
    }
}
echo "</table></div>";

// 5. CHECK LOGIN PAGES
echo "<div class='section'><h2>5. Login Pages</h2>";
$login_pages = [
    'Main Login' => 'authentication/login.php',
    'Doctor Access' => 'doctor-access.php',
    'Receptionist Access' => 'receptionist-access.php',
    'Pharmacist Access' => 'pharmacist-access.php',
    'Patient Registration' => 'authentication/register.php'
];
echo "<table><tr><th>Page</th><th>File</th><th>Status</th></tr>";
foreach ($login_pages as $name => $file) {
    if (file_exists($file)) {
        echo "<tr><td>$name</td><td>$file</td><td class='success'>✅ EXISTS</td></tr>";
        $working[] = "Login: $name";
    } else {
        echo "<tr><td>$name</td><td>$file</td><td class='error'>❌ MISSING</td></tr>";
        $issues[] = "Login: $name";
    }
}
echo "</table></div>";

// SUMMARY
echo "<div class='section'>";
echo "<h2>📊 Summary</h2>";
echo "<p><strong>Working Components:</strong> " . count($working) . "</p>";
echo "<p><strong>Issues Found:</strong> " . count($issues) . "</p>";

if (count($issues) == 0) {
    echo "<div style='background: #d4edda; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h3 class='success'>🎉 ALL SYSTEMS OPERATIONAL!</h3>";
    echo "<p>Your Pelham Clinic ECMS is fully functional.</p>";
    echo "</div>";
} else {
    echo "<div style='background: #fff3cd; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h3 class='warning'>⚠️ Issues Found</h3>";
    echo "<p>Some components need attention. Run the setup scripts below.</p>";
    echo "</div>";
}
echo "</div>";

// QUICK ACTIONS
echo "<div class='section'>";
echo "<h2>🔧 Quick Fix Actions</h2>";
echo "<a href='setup-all-accounts.php' class='btn'>Create All Accounts</a>";
echo "<a href='setup-pharmacy-tables.php' class='btn'>Setup Pharmacy Tables</a>";
echo "<a href='create-test-patient.php' class='btn'>Create Test Patient</a>";
echo "<a href='check-database.php' class='btn'>Check Database</a>";
echo "</div>";

// TEST LOGINS
echo "<div class='section'>";
echo "<h2>🔐 Test Portal Logins</h2>";
echo "<a href='doctor-access.php' class='btn' style='background: #667eea;'>Doctor Portal</a>";
echo "<a href='receptionist-access.php' class='btn' style='background: #7FFFD4; color: #2c3e50;'>Receptionist Portal</a>";
echo "<a href='pharmacist-access.php' class='btn' style='background: #28a745;'>Pharmacist Portal</a>";
echo "<a href='authentication/login.php' class='btn' style='background: #17a2b8;'>Main Login</a>";
echo "</div>";

echo "</div></body></html>";
?>