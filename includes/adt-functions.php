<?php
// ADT (Admission, Discharge, Transfer) System Functions

function admitPatient($patient_id, $department_id, $bed_id, $attending_doctor_id, $admission_type, $reason, $admitted_by) {
    global $conn;
    
    try {
        $conn->begin_transaction();
        
        // Generate admission number
        $stmt = $conn->prepare("SELECT generate_admission_number() as admission_num");
        $stmt->execute();
        $result = $stmt->get_result();
        $admission_number = $result->fetch_assoc()['admission_num'];
        
        // Insert admission record
        $stmt = $conn->prepare("
            INSERT INTO admissions (admission_number, patient_id, department_id, bed_id, 
                                  attending_doctor_id, admission_date, admission_type, reason, admitted_by) 
            VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?)
        ");
        $stmt->bind_param("siiiissi", $admission_number, $patient_id, $department_id, $bed_id, 
                         $attending_doctor_id, $admission_type, $reason, $admitted_by);
        $stmt->execute();
        
        $admission_id = $conn->insert_id;
        
        $conn->commit();
        return ['success' => true, 'admission_id' => $admission_id, 'admission_number' => $admission_number];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function dischargePatient($admission_id, $discharge_type, $discharge_summary, $final_diagnosis, $follow_up_instructions, $medications_prescribed, $discharged_by) {
    global $conn;
    
    try {
        $conn->begin_transaction();
        
        // Insert discharge record
        $stmt = $conn->prepare("
            INSERT INTO discharges (admission_id, discharge_date, discharge_type, discharge_summary, 
                                  final_diagnosis, follow_up_instructions, medications_prescribed, discharged_by) 
            VALUES (?, NOW(), ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("isssssi", $admission_id, $discharge_type, $discharge_summary, 
                         $final_diagnosis, $follow_up_instructions, $medications_prescribed, $discharged_by);
        $stmt->execute();
        
        $discharge_id = $conn->insert_id;
        
        $conn->commit();
        return ['success' => true, 'discharge_id' => $discharge_id];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function transferPatient($admission_id, $to_department_id, $to_bed_id, $reason, $transferred_by) {
    global $conn;
    
    try {
        $conn->begin_transaction();
        
        // Get current admission details
        $stmt = $conn->prepare("SELECT department_id, bed_id FROM admissions WHERE id = ?");
        $stmt->bind_param("i", $admission_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $current = $result->fetch_assoc();
        
        // Insert transfer record
        $stmt = $conn->prepare("
            INSERT INTO transfers (admission_id, from_department_id, to_department_id, 
                                 from_bed_id, to_bed_id, transfer_date, reason, transferred_by) 
            VALUES (?, ?, ?, ?, ?, NOW(), ?, ?)
        ");
        $stmt->bind_param("iiiiisi", $admission_id, $current['department_id'], $to_department_id, 
                         $current['bed_id'], $to_bed_id, $reason, $transferred_by);
        $stmt->execute();
        
        $transfer_id = $conn->insert_id;
        
        $conn->commit();
        return ['success' => true, 'transfer_id' => $transfer_id];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function getAvailableBeds($department_id = null) {
    global $conn;
    
    $sql = "
        SELECT b.id, b.bed_number, b.bed_type, d.name as department_name 
        FROM beds b 
        JOIN departments d ON b.department_id = d.id 
        WHERE b.status = 'available'
    ";
    
    if ($department_id) {
        $sql .= " AND b.department_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $department_id);
    } else {
        $stmt = $conn->prepare($sql);
    }
    
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getCurrentAdmissions($department_id = null) {
    global $conn;
    
    $sql = "SELECT * FROM current_admissions";
    
    if ($department_id) {
        $sql .= " WHERE department_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $department_id);
    } else {
        $stmt = $conn->prepare($sql);
    }
    
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getBedOccupancy() {
    global $conn;
    
    $stmt = $conn->prepare("SELECT * FROM bed_occupancy");
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getPatientAdmissionHistory($patient_id) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT 
            a.admission_number,
            a.admission_date,
            a.reason,
            a.status,
            d.name as department,
            b.bed_number,
            doc.first_name as doctor_first_name,
            doc.last_name as doctor_last_name,
            dis.discharge_date,
            dis.discharge_type,
            dis.final_diagnosis
        FROM admissions a
        JOIN departments d ON a.department_id = d.id
        LEFT JOIN beds b ON a.bed_id = b.id
        JOIN doctors doc ON a.attending_doctor_id = doc.id
        LEFT JOIN discharges dis ON a.id = dis.admission_id
        WHERE a.patient_id = ?
        ORDER BY a.admission_date DESC
    ");
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>