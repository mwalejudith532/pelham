<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'admin') {
    redirect('../authentication/login.php');
}

if (isset($_GET['id']) && isset($_GET['role'])) {
    $user_id = $_GET['id'];
    $role = $_GET['role'];
    
    try {
        $pdo->beginTransaction();
        
        // Delete from role-specific table first
        if ($role === 'doctor') {
            $pdo->prepare("DELETE FROM doctors WHERE user_id = ?")->execute([$user_id]);
        }
        
        // Delete from users table
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
        
        $pdo->commit();
        $_SESSION['success_message'] = 'Staff member deleted successfully!';
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = 'Error deleting staff: ' . $e->getMessage();
    }
}

header('Location: manage-staff.php');
exit;
?>
