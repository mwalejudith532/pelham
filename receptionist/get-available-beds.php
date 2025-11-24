<?php
require_once '../includes/config.php';
require_once '../includes/adt-functions.php';

header('Content-Type: application/json');

if (!isset($_GET['dept_id'])) {
    echo json_encode([]);
    exit;
}

$department_id = (int)$_GET['dept_id'];
$beds = getAvailableBeds($department_id);

echo json_encode($beds);
?>