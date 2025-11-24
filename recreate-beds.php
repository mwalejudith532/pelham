<?php
/**
 * Recreate beds with correct numbers after cleaning duplicates
 */

require_once 'includes/config.php';

$bedConfig = [
    'General Ward' => ['total' => 10, 'types' => ['standard' => 8, 'private' => 2]],
    'Emergency Department' => ['total' => 5, 'types' => ['emergency' => 5]],
    'Maternity Ward' => ['total' => 8, 'types' => ['standard' => 6, 'private' => 2]],
    'Pediatrics' => ['total' => 6, 'types' => ['pediatric' => 6]]
];

try {
    echo "<h2>Recreating Beds...</h2>";
    
    $pdo->beginTransaction();
    
    // Get departments
    $stmt = $pdo->query("SELECT id, name FROM departments ORDER BY name");
    $departments = $stmt->fetchAll();
    
    foreach ($departments as $dept) {
        $deptName = $dept['name'];
        $deptId = $dept['id'];
        
        if (!isset($bedConfig[$deptName])) {
            echo "<p style='color: orange;'>⚠ No bed config for {$deptName}</p>";
            continue;
        }
        
        $config = $bedConfig[$deptName];
        $bedNumber = 1;
        
        echo "<h4>{$deptName} (ID: {$deptId})</h4>";
        
        foreach ($config['types'] as $bedType => $count) {
            for ($i = 0; $i < $count; $i++) {
                $bedNum = str_pad($bedNumber, 3, '0', STR_PAD_LEFT);
                $bedName = substr($deptName, 0, 3) . '-' . $bedNum;
                
                $stmt = $pdo->prepare("
                    INSERT INTO beds (department_id, bed_number, bed_type, status)
                    VALUES (?, ?, ?, 'available')
                ");
                $stmt->execute([$deptId, $bedName, $bedType]);
                
                $bedNumber++;
            }
        }
        
        echo "<p style='color: green;'>✓ Created {$config['total']} beds</p>";
        
        // Update department counts
        $stmt = $pdo->prepare("
            UPDATE departments 
            SET total_beds = ?, available_beds = ?
            WHERE id = ?
        ");
        $stmt->execute([$config['total'], $config['total'], $deptId]);
    }
    
    $pdo->commit();
    
    echo "<h3 style='color: green;'>✓ Successfully recreated all beds!</h3>";
    
    // Show final counts
    echo "<h3>Final Bed Counts:</h3>";
    $stmt = $pdo->query("
        SELECT d.name, d.total_beds, d.available_beds, COUNT(b.id) as actual_beds
        FROM departments d
        LEFT JOIN beds b ON d.id = b.department_id
        GROUP BY d.id
        ORDER BY d.name
    ");
    $final = $stmt->fetchAll();
    
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr><th>Department</th><th>Total Beds</th><th>Available</th><th>Actual Beds</th></tr>";
    foreach ($final as $dept) {
        echo "<tr>";
        echo "<td>{$dept['name']}</td>";
        echo "<td>{$dept['total_beds']}</td>";
        echo "<td>{$dept['available_beds']}</td>";
        echo "<td>{$dept['actual_beds']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><p><strong>Total beds in clinic: 29</strong></p>";
    echo "<p><a href='receptionist/bed-occupancy.php'>View Bed Occupancy</a></p>";
    
} catch (PDOException $e) {
    $pdo->rollBack();
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
