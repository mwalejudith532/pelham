<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['patient_id'])) {
    $patient_id = (int)$_POST['patient_id'];
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Get patient and user info
        $stmt = $pdo->prepare("SELECT user_id, patient_number FROM patients WHERE id = ?");
        $stmt->execute([$patient_id]);
        $patient = $stmt->fetch();
        
        if (!$patient) {
            throw new Exception("Patient not found");
        }
        
        $user_id = $patient['user_id'];
        $patient_number = $patient['patient_number'];
        
        // Delete related records in order (respecting foreign key constraints)
        
        // 1. Delete test results
        $pdo->prepare("DELETE FROM test_results WHERE patient_id = ?")->execute([$patient_id]);
        
        // 2. Delete medical history
        $pdo->prepare("DELETE FROM medical_history WHERE patient_id = ?")->execute([$patient_id]);
        
        // 3. Delete prescriptions
        $pdo->prepare("DELETE FROM prescriptions WHERE patient_id = ?")->execute([$patient_id]);
        
        // 4. Delete invoices
        $pdo->prepare("DELETE FROM invoices WHERE patient_id = ?")->execute([$patient_id]);
        
        // 5. Delete appointments
        $pdo->prepare("DELETE FROM appointments WHERE patient_id = ?")->execute([$patient_id]);
        
        // 6. Delete admissions if table exists
        try {
            $pdo->prepare("DELETE FROM admissions WHERE patient_id = ?")->execute([$patient_id]);
        } catch (Exception $e) {
            // Table might not exist, continue
        }
        
        // 7. Delete lab results if table exists
        try {
            $pdo->prepare("DELETE FROM lab_results WHERE patient_id = ?")->execute([$patient_id]);
        } catch (Exception $e) {
            // Table might not exist, continue
        }
        
        // 8. Delete communications if table exists
        try {
            $pdo->prepare("DELETE FROM communications WHERE patient_id = ?")->execute([$patient_id]);
        } catch (Exception $e) {
            // Table might not exist, continue
        }
        
        // 9. Delete the patient record
        $stmt = $pdo->prepare("DELETE FROM patients WHERE id = ?");
        $stmt->execute([$patient_id]);
        
        // 10. Delete the user account
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        
        // Log the activity
        try {
            $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, created_at) VALUES (?, ?, NOW())");
            $stmt->execute([$_SESSION['user_id'], "Deleted patient #$patient_number"]);
        } catch (Exception $e) {
            // Activity log might not exist, continue
        }
        
        // Commit transaction
        $pdo->commit();
        
        $_SESSION['success_message'] = "Patient deleted successfully";
        header('Location: patients.php');
        exit;
        
    } catch (Exception $e) {
        // Rollback on error
        $pdo->rollBack();
        $_SESSION['error_message'] = "Error deleting patient: " . $e->getMessage();
        header('Location: patients.php');
        exit;
    }
} else {
    redirect('patients.php');
}
