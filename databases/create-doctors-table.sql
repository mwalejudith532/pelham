-- Create doctors table if it doesn't exist
CREATE TABLE IF NOT EXISTS doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    doctor_number VARCHAR(20) NOT NULL UNIQUE,
    specialization VARCHAR(255) NOT NULL,
    license_number VARCHAR(100) NOT NULL,
    avatar VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert demo doctor if not exists
INSERT IGNORE INTO users (email, password_hash, role, first_name, last_name, phone) 
VALUES ('doctor@pelham.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'John', 'Smith', '0979918045');

-- Get the user ID for the demo doctor
SET @doctor_user_id = (SELECT id FROM users WHERE email = 'doctor@pelham.com');

-- Insert doctor record if not exists
INSERT IGNORE INTO doctors (user_id, doctor_number, specialization, license_number) 
VALUES (@doctor_user_id, 'DR0001', 'General Medicine', 'LIC001');