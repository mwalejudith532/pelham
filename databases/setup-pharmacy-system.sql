-- Comprehensive Pharmacy Management System

-- Pharmacists Table
CREATE TABLE IF NOT EXISTS pharmacists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    pharmacist_number VARCHAR(20) NOT NULL UNIQUE,
    license_number VARCHAR(100) NOT NULL,
    specialization VARCHAR(255) NULL,
    prescribing_authority BOOLEAN DEFAULT FALSE,
    avatar VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Medication Formulary
CREATE TABLE IF NOT EXISTS medication_formulary (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medication_name VARCHAR(255) NOT NULL,
    generic_name VARCHAR(255) NOT NULL,
    brand_names TEXT NULL,
    drug_class VARCHAR(100) NOT NULL,
    dosage_forms VARCHAR(255) NOT NULL,
    strengths VARCHAR(255) NOT NULL,
    route_of_administration VARCHAR(100) NOT NULL,
    indication TEXT NOT NULL,
    contraindications TEXT NULL,
    side_effects TEXT NULL,
    drug_interactions TEXT NULL,
    cost_per_unit DECIMAL(10,2) NOT NULL,
    formulary_status ENUM('preferred', 'alternative', 'non-formulary', 'restricted') DEFAULT 'preferred',
    requires_authorization BOOLEAN DEFAULT FALSE,
    stock_quantity INT DEFAULT 0,
    reorder_level INT DEFAULT 10,
    storage_requirements VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_medication_name (medication_name),
    INDEX idx_generic_name (generic_name),
    INDEX idx_drug_class (drug_class),
    INDEX idx_formulary_status (formulary_status)
);

-- Prescriptions (Enhanced)
CREATE TABLE IF NOT EXISTS prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    pharmacist_id INT NULL,
    prescription_number VARCHAR(50) UNIQUE NOT NULL,
    prescription_date DATETIME NOT NULL,
    status ENUM('pending', 'reviewed', 'dispensed', 'cancelled', 'on_hold') DEFAULT 'pending',
    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,
    dispensed_by INT NULL,
    dispensed_at DATETIME NULL,
    total_cost DECIMAL(10,2) DEFAULT 0.00,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
    FOREIGN KEY (pharmacist_id) REFERENCES pharmacists(id) ON DELETE SET NULL,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (dispensed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_patient (patient_id),
    INDEX idx_status (status),
    INDEX idx_prescription_date (prescription_date)
);

-- Prescription Items
CREATE TABLE IF NOT EXISTS prescription_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prescription_id INT NOT NULL,
    medication_id INT NOT NULL,
    medication_name VARCHAR(255) NOT NULL,
    dosage VARCHAR(100) NOT NULL,
    frequency VARCHAR(100) NOT NULL,
    duration VARCHAR(100) NOT NULL,
    quantity INT NOT NULL,
    instructions TEXT NOT NULL,
    refills_allowed INT DEFAULT 0,
    refills_remaining INT DEFAULT 0,
    unit_cost DECIMAL(10,2) NOT NULL,
    total_cost DECIMAL(10,2) NOT NULL,
    substitution_allowed BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE,
    FOREIGN KEY (medication_id) REFERENCES medication_formulary(id) ON DELETE RESTRICT
);

-- Medication Reviews
CREATE TABLE IF NOT EXISTS medication_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    pharmacist_id INT NOT NULL,
    review_date DATETIME NOT NULL,
    review_type ENUM('comprehensive', 'targeted', 'follow-up', 'deprescribing') NOT NULL,
    current_medications TEXT NOT NULL,
    medication_issues TEXT NULL,
    drug_interactions TEXT NULL,
    recommendations TEXT NOT NULL,
    deprescribing_opportunities TEXT NULL,
    patient_goals TEXT NULL,
    follow_up_required BOOLEAN DEFAULT FALSE,
    follow_up_date DATE NULL,
    status ENUM('completed', 'pending_action', 'referred') DEFAULT 'completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (pharmacist_id) REFERENCES pharmacists(id) ON DELETE RESTRICT,
    INDEX idx_patient (patient_id),
    INDEX idx_review_date (review_date)
);

-- Drug Interaction Alerts
CREATE TABLE IF NOT EXISTS drug_interaction_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    medication_1 VARCHAR(255) NOT NULL,
    medication_2 VARCHAR(255) NOT NULL,
    interaction_severity ENUM('minor', 'moderate', 'major', 'contraindicated') NOT NULL,
    interaction_description TEXT NOT NULL,
    clinical_significance TEXT NOT NULL,
    recommended_action TEXT NOT NULL,
    detected_by INT NOT NULL,
    detected_at DATETIME NOT NULL,
    resolved BOOLEAN DEFAULT FALSE,
    resolution_notes TEXT NULL,
    resolved_by INT NULL,
    resolved_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (detected_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_patient (patient_id),
    INDEX idx_severity (interaction_severity),
    INDEX idx_resolved (resolved)
);

-- Medication Errors & Adverse Events
CREATE TABLE IF NOT EXISTS medication_incidents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incident_type ENUM('medication_error', 'adverse_drug_event', 'near_miss', 'allergy_reaction') NOT NULL,
    severity ENUM('minor', 'moderate', 'severe', 'life_threatening') NOT NULL,
    patient_id INT NULL,
    medication_involved VARCHAR(255) NOT NULL,
    incident_description TEXT NOT NULL,
    contributing_factors TEXT NULL,
    immediate_action_taken TEXT NULL,
    preventive_measures TEXT NULL,
    reported_by INT NOT NULL,
    reported_at DATETIME NOT NULL,
    investigated_by INT NULL,
    investigation_notes TEXT NULL,
    status ENUM('reported', 'under_investigation', 'resolved', 'escalated') DEFAULT 'reported',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE SET NULL,
    FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (investigated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_incident_type (incident_type),
    INDEX idx_severity (severity),
    INDEX idx_status (status)
);

-- Patient Education Sessions
CREATE TABLE IF NOT EXISTS patient_education_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    pharmacist_id INT NOT NULL,
    session_date DATETIME NOT NULL,
    topic VARCHAR(255) NOT NULL,
    medications_discussed TEXT NOT NULL,
    education_provided TEXT NOT NULL,
    patient_understanding ENUM('poor', 'fair', 'good', 'excellent') NOT NULL,
    adherence_barriers TEXT NULL,
    follow_up_needed BOOLEAN DEFAULT FALSE,
    follow_up_date DATE NULL,
    materials_provided TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (pharmacist_id) REFERENCES pharmacists(id) ON DELETE RESTRICT,
    INDEX idx_patient (patient_id),
    INDEX idx_session_date (session_date)
);

-- Medication Use Policies
CREATE TABLE IF NOT EXISTS medication_policies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    policy_title VARCHAR(255) NOT NULL,
    policy_category ENUM('prescribing', 'dispensing', 'storage', 'disposal', 'safety', 'formulary', 'other') NOT NULL,
    policy_description TEXT NOT NULL,
    implementation_date DATE NOT NULL,
    review_date DATE NOT NULL,
    status ENUM('draft', 'active', 'under_review', 'archived') DEFAULT 'draft',
    created_by INT NOT NULL,
    approved_by INT NULL,
    approved_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_category (policy_category)
);

-- Medication Waste Tracking
CREATE TABLE IF NOT EXISTS medication_waste (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medication_id INT NOT NULL,
    medication_name VARCHAR(255) NOT NULL,
    quantity_wasted INT NOT NULL,
    reason ENUM('expired', 'damaged', 'recalled', 'patient_discontinued', 'duplicate_therapy', 'other') NOT NULL,
    cost_impact DECIMAL(10,2) NOT NULL,
    waste_date DATE NOT NULL,
    documented_by INT NOT NULL,
    prevention_notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medication_id) REFERENCES medication_formulary(id) ON DELETE RESTRICT,
    FOREIGN KEY (documented_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_waste_date (waste_date),
    INDEX idx_reason (reason)
);

-- Deprescribing Plans
CREATE TABLE IF NOT EXISTS deprescribing_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    pharmacist_id INT NOT NULL,
    medication_to_deprescribe VARCHAR(255) NOT NULL,
    reason_for_deprescribing TEXT NOT NULL,
    patient_goals TEXT NOT NULL,
    tapering_schedule TEXT NULL,
    monitoring_plan TEXT NOT NULL,
    start_date DATE NOT NULL,
    target_completion_date DATE NOT NULL,
    status ENUM('planned', 'in_progress', 'completed', 'discontinued') DEFAULT 'planned',
    outcome_notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (pharmacist_id) REFERENCES pharmacists(id) ON DELETE RESTRICT,
    INDEX idx_patient (patient_id),
    INDEX idx_status (status)
);

-- Views for reporting
CREATE OR REPLACE VIEW pending_prescription_reviews AS
SELECT 
    p.*,
    CONCAT(u.first_name, ' ', u.last_name) as patient_name,
    pat.patient_number,
    CONCAT(doc.first_name, ' ', doc.last_name) as doctor_name
FROM prescriptions p
JOIN patients pat ON p.patient_id = pat.id
JOIN users u ON pat.user_id = u.id
JOIN doctors d ON p.doctor_id = d.id
JOIN users doc ON d.user_id = doc.id
WHERE p.status = 'pending';

CREATE OR REPLACE VIEW critical_drug_interactions AS
SELECT 
    dia.*,
    CONCAT(u.first_name, ' ', u.last_name) as patient_name,
    pat.patient_number
FROM drug_interaction_alerts dia
JOIN patients pat ON dia.patient_id = pat.id
JOIN users u ON pat.user_id = u.id
WHERE dia.resolved = FALSE AND dia.interaction_severity IN ('major', 'contraindicated');

CREATE OR REPLACE VIEW low_stock_medications AS
SELECT 
    id,
    medication_name,
    generic_name,
    stock_quantity,
    reorder_level,
    (reorder_level - stock_quantity) as units_needed,
    cost_per_unit,
    (reorder_level - stock_quantity) * cost_per_unit as reorder_cost
FROM medication_formulary
WHERE stock_quantity <= reorder_level;

-- Insert sample pharmacist
INSERT INTO pharmacists (user_id, pharmacist_number, license_number, specialization, prescribing_authority)
SELECT 
    u.id,
    'PH0001',
    'PHLIC001',
    'Clinical Pharmacy',
    TRUE
FROM users u
WHERE u.email = 'pharmacist@pelham.com'
LIMIT 1
ON DUPLICATE KEY UPDATE pharmacist_number = pharmacist_number;