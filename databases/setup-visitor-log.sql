-- Visitor Log System for Reception

CREATE TABLE IF NOT EXISTS visitor_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    visitor_name VARCHAR(100) NOT NULL,
    visitor_phone VARCHAR(20) NOT NULL,
    purpose ENUM('Patient Visit', 'Consultation', 'Delivery', 'Meeting', 'Other') NOT NULL,
    visiting_patient_id INT NULL,
    visiting_staff_id INT NULL,
    check_in_time DATETIME NOT NULL,
    check_out_time DATETIME NULL,
    checked_in_by INT NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (visiting_patient_id) REFERENCES patients(id) ON DELETE SET NULL,
    FOREIGN KEY (visiting_staff_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (checked_in_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_check_in_date (check_in_time),
    INDEX idx_visitor_phone (visitor_phone)
);

-- Communication Log for tracking patient communications
CREATE TABLE IF NOT EXISTS communication_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NULL,
    communication_type ENUM('phone', 'email', 'sms', 'in-person', 'other') NOT NULL,
    direction ENUM('incoming', 'outgoing') NOT NULL,
    subject VARCHAR(255) NULL,
    message TEXT NOT NULL,
    handled_by INT NOT NULL,
    communication_date DATETIME NOT NULL,
    follow_up_required BOOLEAN DEFAULT FALSE,
    follow_up_date DATE NULL,
    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE SET NULL,
    FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_patient (patient_id),
    INDEX idx_communication_date (communication_date),
    INDEX idx_follow_up (follow_up_required, follow_up_date)
);

-- Reception Tasks for daily task management
CREATE TABLE IF NOT EXISTS reception_tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_title VARCHAR(255) NOT NULL,
    task_description TEXT NULL,
    task_type ENUM('appointment', 'billing', 'filing', 'communication', 'other') NOT NULL,
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    assigned_to INT NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('pending', 'in-progress', 'completed', 'cancelled') DEFAULT 'pending',
    completed_at DATETIME NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_assigned (assigned_to, status),
    INDEX idx_due_date (due_date)
);

-- Insert sample data
INSERT INTO communication_log (patient_id, communication_type, direction, subject, message, handled_by, communication_date) 
SELECT 
    p.id,
    'phone',
    'incoming',
    'Appointment Inquiry',
    'Patient called to inquire about appointment availability',
    1,
    NOW()
FROM patients p
LIMIT 1;