-- ADT (Admission, Discharge, Transfer) System Database Tables

-- Departments/Wards Table
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type ENUM('inpatient', 'outpatient', 'emergency', 'icu', 'surgery') NOT NULL,
    total_beds INT DEFAULT 0,
    available_beds INT DEFAULT 0,
    head_doctor_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (head_doctor_id) REFERENCES doctors(id) ON DELETE SET NULL
);

-- Beds Table
CREATE TABLE IF NOT EXISTS beds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bed_number VARCHAR(20) NOT NULL,
    department_id INT NOT NULL,
    status ENUM('available', 'occupied', 'maintenance', 'reserved') DEFAULT 'available',
    bed_type ENUM('general', 'private', 'icu', 'emergency') DEFAULT 'general',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    UNIQUE KEY unique_bed (department_id, bed_number)
);

-- Admissions Table
CREATE TABLE IF NOT EXISTS admissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admission_number VARCHAR(50) UNIQUE NOT NULL,
    patient_id INT NOT NULL,
    department_id INT NOT NULL,
    bed_id INT NULL,
    attending_doctor_id INT NOT NULL,
    admission_date DATETIME NOT NULL,
    admission_type ENUM('emergency', 'planned', 'transfer') NOT NULL,
    reason TEXT NOT NULL,
    diagnosis TEXT NULL,
    status ENUM('admitted', 'discharged', 'transferred') DEFAULT 'admitted',
    admitted_by INT NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    FOREIGN KEY (bed_id) REFERENCES beds(id) ON DELETE SET NULL,
    FOREIGN KEY (attending_doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
    FOREIGN KEY (admitted_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Discharges Table
CREATE TABLE IF NOT EXISTS discharges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admission_id INT NOT NULL,
    discharge_date DATETIME NOT NULL,
    discharge_type ENUM('normal', 'against_medical_advice', 'transfer', 'deceased') NOT NULL,
    discharge_summary TEXT NOT NULL,
    final_diagnosis TEXT NOT NULL,
    follow_up_instructions TEXT NULL,
    medications_prescribed TEXT NULL,
    discharged_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admission_id) REFERENCES admissions(id) ON DELETE CASCADE,
    FOREIGN KEY (discharged_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Transfers Table
CREATE TABLE IF NOT EXISTS transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admission_id INT NOT NULL,
    from_department_id INT NOT NULL,
    to_department_id INT NOT NULL,
    from_bed_id INT NULL,
    to_bed_id INT NULL,
    transfer_date DATETIME NOT NULL,
    reason TEXT NOT NULL,
    transferred_by INT NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admission_id) REFERENCES admissions(id) ON DELETE CASCADE,
    FOREIGN KEY (from_department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    FOREIGN KEY (to_department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    FOREIGN KEY (from_bed_id) REFERENCES beds(id) ON DELETE SET NULL,
    FOREIGN KEY (to_bed_id) REFERENCES beds(id) ON DELETE SET NULL,
    FOREIGN KEY (transferred_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Insert Sample Departments
INSERT INTO departments (name, type, total_beds, available_beds) VALUES
('General Ward', 'inpatient', 20, 20),
('Emergency Department', 'emergency', 10, 10),
('Intensive Care Unit', 'icu', 8, 8),
('Maternity Ward', 'inpatient', 15, 15),
('Pediatrics', 'inpatient', 12, 12),
('Surgery Ward', 'surgery', 10, 10);

-- Insert Sample Beds for General Ward (Department ID 1)
INSERT INTO beds (bed_number, department_id, bed_type) VALUES
('GW-101', 1, 'general'),
('GW-102', 1, 'general'),
('GW-103', 1, 'general'),
('GW-104', 1, 'general'),
('GW-105', 1, 'general'),
('GW-201', 1, 'private'),
('GW-202', 1, 'private');

-- Insert Sample Beds for ICU (Department ID 3)
INSERT INTO beds (bed_number, department_id, bed_type) VALUES
('ICU-01', 3, 'icu'),
('ICU-02', 3, 'icu'),
('ICU-03', 3, 'icu'),
('ICU-04', 3, 'icu');

-- Insert Sample Beds for Emergency (Department ID 2)
INSERT INTO beds (bed_number, department_id, bed_type) VALUES
('ER-01', 2, 'emergency'),
('ER-02', 2, 'emergency'),
('ER-03', 2, 'emergency');

-- Triggers for automatic bed management
DELIMITER //

-- Trigger to update bed status when patient is admitted
CREATE TRIGGER after_admission_insert 
AFTER INSERT ON admissions
FOR EACH ROW
BEGIN
    IF NEW.bed_id IS NOT NULL THEN
        UPDATE beds SET status = 'occupied' WHERE id = NEW.bed_id;
        UPDATE departments SET available_beds = available_beds - 1 WHERE id = NEW.department_id;
    END IF;
END//

-- Trigger to free bed when patient is discharged
CREATE TRIGGER after_discharge_insert 
AFTER INSERT ON discharges
FOR EACH ROW
BEGIN
    DECLARE bed_id_var INT;
    DECLARE dept_id_var INT;
    
    SELECT bed_id, department_id INTO bed_id_var, dept_id_var 
    FROM admissions WHERE id = NEW.admission_id;
    
    IF bed_id_var IS NOT NULL THEN
        UPDATE beds SET status = 'available' WHERE id = bed_id_var;
        UPDATE departments SET available_beds = available_beds + 1 WHERE id = dept_id_var;
    END IF;
    
    UPDATE admissions SET status = 'discharged' WHERE id = NEW.admission_id;
END//

-- Trigger to handle bed changes during transfers
CREATE TRIGGER after_transfer_insert 
AFTER INSERT ON transfers
FOR EACH ROW
BEGIN
    -- Free the old bed
    IF NEW.from_bed_id IS NOT NULL THEN
        UPDATE beds SET status = 'available' WHERE id = NEW.from_bed_id;
        UPDATE departments SET available_beds = available_beds + 1 WHERE id = NEW.from_department_id;
    END IF;
    
    -- Occupy the new bed
    IF NEW.to_bed_id IS NOT NULL THEN
        UPDATE beds SET status = 'occupied' WHERE id = NEW.to_bed_id;
        UPDATE departments SET available_beds = available_beds - 1 WHERE id = NEW.to_department_id;
    END IF;
    
    -- Update admission record
    UPDATE admissions 
    SET department_id = NEW.to_department_id, bed_id = NEW.to_bed_id 
    WHERE id = NEW.admission_id;
END//

DELIMITER ;

-- Views for easy reporting
CREATE VIEW current_admissions AS
SELECT 
    a.id,
    a.admission_number,
    p.first_name,
    p.last_name,
    p.phone,
    d.name as department,
    b.bed_number,
    doc.first_name as doctor_first_name,
    doc.last_name as doctor_last_name,
    a.admission_date,
    a.reason,
    a.status
FROM admissions a
JOIN patients p ON a.patient_id = p.id
JOIN departments d ON a.department_id = d.id
LEFT JOIN beds b ON a.bed_id = b.id
JOIN doctors doc ON a.attending_doctor_id = doc.id
WHERE a.status = 'admitted';

CREATE VIEW bed_occupancy AS
SELECT 
    d.name as department,
    d.total_beds,
    d.available_beds,
    (d.total_beds - d.available_beds) as occupied_beds,
    ROUND(((d.total_beds - d.available_beds) / d.total_beds) * 100, 2) as occupancy_rate
FROM departments d;

-- Function to generate admission number
DELIMITER //
CREATE FUNCTION generate_admission_number() 
RETURNS VARCHAR(50)
READS SQL DATA
DETERMINISTIC
BEGIN
    DECLARE next_num INT;
    DECLARE admission_num VARCHAR(50);
    
    SELECT COALESCE(MAX(CAST(SUBSTRING(admission_number, 4) AS UNSIGNED)), 0) + 1 
    INTO next_num 
    FROM admissions 
    WHERE admission_number LIKE CONCAT(DATE_FORMAT(NOW(), '%y'), '%');
    
    SET admission_num = CONCAT(DATE_FORMAT(NOW(), '%y'), LPAD(next_num, 4, '0'));
    
    RETURN admission_num;
END//
DELIMITER ;