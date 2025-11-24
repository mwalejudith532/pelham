<?php
// Database Backup Script
require_once '../includes/config.php';

// Configuration
$backup_dir = '../backups/';
$max_backups = 30; // Keep 30 days of backups

// Create backup directory if it doesn't exist
if (!is_dir($backup_dir)) {
    mkdir($backup_dir, 0755, true);
}

// Generate backup filename
$timestamp = date('Y-m-d_H-i-s');
$backup_file = $backup_dir . "clinic_backup_{$timestamp}.sql";

// Log backup start
$stmt = $conn->prepare("INSERT INTO backup_logs (backup_type, backup_path, file_size, status, start_time) VALUES ('full', ?, 0, 'started', NOW())");
$stmt->bind_param("s", $backup_file);
$stmt->execute();
$backup_log_id = $conn->insert_id;

try {
    // Get database credentials from config
    $host = DB_HOST;
    $username = DB_USER;
    $password = DB_PASS;
    $database = DB_NAME;
    
    // Create mysqldump command
    $command = "mysqldump --host={$host} --user={$username} --password={$password} --single-transaction --routines --triggers {$database} > {$backup_file}";
    
    // Execute backup
    $output = [];
    $return_code = 0;
    exec($command, $output, $return_code);
    
    if ($return_code === 0 && file_exists($backup_file)) {
        $file_size = filesize($backup_file);
        
        // Update backup log - success
        $stmt = $conn->prepare("UPDATE backup_logs SET status = 'completed', end_time = NOW(), file_size = ? WHERE id = ?");
        $stmt->bind_param("ii", $file_size, $backup_log_id);
        $stmt->execute();
        
        echo "Backup completed successfully: {$backup_file} ({$file_size} bytes)\n";
        
        // Clean up old backups
        cleanupOldBackups($backup_dir, $max_backups);
        
    } else {
        throw new Exception("Backup command failed with return code: {$return_code}");
    }
    
} catch (Exception $e) {
    // Update backup log - failed
    $error_message = $e->getMessage();
    $stmt = $conn->prepare("UPDATE backup_logs SET status = 'failed', end_time = NOW(), error_message = ? WHERE id = ?");
    $stmt->bind_param("si", $error_message, $backup_log_id);
    $stmt->execute();
    
    echo "Backup failed: {$error_message}\n";
    
    // Remove failed backup file
    if (file_exists($backup_file)) {
        unlink($backup_file);
    }
}

function cleanupOldBackups($backup_dir, $max_backups) {
    $files = glob($backup_dir . 'clinic_backup_*.sql');
    
    if (count($files) > $max_backups) {
        // Sort by modification time (oldest first)
        usort($files, function($a, $b) {
            return filemtime($a) - filemtime($b);
        });
        
        // Remove oldest files
        $files_to_remove = array_slice($files, 0, count($files) - $max_backups);
        foreach ($files_to_remove as $file) {
            unlink($file);
            echo "Removed old backup: " . basename($file) . "\n";
        }
    }
}
?>