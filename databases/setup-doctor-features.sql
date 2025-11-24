-- Enhanced Doctor Portal Features

-- Treatment Plans Table (enhanced)
CREATE TABLE IF NOT EXISTS treatment_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    diagnosis TEXT NOT NULL,
    treatment_plan TEXT NOT NULL,
    medications TEXT NULL,
    start_date DATE NOT NULL,
    review_date DATE NOT NULL,
    special_instructions TEXT NULL,
    status ENUM('active', 'completed', 'discontinued') DEFAULT 'active',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_patient (patient_id),
    INDEX idx_doctor (doctor_id),
    INDEX idx_status (status)
);

-- Patient Safety Alerts
CREATE TABLE IF NOT EXISTS patient_safety_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    alert_type ENUM('allergy', 'drug_interaction', 'critical_condition', 'fall_risk', 'infection_risk', 'other') NOT NULL,
    severity ENUM('low', 'medium', 'high', 'critical') NOT NULL,
    alert_message TEXT NOT NULL,
    action_required TEXT NULL,
    reported_by INT NOT NULL,
    resolved BOOLEAN DEFAULT FALSE,
    resolved_by INT NULL,
    resolved_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_patient (patient_id),
    INDEX idx_severity (severity),
    INDEX idx_resolved (resolved)
);

-- Quality Improvement Suggestions
CREATE TABLE IF NOT EXISTS quality_improvement_suggestions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category ENUM('patient_care', 'safety', 'efficiency', 'communication', 'equipment', 'training', 'other') NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    suggested_solution TEXT NULL,
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    status ENUM('submitted', 'under_review', 'approved', 'implemented', 'rejected') DEFAULT 'submitted',
    submitted_by INT NOT NULL,
    reviewed_by INT NULL,
    review_notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (submitted_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_priority (priority)
);

-- Patient Consent Records
CREATE TABLE IF NOT EXISTS patient_consents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    consent_type ENUM('treatment', 'surgery', 'anesthesia', 'blood_transfusion', 'research', 'data_sharing', 'other') NOT NULL,
    procedure_name VARCHAR(255) NULL,
    consent_given BOOLEAN NOT NULL,
    consent_date DATETIME NOT NULL,
    risks_explained BOOLEAN DEFAULT TRUE,
    alternatives_discussed BOOLEAN DEFAULT TRUE,
    questions_answered BOOLEAN DEFAULT TRUE,
    witness_id INT NULL,
    obtained_by INT NOT NULL,
    consent_document_path VARCHAR(500) NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (witness_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (obtained_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_patient (patient_id),
    INDEX idx_consent_type (consent_type)
);

-- Clinical Notes (SOAP format)
CREATE TABLE IF NOT EXISTS clinical_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_id INT NULL,
    note_date DATETIME NOT NULL,
    subjective TEXT NULL COMMENT 'Patient complaints and symptoms',
    objective TEXT NULL COMMENT 'Physical examination findings',
    assessment TEXT NULL COMMENT 'Diagnosis and clinical impression',
    plan TEXT NULL COMMENT 'Treatment plan and follow-up',
    vital_signs JSON NULL COMMENT 'BP, HR, Temp, RR, SpO2, etc.',
    confidential BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
    INDEX idx_patient (patient_id),
    INDEX idx_doctor (doctor_id),
    INDEX idx_note_date (note_date)
);

-- Doctor Availability Schedule
CREATE TABLE IF NOT EXISTS doctor_availability (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    day_of_week ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    location VARCHAR(100) NULL,
    max_patients INT DEFAULT 20,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    INDEX idx_doctor_day (doctor_id, day_of_week),
    UNIQUE KEY unique_doctor_schedule (doctor_id, day_of_week, start_time)
);

-- Referrals
CREATE TABLE IF NOT EXISTS referrals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    referring_doctor_id INT NOT NULL,
    referred_to_doctor_id INT NULL,
    referred_to_facility VARCHAR(255) NULL,
    specialty_needed VARCHAR(100) NOT NULL,
    reason TEXT NOT NULL,
    urgency ENUM('routine', 'urgent', 'emergency') DEFAULT 'routine',
    referral_date DATE NOT NULL,
    status ENUM('pending', 'accepted', 'completed', 'cancelled') DEFAULT 'pending',
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (referring_doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
    FOREIGN KEY (referred_to_doctor_id) REFERENCES doctors(id) ON DELETE SET NULL,
    INDEX idx_patient (patient_id),
    INDEX idx_referring_doctor (referring_doctor_id),
    INDEX idx_status (status)
);

-- Views for easy access
CREATE OR REPLACE VIEW active_treatment_plans AS
SELECT 
    tp.*,
    CONCAT(u.first_name, ' ', u.last_name) as patient_name,
    p.patient_number,
    CONCAT(doc.first_name, ' ', doc.last_name) as doctor_name,
    d.specialization
FROM treatment_plans tp
JOIN patients p ON tp.patient_id = p.id
JOIN users u ON p.user_id = u.id
JOIN doctors d ON tp.doctor_id = d.id
JOIN users doc ON d.user_id = doc.id
WHERE tp.status = 'active';

CREATE OR REPLACE VIEW critical_safety_alerts AS
SELECT 
    psa.*,
    CONCAT(u.first_name, ' ', u.last_name) as patient_name,
    p.patient_number,
    CONCAT(rep.first_name, ' ', rep.last_name) as reported_by_name
FROM patient_safety_alerts psa
JOIN patients p ON psa.patient_id = p.id
JOIN users u ON p.user_id = u.id
JOIN users rep ON psa.reported_by = rep.id
WHERE psa.resolved = FALSE AND psa.severity IN ('high', 'critical');