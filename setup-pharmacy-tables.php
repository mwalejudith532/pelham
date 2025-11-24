<?php
require_once 'includes/config.php';

echo "<h2>Setting up Pharmacy System Tables...</h2>";

try {
    // Create basic tables needed for pharmacist dashboard
    
    // 1. Prescriptions table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS prescriptions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            doctor_id INT NOT NULL,
            pharmacist_id INT NULL,
            prescription_number VARCHAR(50) UNIQUE NOT NULL,
            prescription_date DATETIME NOT NULL,
            status ENUM('pending', 'reviewed', 'dispensed', 'cancelled', 'on_hold') DEFAULT 'pending',
            reviewed_by INT NULL,
            reviewed_at DATETIME NULL,
            dispensed_by INT NULL,
            dispensed_at DATETIME NULL,
            total_cost DECIMAL(10,2) DEFAULT 0.00,
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
            FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
            INDEX idx_patient (patient_id),
            INDEX idx_status (status)
        )
    ");
    echo "<p>✅ Prescriptions table created</p>";
    
    // 2. Drug Interaction Alerts table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS drug_interaction_alerts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            medication_1 VARCHAR(255) NOT NULL,
            medication_2 VARCHAR(255) NOT NULL,
            interaction_severity ENUM('minor', 'moderate', 'major', 'contraindicated') NOT NULL,
            interaction_description TEXT NOT NULL,
            clinical_significance TEXT NOT NULL,
            recommended_action TEXT NOT NULL,
            detected_by INT NOT NULL,
            detected_at DATETIME NOT NULL,
            resolved BOOLEAN DEFAULT FALSE,
            resolution_notes TEXT NULL,
            resolved_by INT NULL,
            resolved_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
            INDEX idx_patient (patient_id),
            INDEX idx_severity (interaction_severity),
            INDEX idx_resolved (resolved)
        )
    ");
    echo "<p>✅ Drug interaction alerts table created</p>";
    
    // 3. Medication Formulary table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS medication_formulary (
            id INT AUTO_INCREMENT PRIMARY KEY,
            medication_name VARCHAR(255) NOT NULL,
            generic_name VARCHAR(255) NOT NULL,
            drug_class VARCHAR(100) NOT NULL,
            dosage_forms VARCHAR(255) NOT NULL,
            strengths VARCHAR(255) NOT NULL,
            cost_per_unit DECIMAL(10,2) NOT NULL,
            stock_quantity INT DEFAULT 0,
            reorder_level INT DEFAULT 10,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_medication_name (medication_name)
        )
    ");
    echo "<p>✅ Medication formulary table created</p>";
    
    // 4. Medication Reviews table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS medication_reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            pharmacist_id INT NOT NULL,
            review_date DATETIME NOT NULL,
            review_type ENUM('comprehensive', 'targeted', 'follow-up', 'deprescribing') NOT NULL,
            current_medications TEXT NOT NULL,
            recommendations TEXT NOT NULL,
            status ENUM('completed', 'pending_action', 'referred') DEFAULT 'completed',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
            INDEX idx_patient (patient_id)
        )
    ");
    echo "<p>✅ Medication reviews table created</p>";
    
    // Insert sample data
    $pdo->exec("
        INSERT IGNORE INTO medication_formulary (medication_name, generic_name, drug_class, dosage_forms, strengths, cost_per_unit, stock_quantity, reorder_level) VALUES
        ('Paracetamol', 'Acetaminophen', 'Analgesic', 'Tablet', '500mg', 0.50, 1000, 100),
        ('Amoxicillin', 'Amoxicillin', 'Antibiotic', 'Capsule', '250mg, 500mg', 2.00, 500, 50),
        ('Ibuprofen', 'Ibuprofen', 'NSAID', 'Tablet', '200mg, 400mg', 1.00, 800, 80),
        ('Metformin', 'Metformin', 'Antidiabetic', 'Tablet', '500mg, 850mg', 1.50, 600, 60),
        ('Lisinopril', 'Lisinopril', 'ACE Inhibitor', 'Tablet', '5mg, 10mg, 20mg', 3.00, 400, 40)
    ");
    echo "<p>✅ Sample medications added</p>";
    
    echo "<div style='background: #d4edda; padding: 20px; margin: 20px 0; border-radius: 10px; border-left: 5px solid #28a745;'>";
    echo "<h3 style='color: #155724;'>🎉 Pharmacy System Setup Complete!</h3>";
    echo "<p>All required tables have been created and sample data added.</p>";
    echo "<p><a href='pharmacist/index.php' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px; display: inline-block; font-weight: bold;'>Access Pharmacist Dashboard →</a></p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 20px; margin: 20px 0; border-radius: 10px; border-left: 5px solid #dc3545;'>";
    echo "<h3 style='color: #721c24;'>❌ Error</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Setup Pharmacy Tables</title>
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