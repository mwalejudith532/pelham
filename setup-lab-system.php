<?php
require_once 'includes/config.php';

echo "<h2>Setting up Lab System...</h2>";

// Read SQL file
$sql = file_get_contents('databases/setup-lab-system.sql');

// Split by delimiter changes and statements
$statements = [];
$current = '';
$delimiter = ';';

foreach (explode("\n", $sql) as $line) {
    // Skip comments
    if (preg_match('/^\s*--/', $line) || trim($line) === '') {
        continue;
    }
    
    // Check for delimiter change
    if (preg_match('/DELIMITER\s+(.+)/i', $line, $matches)) {
        $delimiter = trim($matches[1]);
        continue;
    }
    
    $current .= $line . "\n";
    
    // Check if statement is complete
    if (substr(trim($line), -strlen($delimiter)) === $delimiter) {
        $stmt = trim(substr($current, 0, -strlen($delimiter)));
        if (!empty($stmt)) {
            $statements[] = $stmt;
        }
        $current = '';
    }
}

// Execute statements
$success = 0;
$errors = 0;

foreach ($statements as $statement) {
    try {
        if (stripos($statement, 'CREATE VIEW') !== false || 
            stripos($statement, 'CREATE TRIGGER') !== false) {
            // Use mysqli for views and triggers
            if ($conn->query($statement)) {
                $success++;
                echo "<p style='color: green;'>✓ Executed: " . substr($statement, 0, 50) . "...</p>";
            }
        } else {
            // Use PDO for regular statements
            if ($pdo->exec($statement) !== false) {
                $success++;
                echo "<p style='color: green;'>✓ Executed: " . substr($statement, 0, 50) . "...</p>";
            }
        }
    } catch (Exception $e) {
        $errors++;
        echo "<p style='color: orange;'>⚠ " . $e->getMessage() . "</p>";
    }
}

echo "<hr>";
echo "<h3>Setup Complete!</h3>";
echo "<p>Successful: $success | Errors: $errors</p>";
echo "<p><a href='receptionist/lab-results.php'>Go to Lab Results</a></p>";
?>
