<?php
require_once 'includes/config.php';

echo "<h2>Setting up Visitor Log System...</h2>";

$sql = file_get_contents('databases/setup-visitor-log.sql');

// Remove comments
$lines = explode("\n", $sql);
$clean_sql = '';
foreach ($lines as $line) {
    if (!preg_match('/^\s*--/', $line) && trim($line) !== '') {
        $clean_sql .= $line . "\n";
    }
}

// Split statements
$statements = array_filter(array_map('trim', explode(';', $clean_sql)));

$success = 0;
$errors = 0;

foreach ($statements as $statement) {
    if (empty($statement)) {
        continue;
    }
    
    try {
        $pdo->exec($statement);
        $success++;
        echo "<p style='color: green;'>✓ Executed: " . substr($statement, 0, 50) . "...</p>";
    } catch (Exception $e) {
        $errors++;
        echo "<p style='color: orange;'>⚠ " . $e->getMessage() . "</p>";
    }
}

echo "<hr>";
echo "<h3>Setup Complete!</h3>";
echo "<p>Successful: $success | Errors: $errors</p>";
echo "<p><a href='receptionist/visitor-log.php'>Go to Visitor Log</a></p>";
echo "<p><a href='receptionist/communications.php'>Go to Communications</a></p>";
?>
