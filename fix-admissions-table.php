<?php
require_once 'includes/config.php';

echo "<h2>Fixing Admissions Table Structure...</h2>";

$alterations = [
    "ALTER TABLE admissions ADD COLUMN IF NOT EXISTS department_id INT NULL AFTER patient_id",
    "ALTER TABLE admissions ADD COLUMN IF NOT EXISTS bed_id INT NULL AFTER department_id",
    "ALTER TABLE admissions ADD COLUMN IF NOT EXISTS attending_doctor_id INT NULL AFTER bed_id",
    "ALTER TABLE admissions ADD COLUMN IF NOT EXISTS admission_date DATETIME NULL AFTER attending_doctor_id",
    "ALTER TABLE admissions ADD COLUMN IF NOT EXISTS admission_type ENUM('emergency', 'planned', 'transfer') NULL AFTER admission_date",
    "ALTER TABLE admissions ADD COLUMN IF NOT EXISTS reason TEXT NULL AFTER admission_type",
    "ALTER TABLE admissions ADD COLUMN IF NOT EXISTS diagnosis TEXT NULL AFTER reason",
    "ALTER TABLE admissions ADD COLUMN IF NOT EXISTS admitted_by INT NULL AFTER diagnosis",
];

foreach ($alterations as $sql) {
    try {
        $conn->query($sql);
        echo "<p style='color: green;'>✓ " . substr($sql, 0, 80) . "...</p>";
    } catch (Exception $e) {
        // Check if it's just a duplicate column error
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "<p style='color: gray;'>○ Column already exists: " . substr($sql, 0, 60) . "...</p>";
        } else {
            echo "<p style='color: orange;'>⚠ " . $e->getMessage() . "</p>";
        }
    }
}

// Add foreign keys if they don't exist
echo "<h3>Adding Foreign Keys...</h3>";

$foreign_keys = [
    "ALTER TABLE admissions ADD CONSTRAINT fk_adm_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT",
    "ALTER TABLE admissions ADD CONSTRAINT fk_adm_bed FOREIGN KEY (bed_id) REFERENCES beds(id) ON DELETE SET NULL",
    "ALTER TABLE admissions ADD CONSTRAINT fk_adm_doctor FOREIGN KEY (attending_doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT",
    "ALTER TABLE admissions ADD CONSTRAINT fk_adm_admitted_by FOREIGN KEY (admitted_by) REFERENCES users(id) ON DELETE RESTRICT",
];

foreach ($foreign_keys as $sql) {
    try {
        $conn->query($sql);
        echo "<p style='color: green;'>✓ Foreign key added</p>";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false || strpos($e->getMessage(), 'already exists') !== false) {
            echo "<p style='color: gray;'>○ Foreign key already exists</p>";
        } else {
            echo "<p style='color: orange;'>⚠ " . $e->getMessage() . "</p>";
        }
    }
}

echo "<hr>";
echo "<h3>Table Structure Updated!</h3>";
echo "<p><a href='check-admissions-structure.php'>Check Structure</a></p>";
echo "<p><a href='receptionist/bed-occupancy.php'>Test Bed Occupancy</a></p>";
?>
