<?php
require_once '../includes/config.php';
require_once '../includes/lab-functions.php';

header('Content-Type: application/json');

if (!isset($_GET['order_id'])) {
    echo json_encode([]);
    exit;
}

$order_id = (int)$_GET['order_id'];
$items = getLabOrderItems($order_id);

echo json_encode($items);
?>