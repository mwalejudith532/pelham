<?php
/**
 * Remove duplicate departments and consolidate their beds
 */

require_once 'includes/config.php';

try {
    echo "<h2>Cleaning Duplicate Departments...</h2>";
    
    $pdo->beginTransaction();
    
    // Get all departments grouped by name
    $stmt = $pdo->query("
        SELECT name, GROUP_CONCAT(id ORDER BY id) as ids, COUNT(*) as count
        FROM departments
        GROUP BY name
        HAVING count > 1
    ");
    $duplicates = $stmt->fetchAll();
    
    if (empty($duplicates)) {
        echo "<p style='color: green;'>✓ No duplicate departments found!</p>";
        $pdo->rollBack();
        exit;
    }
    
    echo "<h3>Found Duplicate Departments:</h3><ul>";
    foreach ($duplicates as $dup) {
        echo "<li>{$dup['name']} - {$dup['count']} copies (IDs: {$dup['ids']})</li>";
    }
    echo "</ul>";
    
    foreach ($duplicates as $dup) {
        $ids = explode(',', $dup['ids']);
        $keepId = $ids[0]; // Keep the first one
        $removeIds = array_slice($ids, 1); // Remove the rest
        
        echo "<h4>Processing: {$dup['name']}</h4>";
        echo "<p>Keeping department ID: $keepId</p>";
        echo "<p>Removing department IDs: " . implode(', ', $removeIds) . "</p>";
        
        // Move all beds from duplicate departments to the one we're keeping
        foreach ($removeIds as $removeId) {
            // Get beds from the department to be removed
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM beds WHERE department_id = ?");
            $stmt->execute([$removeId]);
            $bedCount = $stmt->fetchColumn();
            
            if ($bedCount > 0) {
                // Update beds to point to the department we're keeping
                $stmt = $pdo->prepare("UPDATE beds SET department_id = ? WHERE department_id = ?");
                $stmt->execute([$keepId, $removeId]);
                echo "<p style='color: blue;'>  ✓ Moved $bedCount beds from dept $removeId to dept $keepId</p>";
            }
            
            // Delete the duplicate department
            $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
            $stmt->execute([$removeId]);
            echo "<p style='color: green;'>  ✓ Deleted duplicate department ID: $removeId</p>";
        }
        
        // Update the kept department's bed counts
        $stmt = $pdo->prepare("
            UPDATE departments 
            SET total_beds = (SELECT COUNT(*) FROM beds WHERE department_id = ?),
                available_beds = (SELECT COUNT(*) FROM beds WHERE department_id = ? AND status = 'available')
            WHERE id = ?
        ");
        $stmt->execute([$keepId, $keepId, $keepId]);
        echo "<p style='color: green;'>  ✓ Updated bed counts for {$dup['name']}</p>";
    }
    
    $pdo->commit();
    
    echo "<h3 style='color: green;'>✓ Successfully cleaned duplicate departments!</h3>";
    
    // Show final department list
    echo "<h3>Final Department List:</h3>";
    $stmt = $pdo->query("
        SELECT id, name, total_beds, available_beds 
        FROM departments 
        ORDER BY name
    ");
    $final = $stmt->fetchAll();
    
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Department</th><th>Total Beds</th><th>Available Beds</th></tr>";
    foreach ($final as $dept) {
        echo "<tr>";
        echo "<td>{$dept['id']}</td>";
        echo "<td>{$dept['name']}</td>";
        echo "<td>{$dept['total_beds']}</td>";
        echo "<td>{$dept['available_beds']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><p><a href='receptionist/bed-occupancy.php'>View Bed Occupancy</a></p>";
    echo "<p><a href='receptionist/admissions.php'>View Admissions</a></p>";
    
} catch (PDOException $e) {
    $pdo->rollBack();
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
