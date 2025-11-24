<?php
require_once 'includes/config.php';

echo "<h2>Fix Password Column</h2>";

try {
    // Check if password_hash column exists
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('password_hash', $columns)) {
        echo "<p>Adding password_hash column...</p>";
        $pdo->exec("ALTER TABLE users ADD COLUMN password_hash VARCHAR(255) NOT NULL DEFAULT '' AFTER email");
        echo "<p>✅ Added password_hash column</p>";
    } else {
        echo "<p>✅ password_hash column already exists</p>";
    }

    // Check if password column exists and remove it if it's not needed
    if (in_array('password', $columns)) {
        echo "<p>Removing old password column...</p>";
        $pdo->exec("ALTER TABLE users DROP COLUMN password");
        echo "<p>✅ Removed old password column</p>";
    }

    // Set default password for users without password_hash
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE password_hash = '' OR password_hash IS NULL");
    $default_hash = password_hash('password123', PASSWORD_DEFAULT);
    $stmt->execute([$default_hash]);
    echo "<p>✅ Set default password for users without password_hash</p>";

    echo "<div class='alert alert-success mt-4'>";
    echo "<h4>🎉 Password Column Fixed!</h4>";
    echo "<p>The password_hash column is now correctly set up.</p>";
    echo "<p><strong>Default Password:</strong> password123 (change after login)</p>";
    echo "</div>";

} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h4>❌ Error</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fix Password Column | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
</head>
<body class="container mt-5">
</body>
</html>