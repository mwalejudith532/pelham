-- Automated Billing System Database Schema
-- Pelham Clinic Hospital Management System

-- Service Items Table
CREATE TABLE IF NOT EXISTS service_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    category ENUM('consultation', 'procedure', 'lab', 'medication', 'imaging', 'therapy', 'other') NOT NULL DEFAULT 'other',
    base_price DECIMAL(10,2) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Service Pricing History Table
CREATE TABLE IF NOT EXISTS service_pricing_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    service_id INT NOT NULL,
    old_price DECIMAL(10,2),
    new_price DECIMAL(10,2) NOT NULL,
    changed_by INT,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES service_items(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_service (service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Invoice Items Table (extends existing invoices)
CREATE TABLE IF NOT EXISTS invoice_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_id INT NOT NULL,
    service_id INT,
    description VARCHAR(255) NOT NULL,
    quantity INT DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES service_items(id) ON DELETE SET NULL,
    INDEX idx_invoice (invoice_id),
    INDEX idx_service (service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Subscription Plans Table
CREATE TABLE IF NOT EXISTS subscription_plans (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    billing_cycle ENUM('monthly', 'quarterly', 'annual') NOT NULL,
    features TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Patient Subscriptions Table
CREATE TABLE IF NOT EXISTS patient_subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    plan_id INT NOT NULL,
    start_date DATE NOT NULL,
    next_billing_date DATE NOT NULL,
    last_billing_date DATE,
    status ENUM('active', 'paused', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE RESTRICT,
    INDEX idx_patient (patient_id),
    INDEX idx_status (status),
    INDEX idx_next_billing (next_billing_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insurance Providers Table
CREATE TABLE IF NOT EXISTS insurance_providers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    contact_email VARCHAR(255),
    contact_phone VARCHAR(20),
    claim_submission_method ENUM('email', 'portal', 'api', 'manual') DEFAULT 'email',
    submission_email VARCHAR(255),
    portal_url VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Patient Insurance Table
CREATE TABLE IF NOT EXISTS patient_insurance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    provider_id INT NOT NULL,
    policy_number VARCHAR(100) NOT NULL,
    coverage_start DATE,
    coverage_end DATE,
    is_primary BOOLEAN DEFAULT TRUE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (provider_id) REFERENCES insurance_providers(id) ON DELETE RESTRICT,
    INDEX idx_patient (patient_id),
    INDEX idx_provider (provider_id),
    INDEX idx_policy (policy_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insurance Claims Table
CREATE TABLE IF NOT EXISTS insurance_claims (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_id INT NOT NULL,
    patient_insurance_id INT NOT NULL,
    claim_number VARCHAR(100) UNIQUE,
    claim_amount DECIMAL(10,2) NOT NULL,
    status ENUM('submitted', 'pending', 'approved', 'rejected', 'paid') DEFAULT 'submitted',
    submitted_date DATE,
    approved_amount DECIMAL(10,2),
    paid_amount DECIMAL(10,2),
    paid_date DATE,
    rejection_reason TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_insurance_id) REFERENCES patient_insurance(id) ON DELETE RESTRICT,
    INDEX idx_invoice (invoice_id),
    INDEX idx_status (status),
    INDEX idx_submitted_date (submitted_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payment Reminders Log Table
CREATE TABLE IF NOT EXISTS payment_reminders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_id INT NOT NULL,
    reminder_type ENUM('first', 'second', 'final') NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    sent_via ENUM('email', 'sms', 'both') DEFAULT 'email',
    status ENUM('sent', 'failed', 'bounced') DEFAULT 'sent',
    recipient_email VARCHAR(255),
    recipient_phone VARCHAR(20),
    error_message TEXT,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    INDEX idx_invoice (invoice_id),
    INDEX idx_sent_at (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Billing Rules Table
CREATE TABLE IF NOT EXISTS billing_rules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    trigger_event ENUM('appointment_complete', 'admission', 'discharge', 'prescription', 'lab_test') NOT NULL,
    service_id INT,
    auto_generate BOOLEAN DEFAULT TRUE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES service_items(id) ON DELETE SET NULL,
    INDEX idx_trigger (trigger_event),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default service items
INSERT INTO service_items (name, description, category, base_price) VALUES
('General Consultation', 'Standard doctor consultation', 'consultation', 150.00),
('Specialist Consultation', 'Specialist doctor consultation', 'consultation', 250.00),
('Follow-up Visit', 'Follow-up consultation', 'consultation', 100.00),
('Blood Test - Complete Blood Count', 'CBC laboratory test', 'lab', 80.00),
('Blood Test - Lipid Profile', 'Cholesterol and lipid analysis', 'lab', 120.00),
('X-Ray - Chest', 'Chest X-ray imaging', 'imaging', 200.00),
('X-Ray - Limb', 'Limb X-ray imaging', 'imaging', 150.00),
('Ultrasound Scan', 'General ultrasound examination', 'imaging', 300.00),
('ECG', 'Electrocardiogram test', 'procedure', 100.00),
('Blood Pressure Monitoring', 'BP check and monitoring', 'procedure', 30.00),
('Wound Dressing', 'Wound cleaning and dressing', 'procedure', 50.00),
('Injection Administration', 'Medication injection service', 'procedure', 40.00),
('Physical Therapy Session', 'One physical therapy session', 'therapy', 150.00),
('Vaccination', 'Vaccine administration', 'procedure', 80.00),
('Minor Surgery', 'Minor surgical procedure', 'procedure', 500.00);

-- Insert default subscription plans
INSERT INTO subscription_plans (name, description, price, billing_cycle, features) VALUES
('Basic Health Plan', 'Monthly health checkup and consultations', 500.00, 'monthly', 'Monthly checkup, 2 free consultations, 10% discount on lab tests'),
('Family Health Plan', 'Comprehensive family health coverage', 1200.00, 'monthly', 'Monthly checkups for family, 4 free consultations, 15% discount on all services'),
('Annual Wellness Plan', 'Complete annual health package', 5000.00, 'annual', 'Quarterly checkups, unlimited consultations, 20% discount on all services, free annual screening');

-- Insert sample insurance providers
INSERT INTO insurance_providers (name, contact_email, contact_phone, claim_submission_method, submission_email) VALUES
('Madison Insurance Zambia', 'claims@madison.co.zm', '+260211123456', 'email', 'claims@madison.co.zm'),
('Professional Insurance Corporation', 'claims@picz.co.zm', '+260211234567', 'email', 'claims@picz.co.zm'),
('ZSIC General Insurance', 'claims@zsic.co.zm', '+260211345678', 'email', 'claims@zsic.co.zm'),
('Hollard Insurance', 'claims@hollard.co.zm', '+260211456789', 'portal', NULL);

-- Insert default billing rules
INSERT INTO billing_rules (name, description, trigger_event, service_id, auto_generate) VALUES
('Auto-bill General Consultation', 'Automatically add consultation fee when appointment is completed', 'appointment_complete', 1, TRUE),
('Auto-bill Follow-up', 'Add follow-up consultation fee for return visits', 'appointment_complete', 3, FALSE);

-- Add indexes to existing invoices table for better performance
ALTER TABLE invoices ADD INDEX IF NOT EXISTS idx_patient (patient_id);
ALTER TABLE invoices ADD INDEX IF NOT EXISTS idx_status (status);
ALTER TABLE invoices ADD INDEX IF NOT EXISTS idx_issued_date (issued_at);

COMMIT;

-- Display success message
SELECT 'Automated Billing System database schema created successfully!' AS message;
SELECT 'Tables created: service_items, service_pricing_history, invoice_items, subscription_plans, patient_subscriptions, insurance_providers, patient_insurance, insurance_claims, payment_reminders, billing_rules' AS tables;
SELECT 'Sample data inserted: 15 service items, 3 subscription plans, 4 insurance providers, 2 billing rules' AS sample_data;
