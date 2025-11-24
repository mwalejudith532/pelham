<?php
// includes/functions.php
session_start();

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        redirect('../login.php');
    }
}

function redirect($url) {
    // Ensure no output has been sent
    if (!headers_sent()) {
        header("Location: $url");
        exit();
    } else {
        // Fallback if headers already sent
        echo "<script>window.location.href='$url';</script>";
        exit();
    }
}

function log_activity($pdo, $user_id, $action) {
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, created_at) VALUES (?, ?, NOW())");
    $stmt->execute([$user_id, $action]);
}
?>