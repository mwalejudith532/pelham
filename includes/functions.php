<?php
// includes/functions.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        redirect('../authentication/login.php');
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

// Additional utility functions
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function format_date($date, $format = 'd M Y') {
    return date($format, strtotime($date));
}

function format_time($time, $format = 'h:i A') {
    return date($format, strtotime($time));
}
?>