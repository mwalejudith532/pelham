<?php
require_once 'includes/config.php';

echo "<h2>Complete Database Setup</h2>";

$tables_created = 0;
$errors = [];

try {
    // 1. Create doctors table
    $sql = "CREATE TABLE IF NOT EXISTS doctors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        doctor_number VARCHAR(20) NOT NULL UNIQUE,
        specialization VARCHAR(255) NOT NULL,
        license_number VARCHAR(100) NOT NULL,
        avatar VARCHAR(500) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "<p>✅ Created/verified <strong>doctors</strong> table</p>";
    $tables_created++;

    // 2. Create medical_history table
    $sql = "CREATE TABLE IF NOT EXISTS medical_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id INT NOT NULL,
        condition_name VARCHAR(255) NOT NULL,
        description TEXT,
        diagnosis_date DATE NOT NULL,
        recorded_by INT,
        recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
        FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
    )";
    $pdo->exec($sql);
    echo "<p>✅ Created/verified <strong>medical_history</strong> table</p>";
    $tables_created++;

    // 3. Create treatment_plans table
    $sql = "CREATE TABLE IF NOT EXISTS treatment_plans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id INT NOT NULL,
        plan TEXT NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    )";
    $pdo->exec($sql);
    echo "<p>✅ Created/verified <strong>treatment_plans</strong> table</p>";
    $tables_created++;

    // 4. Create test_results table
    $sql = "CREATE TABLE IF NOT EXISTS test_results (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id INT NOT NULL,
        test_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(500),
        uploaded_by INT,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
        FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
    )";
    $pdo->exec($sql);
    echo "<p>✅ Created/verified <strong>test_results</strong> table</p>";
    $tables_created++;

    // 5. Create pharmacists table
    $sql = "CREATE TABLE IF NOT EXISTS pharmacists (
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
    )";
    $pdo->exec($sql);
    echo "<p>✅ Created/verified <strong>pharmacists</strong> table</p>";
    $tables_created++;

    // 7. Create demo pharmacist if not exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['pharmacist@pelham.com']);
    if (!$stmt->fetch()) {
        // Create demo pharmacist user
        $password = password_hash('pharmacist123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, 'pharmacist', ?, ?, ?)");
        $stmt->execute(['pharmacist@pelham.com', $password, 'Sarah', 'Mwansa', '0979918045']);
        $user_id = $pdo->lastInsertId();

        // Create pharmacist record
        $stmt = $pdo->prepare("INSERT INTO pharmacists (user_id, pharmacist_number, license_number, specialization, prescribing_authority) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, 'PH0001', 'PHLIC001', 'Clinical Pharmacy', 1]);

        echo "<p>✅ Created demo pharmacist account</p>";
    } else {
        echo "<p>ℹ️ Demo pharmacist already exists</p>";
    }

    // 8. Create demo doctor if not exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['doctor@pelham.com']);
    if (!$stmt->fetch()) {
        // Create demo doctor user
        $password = password_hash('doctor123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, 'doctor', ?, ?, ?)");
        $stmt->execute(['doctor@pelham.com', $password, 'John', 'Smith', '0979918045']);
        $user_id = $pdo->lastInsertId();
        
        // Create doctor record
        $stmt = $pdo->prepare("INSERT INTO doctors (user_id, doctor_number, specialization, license_number) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, 'DR0001', 'General Medicine', 'LIC001']);
        
        echo "<p>✅ Created demo doctor account</p>";
    } else {
        echo "<p>ℹ️ Demo doctor already exists</p>";
    }

    // 6. Add sample data if tables are empty
    $stmt = $pdo->query("SELECT COUNT(*) FROM medical_history");
    if ($stmt->fetchColumn() == 0) {
        // Get first patient ID
        $stmt = $pdo->query("SELECT id FROM patients LIMIT 1");
        $patient_id = $stmt->fetchColumn();
        
        if ($patient_id) {
            // Add sample medical history
            $stmt = $pdo->prepare("INSERT INTO medical_history (patient_id, condition_name, description, diagnosis_date, recorded_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$patient_id, 'Hypertension', 'Patient diagnosed with high blood pressure.', '2024-01-15', 1]);
            $stmt->execute([$patient_id, 'Type 2 Diabetes', 'Patient shows elevated blood glucose levels.', '2024-02-20', 1]);
            
            echo "<p>✅ Added sample medical history</p>";
        }
    }

    echo "<div class='alert alert-success mt-4'>";
    echo "<h4>🎉 Database Setup Complete!</h4>";
    echo "<p>Created/verified $tables_created tables successfully.</p>";
    echo "<p><strong>Demo Accounts:</strong></p>";
    echo "<p><strong>Doctor:</strong> doctor@pelham.com / doctor123</p>";
    echo "<p><strong>Pharmacist:</strong> pharmacist@pelham.com / pharmacist123</p>";
    echo "</div>";

    echo "<div class='mt-3'>";
    echo "<a href='doctor-access.php' class='btn btn-success me-2'>Access Doctor Portal</a>";
    echo "<a href='authentication/login.php' class='btn btn-primary me-2'>Login</a>";
    echo "<a href='check-database.php' class='btn btn-info'>Check Database</a>";
    echo "</div>";

} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h4>❌ Setup Error</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Complete Database Setup | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
</head>
<body class="container mt-5">
    <div class="alert alert-primary">
        <h4><i class="fas fa-database"></i> Complete Database Setup</h4>
        <p>This script creates all necessary tables and demo data for the clinic system.</p>
    </div>
</body>
</html>