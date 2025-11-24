<?php
// pharmacist/includes/functions.php
session_start();

function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function get_user_role() {
    return $_SESSION['role'] ?? null;
}
?>