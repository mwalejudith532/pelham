<?php
/**
 * Create payments table
 */

require_once 'includes/config.php';

try {
    echo "<h2>Creating Payments Table...</h2>";
    
    // Create payments table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            invoice_id INT NOT NULL,
            patient_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            payment_method VARCHAR(50) NOT NULL,
            notes TEXT NULL,
            transaction_reference VARCHAR(100) NULL,
            payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            recorded_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
            FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
            FOREIGN KEY (recorded_by) REFERENCES users(id),
            INDEX idx_invoice (invoice_id),
            INDEX idx_patient (patient_id),
            INDEX idx_payment_date (payment_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    echo "<p style='color: green;'>✓ Successfully created payments table</p>";
    
    // Show table structure
    echo "<h3>Payments Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE payments");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><p style='color: green;'><strong>✓ Payments table created successfully!</strong></p>";
    echo "<p>You can now record payments.</p>";
    echo "<p><a href='receptionist/payments.php'>Go to Payments Page</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
