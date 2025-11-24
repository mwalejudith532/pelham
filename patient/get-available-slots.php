<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (!is_logged_in() || $_SESSION['role'] !== 'patient') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// Get parameters
$doctor_id = (int)($_GET['doctor_id'] ?? 0);
$date = $_GET['date'] ?? '';

// Validate inputs
if (!$doctor_id || !$date) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Missing parameters', 'received' => ['doctor_id' => $doctor_id, 'date' => $date]]);
    exit();
}

// Validate date format
if (!DateTime::createFromFormat('Y-m-d', $date)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Invalid date format', 'date' => $date]);
    exit();
}

// Check if date is in the past
if (strtotime($date) < strtotime(date('Y-m-d'))) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Cannot book appointments in the past', 'date' => $date, 'today' => date('Y-m-d')]);
    exit();
}

try {
    // Get booked appointments for this doctor on this date
    $booked_appointments = [];
    try {
        $stmt = $pdo->prepare("
            SELECT TIME(appointment_date) as booked_time 
            FROM appointments 
            WHERE doctor_id = ? 
            AND DATE(appointment_date) = ? 
            AND status IN ('scheduled', 'confirmed')
        ");
        $stmt->execute([$doctor_id, $date]);
        $booked_appointments = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        // If there's an issue with the appointments table, continue with empty array
        $booked_appointments = [];
    }

    // Generate time slots (8:00 AM to 5:00 PM, 30-minute intervals)
    $slots = [];
    for ($hour = 8; $hour < 17; $hour++) {
        $slots[] = sprintf('%02d:00:00', $hour); // Add seconds for proper time comparison
        if ($hour < 16) { // Don't add 16:30 as it would go past 5 PM
            $slots[] = sprintf('%02d:30:00', $hour);
        }
    }

    // Check current time if it's today
    $now = new DateTime();
    $is_today = $now->format('Y-m-d') === $date;

    $available_slots = [];
    foreach ($slots as $slot) {
        $slot_time_only = substr($slot, 0, 5); // Get HH:MM format
        $slot_datetime = new DateTime($date . ' ' . $slot);
        
        // Skip if slot is in the past (for today only)
        if ($is_today && $slot_datetime <= $now) {
            continue;
        }
        
        // Skip if slot is already booked
        if (in_array($slot, $booked_appointments) || in_array($slot_time_only, $booked_appointments)) {
            continue;
        }
        
        $available_slots[] = [
            'time' => $slot_time_only,
            'display' => date('g:i A', strtotime($slot)),
            'available' => true
        ];
    }

    // Return JSON response
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'slots' => $available_slots,
        'date' => $date,
        'doctor_id' => $doctor_id,
        'debug' => [
            'booked_count' => count($booked_appointments),
            'total_slots' => count($slots),
            'available_count' => count($available_slots),
            'is_today' => $is_today
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>