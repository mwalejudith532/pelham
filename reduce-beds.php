<?php
/**
 * Reduce the number of beds to realistic numbers for a small clinic
 */

require_once 'includes/config.php';

// New bed counts for each department
$newBedCounts = [
    'General Ward' => 10,        // Reduced from 20
    'Emergency Department' => 5,  // Reduced from 10
    'Maternity Ward' => 8,        // Reduced from 15
    'Pediatrics' => 6             // Reduced from 12
];

try {
    echo "<h2>Reducing Bed Counts...</h2>";
    
    $pdo->beginTransaction();
    
    // Get all departments
    $stmt = $pdo->query("SELECT id, name, total_beds FROM departments");
    $departments = $stmt->fetchAll();
    
    echo "<h3>Current Bed Counts:</h3><ul>";
    foreach ($departments as $dept) {
        echo "<li>{$dept['name']}: {$dept['total_beds']} beds</li>";
    }
    echo "</ul>";
    
    foreach ($departments as $dept) {
        $deptName = $dept['name'];
        $currentBeds = $dept['total_beds'];
        
        // Find the new bed count for this department
        $newBedCount = null;
        foreach ($newBedCounts as $name => $count) {
            if (stripos($deptName, $name) !== false) {
                $newBedCount = $count;
                break;
            }
        }
        
        if ($newBedCount === null) {
            echo "<p style='color: orange;'>⚠ Skipping {$deptName} - no new count specified</p>";
            continue;
        }
        
        if ($currentBeds <= $newBedCount) {
            echo "<p style='color: blue;'>✓ {$deptName} already has {$currentBeds} beds (target: {$newBedCount})</p>";
            continue;
        }
        
        // Calculate how many beds to remove
        $bedsToRemove = $currentBeds - $newBedCount;
        
        // Get bed IDs to remove (remove the highest numbered beds)
        $stmt = $pdo->prepare("
            SELECT id FROM beds 
            WHERE department_id = ? 
            ORDER BY bed_number DESC 
            LIMIT ?
        ");
        $stmt->execute([$dept['id'], $bedsToRemove]);
        $bedsToDelete = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (!empty($bedsToDelete)) {
            // Delete the beds
            $placeholders = str_repeat('?,', count($bedsToDelete) - 1) . '?';
            $stmt = $pdo->prepare("DELETE FROM beds WHERE id IN ($placeholders)");
            $stmt->execute($bedsToDelete);
            
            echo "<p style='color: green;'>✓ Removed {$bedsToRemove} beds from {$deptName} ({$currentBeds} → {$newBedCount})</p>";
        }
        
        // Update department bed counts
        $stmt = $pdo->prepare("
            UPDATE departments 
            SET total_beds = ?, 
                available_beds = (SELECT COUNT(*) FROM beds WHERE department_id = ? AND status = 'available')
            WHERE id = ?
        ");
        $stmt->execute([$newBedCount, $dept['id'], $dept['id']]);
    }
    
    $pdo->commit();
    
    echo "<h3 style='color: green;'>✓ Successfully reduced bed counts!</h3>";
    
    // Show updated bed counts
    echo "<h3>Updated Bed Counts:</h3>";
    $stmt = $pdo->query("SELECT name, total_beds, available_beds FROM departments ORDER BY name");
    $updated = $stmt->fetchAll();
    
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr><th>Department</th><th>Total Beds</th><th>Available Beds</th></tr>";
    foreach ($updated as $dept) {
        echo "<tr>";
        echo "<td>{$dept['name']}</td>";
        echo "<td>{$dept['total_beds']}</td>";
        echo "<td>{$dept['available_beds']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><p><a href='receptionist/bed-occupancy.php'>View Bed Occupancy</a></p>";
    
} catch (PDOException $e) {
    $pdo->rollBack();
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
