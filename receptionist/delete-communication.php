<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

if (isset($_GET['id'])) {
    $message_id = $_GET['id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM communication_log WHERE id = ?");
        $stmt->execute([$message_id]);
        
        $_SESSION['success_message'] = 'Communication deleted successfully.';
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'Error deleting communication: ' . $e->getMessage();
    }
}

header('Location: communications.php');
exit;
?>
