<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

$format = $_GET['format'] ?? 'csv';
$report_type = $_GET['type'] ?? 'appointments';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Set headers based on format
if ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $report_type . '_report_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
} else {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $report_type . '_report_' . date('Y-m-d') . '.xls"');
}

// Generate report based on type
switch ($report_type) {
    case 'appointments':
        $stmt = $pdo->prepare("
            SELECT 
                DATE(a.appointment_date) as date,
                TIME(a.appointment_date) as time,
                p.patient_number,
                CONCAT(up.first_name, ' ', up.last_name) as patient_name,
                CONCAT(ud.first_name, ' ', ud.last_name) as doctor_name,
                a.status,
                a.notes
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            JOIN users up ON p.user_id = up.id
            JOIN users ud ON a.doctor_id = ud.id
            WHERE DATE(a.appointment_date) BETWEEN ? AND ?
            ORDER BY a.appointment_date DESC
        ");
        $stmt->execute([$start_date, $end_date]);
        $data = $stmt->fetchAll();
        
        if ($format === 'csv') {
            fputcsv($output, ['Date', 'Time', 'Patient #', 'Patient Name', 'Doctor', 'Status', 'Notes']);
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        } else {
            echo "<table border='1'>";
            echo "<tr><th>Date</th><th>Time</th><th>Patient #</th><th>Patient Name</th><th>Doctor</th><th>Status</th><th>Notes</th></tr>";
            foreach ($data as $row) {
                echo "<tr>";
                foreach ($row as $cell) {
                    echo "<td>" . htmlspecialchars($cell) . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
        }
        break;
        
    case 'payments':
        $stmt = $pdo->prepare("
            SELECT 
                DATE(i.issued_at) as date,
                p.patient_number,
                CONCAT(u.first_name, ' ', u.last_name) as patient_name,
                i.total,
                i.status,
                COALESCE(pm.name, 'Cash') as payment_method
            FROM invoices i
            JOIN patients p ON i.patient_id = p.id
            JOIN users u ON p.user_id = u.id
            LEFT JOIN payment_methods pm ON i.payment_method_id = pm.id
            WHERE DATE(i.issued_at) BETWEEN ? AND ?
            ORDER BY i.issued_at DESC
        ");
        $stmt->execute([$start_date, $end_date]);
        $data = $stmt->fetchAll();
        
        if ($format === 'csv') {
            fputcsv($output, ['Date', 'Patient #', 'Patient Name', 'Amount', 'Status', 'Payment Method']);
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        } else {
            echo "<table border='1'>";
            echo "<tr><th>Date</th><th>Patient #</th><th>Patient Name</th><th>Amount</th><th>Status</th><th>Payment Method</th></tr>";
            foreach ($data as $row) {
                echo "<tr>";
                foreach ($row as $cell) {
                    echo "<td>" . htmlspecialchars($cell) . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
        }
        break;
        
    case 'patients':
        $stmt = $pdo->prepare("
            SELECT 
                p.patient_number,
                CONCAT(u.first_name, ' ', u.last_name) as name,
                u.email,
                u.phone,
                p.date_of_birth,
                p.gender,
                DATE(p.created_at) as registration_date
            FROM patients p
            JOIN users u ON p.user_id = u.id
            WHERE DATE(p.created_at) BETWEEN ? AND ?
            ORDER BY p.created_at DESC
        ");
        $stmt->execute([$start_date, $end_date]);
        $data = $stmt->fetchAll();
        
        if ($format === 'csv') {
            fputcsv($output, ['Patient #', 'Name', 'Email', 'Phone', 'DOB', 'Gender', 'Registration Date']);
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        } else {
            echo "<table border='1'>";
            echo "<tr><th>Patient #</th><th>Name</th><th>Email</th><th>Phone</th><th>DOB</th><th>Gender</th><th>Registration Date</th></tr>";
            foreach ($data as $row) {
                echo "<tr>";
                foreach ($row as $cell) {
                    echo "<td>" . htmlspecialchars($cell) . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
        }
        break;
        
    case 'doctor_performance':
        $stmt = $pdo->prepare("
            SELECT 
                CONCAT(u.first_name, ' ', u.last_name) as doctor_name,
                d.specialization,
                COUNT(a.id) as total_appointments,
                SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN a.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
            FROM users u
            JOIN doctors d ON u.id = d.user_id
            LEFT JOIN appointments a ON u.id = a.doctor_id 
                AND DATE(a.appointment_date) BETWEEN ? AND ?
            WHERE u.role = 'doctor'
            GROUP BY u.id, d.specialization
            ORDER BY total_appointments DESC
        ");
        $stmt->execute([$start_date, $end_date]);
        $data = $stmt->fetchAll();
        
        if ($format === 'csv') {
            fputcsv($output, ['Doctor Name', 'Specialization', 'Total Appointments', 'Completed', 'Cancelled']);
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        } else {
            echo "<table border='1'>";
            echo "<tr><th>Doctor Name</th><th>Specialization</th><th>Total Appointments</th><th>Completed</th><th>Cancelled</th></tr>";
            foreach ($data as $row) {
                echo "<tr>";
                foreach ($row as $cell) {
                    echo "<td>" . htmlspecialchars($cell) . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
        }
        break;
}

exit;
?>
