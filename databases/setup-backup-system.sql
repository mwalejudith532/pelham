-- Backup and Recovery System

-- Backup Logs Table
CREATE TABLE IF NOT EXISTS backup_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    backup_type ENUM('full', 'incremental', 'differential') NOT NULL,
    backup_path VARCHAR(500) NOT NULL,
    file_size BIGINT NOT NULL,
    status ENUM('started', 'completed', 'failed') NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NULL,
    error_message TEXT NULL,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- System Maintenance Table
CREATE TABLE IF NOT EXISTS system_maintenance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    maintenance_type ENUM('backup', 'cleanup', 'update', 'repair') NOT NULL,
    description TEXT NOT NULL,
    scheduled_time DATETIME NOT NULL,
    status ENUM('scheduled', 'running', 'completed', 'failed') DEFAULT 'scheduled',
    start_time DATETIME NULL,
    end_time DATETIME NULL,
    result_message TEXT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Insert default backup schedule
INSERT INTO system_maintenance (maintenance_type, description, scheduled_time, created_by) VALUES
('backup', 'Daily database backup', DATE_ADD(NOW(), INTERVAL 1 DAY), 1),
('cleanup', 'Weekly log cleanup', DATE_ADD(NOW(), INTERVAL 7 DAY), 1);