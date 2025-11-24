<?php
// Lab System Functions

function uploadLabResult($order_item_id, $result_value, $reference_range, $unit, $status, $notes, $technician_id, $files = []) {
    global $conn;
    
    // Check if connection exists
    if (!$conn) {
        require_once __DIR__ . '/config.php';
    }
    
    if (!$conn) {
        return ['success' => false, 'error' => 'Database connection failed'];
    }
    
    try {
        $conn->begin_transaction();
        
        // Insert lab result
        $stmt = $conn->prepare("
            INSERT INTO lab_results (order_item_id, result_value, reference_range, unit, status, notes, result_date, technician_id) 
            VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)
        ");
        $stmt->bind_param("isssssi", $order_item_id, $result_value, $reference_range, $unit, $status, $notes, $technician_id);
        $stmt->execute();
        
        $result_id = $conn->insert_id;
        
        // Handle file uploads
        if (!empty($files)) {
            $upload_dir = '../uploads/lab_results/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            foreach ($files as $file) {
                if ($file['error'] === UPLOAD_ERR_OK) {
                    $file_name = time() . '_' . basename($file['name']);
                    $file_path = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($file['tmp_name'], $file_path)) {
                        $stmt = $conn->prepare("
                            INSERT INTO lab_result_files (result_id, file_name, file_path, file_type, file_size, uploaded_by) 
                            VALUES (?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->bind_param("isssii", $result_id, $file['name'], $file_path, $file['type'], $file['size'], $technician_id);
                        $stmt->execute();
                    }
                }
            }
        }
        
        $conn->commit();
        return ['success' => true, 'result_id' => $result_id];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function getPendingLabOrders($doctor_id = null) {
    global $conn;
    
    // Check if connection exists
    if (!$conn) {
        require_once __DIR__ . '/config.php';
    }
    
    if (!$conn) {
        return [];
    }
    
    $sql = "
        SELECT 
            lo.id,
            lo.order_date,
            lo.priority,
            lo.clinical_notes,
            CONCAT(u.first_name, ' ', u.last_name) as patient_name,
            p.patient_number,
            CONCAT(doc.first_name, ' ', doc.last_name) as doctor_name,
            GROUP_CONCAT(lt.test_name SEPARATOR ', ') as tests
        FROM lab_orders lo
        JOIN patients p ON lo.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        JOIN doctors d ON lo.doctor_id = d.id
        JOIN users doc ON d.user_id = doc.id
        JOIN lab_order_items loi ON lo.id = loi.order_id
        JOIN lab_tests lt ON loi.test_id = lt.id
        WHERE lo.status IN ('pending', 'processing')
    ";
    
    if ($doctor_id) {
        $sql .= " AND lo.doctor_id = ?";
    }
    
    $sql .= " GROUP BY lo.id ORDER BY lo.priority DESC, lo.order_date ASC";
    
    if ($doctor_id) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $doctor_id);
    } else {
        $stmt = $conn->prepare($sql);
    }
    
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getLabOrderItems($order_id) {
    global $conn;
    
    // Check if connection exists
    if (!$conn) {
        require_once __DIR__ . '/config.php';
    }
    
    if (!$conn) {
        return [];
    }
    
    $stmt = $conn->prepare("
        SELECT 
            loi.id,
            loi.status,
            lt.test_name,
            lt.test_code,
            lt.normal_range,
            lt.unit,
            lr.result_value,
            lr.status as result_status,
            lr.result_date
        FROM lab_order_items loi
        JOIN lab_tests lt ON loi.test_id = lt.id
        LEFT JOIN lab_results lr ON loi.id = lr.order_item_id
        WHERE loi.order_id = ?
        ORDER BY lt.test_name
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getPatientLabResults($patient_id, $limit = 50) {
    global $conn;
    
    // Check if connection exists
    if (!$conn) {
        require_once __DIR__ . '/config.php';
    }
    
    if (!$conn) {
        return [];
    }
    
    $stmt = $conn->prepare("
        SELECT * FROM lab_results_view 
        WHERE patient_number IN (SELECT patient_number FROM patients WHERE id = ?)
        ORDER BY result_date DESC 
        LIMIT ?
    ");
    $stmt->bind_param("ii", $patient_id, $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getLabResultFiles($result_id) {
    global $conn;
    
    // Check if connection exists
    if (!$conn) {
        require_once __DIR__ . '/config.php';
    }
    
    if (!$conn) {
        return [];
    }
    
    $stmt = $conn->prepare("
        SELECT lrf.*, CONCAT(u.first_name, ' ', u.last_name) as uploaded_by_name
        FROM lab_result_files lrf
        JOIN users u ON lrf.uploaded_by = u.id
        WHERE lrf.result_id = ?
        ORDER BY lrf.uploaded_at DESC
    ");
    $stmt->bind_param("i", $result_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function createLabOrder($patient_id, $doctor_id, $test_ids, $priority, $clinical_notes, $ordered_by) {
    global $conn;
    
    // Check if connection exists
    if (!$conn) {
        require_once __DIR__ . '/config.php';
    }
    
    if (!$conn) {
        return ['success' => false, 'error' => 'Database connection failed'];
    }
    
    try {
        $conn->begin_transaction();
        
        // Create lab order
        $stmt = $conn->prepare("
            INSERT INTO lab_orders (patient_id, doctor_id, order_date, priority, clinical_notes, ordered_by) 
            VALUES (?, ?, NOW(), ?, ?, ?)
        ");
        $stmt->bind_param("iissi", $patient_id, $doctor_id, $priority, $clinical_notes, $ordered_by);
        $stmt->execute();
        
        $order_id = $conn->insert_id;
        
        // Add order items
        foreach ($test_ids as $test_id) {
            $stmt = $conn->prepare("INSERT INTO lab_order_items (order_id, test_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $order_id, $test_id);
            $stmt->execute();
        }
        
        $conn->commit();
        return ['success' => true, 'order_id' => $order_id];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'error' => $e->getMessage()];
    }
}
?>