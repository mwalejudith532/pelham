<?php
/**
 * Analyze database structure to identify all entities
 */

require_once 'includes/config.php';

try {
    echo "<h2>Database Structure Analysis</h2>";
    
    // Get all tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Total Entities (Tables): " . count($tables) . "</h3>";
    
    echo "<h3>Entity List:</h3><ol>";
    foreach ($tables as $table) {
        echo "<li><strong>$table</strong></li>";
    }
    echo "</ol>";
    
    echo "<h3>Detailed Entity Structure:</h3>";
    
    foreach ($tables as $table) {
        echo "<h4>Entity: $table</h4>";
        
        // Get table structure
        $stmt = $pdo->query("DESCRIBE $table");
        $columns = $stmt->fetchAll();
        
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse; margin-bottom: 20px;'>";
        echo "<tr style='background: #f0f0f0;'><th>Attribute</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        
        foreach ($columns as $col) {
            $keyType = '';
            if ($col['Key'] == 'PRI') $keyType = 'PRIMARY KEY';
            elseif ($col['Key'] == 'MUL') $keyType = 'FOREIGN KEY';
            elseif ($col['Key'] == 'UNI') $keyType = 'UNIQUE';
            
            echo "<tr>";
            echo "<td><strong>{$col['Field']}</strong></td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td style='color: " . ($keyType ? 'red' : 'black') . ";'>{$keyType}</td>";
            echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Get foreign key relationships
    echo "<h3>Relationships (Foreign Keys):</h3>";
    
    $stmt = $pdo->query("
        SELECT 
            TABLE_NAME,
            COLUMN_NAME,
            REFERENCED_TABLE_NAME,
            REFERENCED_COLUMN_NAME
        FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
        WHERE REFERENCED_TABLE_SCHEMA = DATABASE()
        AND REFERENCED_TABLE_NAME IS NOT NULL
        ORDER BY TABLE_NAME, COLUMN_NAME
    ");
    $relationships = $stmt->fetchAll();
    
    if (empty($relationships)) {
        echo "<p>No foreign key relationships found.</p>";
    } else {
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr style='background: #f0f0f0;'><th>From Table</th><th>From Column</th><th>To Table</th><th>To Column</th><th>Relationship</th></tr>";
        
        foreach ($relationships as $rel) {
            echo "<tr>";
            echo "<td><strong>{$rel['TABLE_NAME']}</strong></td>";
            echo "<td>{$rel['COLUMN_NAME']}</td>";
            echo "<td><strong>{$rel['REFERENCED_TABLE_NAME']}</strong></td>";
            echo "<td>{$rel['REFERENCED_COLUMN_NAME']}</td>";
            echo "<td>{$rel['TABLE_NAME']} → {$rel['REFERENCED_TABLE_NAME']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>