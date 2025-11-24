<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

if (isset($_GET['id'])) {
    $message_id = $_GET['id'];
    
    try {
        $stmt = $pdo->prepare("UPDATE communication_log SET status = 'completed' WHERE id = ?");
        $stmt->execute([$message_id]);
        
        $_SESSION['success_message'] = 'Message marked as completed.';
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'Error updating message status.';
    }
}

header('Location: communications.php');
exit;
?>
