-- Create scheduled reports table
CREATE TABLE IF NOT EXISTS scheduled_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_type ENUM('appointments', 'payments', 'patients', 'doctor_performance', 'summary') NOT NULL,
    frequency ENUM('daily', 'weekly', 'monthly') NOT NULL,
    email_recipients TEXT NOT NULL,
    format ENUM('csv', 'excel', 'pdf') DEFAULT 'csv',
    last_sent DATETIME NULL,
    next_send DATETIME NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by INT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert default scheduled reports
INSERT INTO scheduled_reports (report_type, frequency, email_recipients, format, next_send, created_by) VALUES
('summary', 'daily', 'admin@pelhamclinic.com', 'excel', DATE_ADD(NOW(), INTERVAL 1 DAY), 1),
('appointments', 'weekly', 'admin@pelhamclinic.com', 'csv', DATE_ADD(NOW(), INTERVAL 1 WEEK), 1),
('payments', 'monthly', 'admin@pelhamclinic.com,finance@pelhamclinic.com', 'excel', DATE_ADD(NOW(), INTERVAL 1 MONTH), 1);
