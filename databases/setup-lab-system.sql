-- Lab Test Results System

-- Lab Tests Table
CREATE TABLE IF NOT EXISTS lab_tests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    test_name VARCHAR(100) NOT NULL,
    test_code VARCHAR(20) UNIQUE NOT NULL,
    category ENUM('blood', 'urine', 'imaging', 'microbiology', 'chemistry', 'other') NOT NULL,
    normal_range TEXT NULL,
    unit VARCHAR(50) NULL,
    price DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Lab Orders Table
CREATE TABLE IF NOT EXISTS lab_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    order_date DATETIME NOT NULL,
    status ENUM('pending', 'collected', 'processing', 'completed', 'cancelled') DEFAULT 'pending',
    priority ENUM('routine', 'urgent', 'stat') DEFAULT 'routine',
    clinical_notes TEXT NULL,
    ordered_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
    FOREIGN KEY (ordered_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Lab Order Items Table
CREATE TABLE IF NOT EXISTS lab_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    test_id INT NOT NULL,
    status ENUM('pending', 'collected', 'processing', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES lab_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (test_id) REFERENCES lab_tests(id) ON DELETE RESTRICT
);

-- Lab Results Table
CREATE TABLE IF NOT EXISTS lab_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_item_id INT NOT NULL,
    result_value TEXT NOT NULL,
    reference_range VARCHAR(100) NULL,
    unit VARCHAR(50) NULL,
    status ENUM('normal', 'abnormal', 'critical') NULL,
    notes TEXT NULL,
    result_date DATETIME NOT NULL,
    technician_id INT NULL,
    verified_by INT NULL,
    verified_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_item_id) REFERENCES lab_order_items(id) ON DELETE CASCADE,
    FOREIGN KEY (technician_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Lab Result Files Table (for uploaded documents/images)
CREATE TABLE IF NOT EXISTS lab_result_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    result_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(50) NOT NULL,
    file_size INT NOT NULL,
    uploaded_by INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (result_id) REFERENCES lab_results(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Insert Sample Lab Tests
INSERT INTO lab_tests (test_name, test_code, category, normal_range, unit, price) VALUES
('Complete Blood Count', 'CBC', 'blood', 'WBC: 4.5-11.0, RBC: 4.5-5.5, Hgb: 12-16', '10^9/L', 25.00),
('Blood Glucose', 'GLU', 'chemistry', '70-100 mg/dL (fasting)', 'mg/dL', 15.00),
('Lipid Profile', 'LIPID', 'chemistry', 'Total Chol: <200, HDL: >40, LDL: <100', 'mg/dL', 35.00),
('Liver Function Tests', 'LFT', 'chemistry', 'ALT: 7-56, AST: 10-40', 'U/L', 30.00),
('Kidney Function Tests', 'KFT', 'chemistry', 'Creatinine: 0.6-1.2, BUN: 7-20', 'mg/dL', 25.00),
('Urinalysis', 'URINE', 'urine', 'Protein: Negative, Glucose: Negative', '', 20.00),
('Chest X-Ray', 'CXR', 'imaging', 'Normal lung fields', '', 50.00),
('ECG', 'ECG', 'other', 'Normal sinus rhythm', '', 40.00);

-- Triggers to update order status based on items
DELIMITER //

CREATE TRIGGER update_order_status_after_result
AFTER INSERT ON lab_results
FOR EACH ROW
BEGIN
    DECLARE order_id_var INT;
    DECLARE total_items INT;
    DECLARE completed_items INT;
    
    SELECT order_id INTO order_id_var FROM lab_order_items WHERE id = NEW.order_item_id;
    
    SELECT COUNT(*) INTO total_items FROM lab_order_items WHERE order_id = order_id_var;
    SELECT COUNT(*) INTO completed_items 
    FROM lab_order_items loi 
    JOIN lab_results lr ON loi.id = lr.order_item_id 
    WHERE loi.order_id = order_id_var;
    
    -- Update individual item status
    UPDATE lab_order_items SET status = 'completed' WHERE id = NEW.order_item_id;
    
    -- Update order status if all items completed
    IF completed_items = total_items THEN
        UPDATE lab_orders SET status = 'completed' WHERE id = order_id_var;
    ELSE
        UPDATE lab_orders SET status = 'processing' WHERE id = order_id_var;
    END IF;
END//

DELIMITER ;

-- View for easy lab results reporting
CREATE VIEW lab_results_view AS
SELECT 
    lr.id as result_id,
    lo.id as order_id,
    CONCAT(u.first_name, ' ', u.last_name) as patient_name,
    p.patient_number,
    lt.test_name,
    lt.test_code,
    lr.result_value,
    lr.reference_range,
    lr.unit,
    lr.status as result_status,
    lr.result_date,
    CONCAT(doc.first_name, ' ', doc.last_name) as doctor_name,
    lo.clinical_notes,
    lo.priority
FROM lab_results lr
JOIN lab_order_items loi ON lr.order_item_id = loi.id
JOIN lab_orders lo ON loi.order_id = lo.id
JOIN lab_tests lt ON loi.test_id = lt.id
JOIN patients p ON lo.patient_id = p.id
JOIN users u ON p.user_id = u.id
JOIN doctors d ON lo.doctor_id = d.id
JOIN users doc ON d.user_id = doc.id;