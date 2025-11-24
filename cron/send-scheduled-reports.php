<?php
/**
 * Scheduled Reports Cron Job
 * 
 * This script should be run daily via cron job:
 * 0 6 * * * /usr/bin/php /path/to/pelham/cron/send-scheduled-reports.php
 * 
 * Or on Windows Task Scheduler:
 * C:\xampp\php\php.exe C:\xampp\htdocs\pelham\cron\send-scheduled-reports.php
 */

require_once __DIR__ . '/../includes/config.php';

// Get all active scheduled reports that are due
$stmt = $pdo->prepare("
    SELECT * FROM scheduled_reports 
    WHERE is_active = TRUE 
    AND next_send <= NOW()
    ORDER BY next_send ASC
");
$stmt->execute();
$reports = $stmt->fetchAll();

foreach ($reports as $report) {
    // Calculate date range based on frequency
    $end_date = date('Y-m-d');
    switch ($report['frequency']) {
        case 'daily':
            $start_date = date('Y-m-d', strtotime('-1 day'));
            $next_send = date('Y-m-d H:i:s', strtotime('+1 day'));
            break;
        case 'weekly':
            $start_date = date('Y-m-d', strtotime('-7 days'));
            $next_send = date('Y-m-d H:i:s', strtotime('+7 days'));
            break;
        case 'monthly':
            $start_date = date('Y-m-01');
            $next_send = date('Y-m-d H:i:s', strtotime('+1 month'));
            break;
    }
    
    // Generate report data
    $report_data = generateReportData($pdo, $report['report_type'], $start_date, $end_date);
    
    // Create file
    $filename = $report['report_type'] . '_' . date('Y-m-d') . '.' . $report['format'];
    $filepath = __DIR__ . '/../temp/' . $filename;
    
    // Ensure temp directory exists
    if (!is_dir(__DIR__ . '/../temp')) {
        mkdir(__DIR__ . '/../temp', 0755, true);
    }
    
    // Generate file based on format
    if ($report['format'] === 'csv') {
        $file = fopen($filepath, 'w');
        foreach ($report_data as $index => $row) {
            if ($index === 0) {
                fputcsv($file, array_keys($row));
            }
            fputcsv($file, $row);
        }
        fclose($file);
    } else {
        // Excel format
        $file = fopen($filepath, 'w');
        fprintf($file, "<table border='1'>");
        foreach ($report_data as $index => $row) {
            if ($index === 0) {
                fprintf($file, "<tr>");
                foreach (array_keys($row) as $header) {
                    fprintf($file, "<th>%s</th>", htmlspecialchars($header));
                }
                fprintf($file, "</tr>");
            }
            fprintf($file, "<tr>");
            foreach ($row as $cell) {
                fprintf($file, "<td>%s</td>", htmlspecialchars($cell));
            }
            fprintf($file, "</tr>");
        }
        fprintf($file, "</table>");
        fclose($file);
    }
    
    // Send email to recipients
    $recipients = explode(',', $report['email_recipients']);
    $subject = ucfirst($report['report_type']) . ' Report - ' . ucfirst($report['frequency']) . ' (' . date('Y-m-d') . ')';
    $message = "Please find attached the " . $report['frequency'] . " " . $report['report_type'] . " report for Pelham Clinic.\n\n";
    $message .= "Report Period: " . $start_date . " to " . $end_date . "\n";
    $message .= "Generated: " . date('Y-m-d H:i:s') . "\n\n";
    $message .= "Total Records: " . count($report_data) . "\n";
    
    foreach ($recipients as $recipient) {
        $recipient = trim($recipient);
        // Send email with attachment
        sendEmailWithAttachment($recipient, $subject, $message, $filepath, $filename);
    }
    
    // Update last_sent and next_send
    $update_stmt = $pdo->prepare("
        UPDATE scheduled_reports 
        SET last_sent = NOW(), next_send = ? 
        WHERE id = ?
    ");
    $update_stmt->execute([$next_send, $report['id']]);
    
    // Clean up temp file
    unlink($filepath);
    
    echo "Sent " . $report['report_type'] . " report to " . count($recipients) . " recipients\n";
}

function generateReportData($pdo, $type, $start_date, $end_date) {
    switch ($type) {
        case 'appointments':
            $stmt = $pdo->prepare("
                SELECT 
                    DATE(a.appointment_date) as date,
                    TIME(a.appointment_date) as time,
                    p.patient_number,
                    CONCAT(up.first_name, ' ', up.last_name) as patient_name,
                    CONCAT(ud.first_name, ' ', ud.last_name) as doctor_name,
                    a.status
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                JOIN users up ON p.user_id = up.id
                JOIN users ud ON a.doctor_id = ud.id
                WHERE DATE(a.appointment_date) BETWEEN ? AND ?
                ORDER BY a.appointment_date DESC
            ");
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
            break;
            
        case 'summary':
            // Return summary statistics
            return [
                [
                    'metric' => 'Total Appointments',
                    'value' => $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE DATE(appointment_date) BETWEEN ? AND ?")->execute([$start_date, $end_date])->fetchColumn()
                ],
                [
                    'metric' => 'Completed Appointments',
                    'value' => $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE status = 'completed' AND DATE(appointment_date) BETWEEN ? AND ?")->execute([$start_date, $end_date])->fetchColumn()
                ],
                [
                    'metric' => 'Total Revenue',
                    'value' => 'K' . number_format($pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM invoices WHERE status = 'paid' AND DATE(issued_at) BETWEEN ? AND ?")->execute([$start_date, $end_date])->fetchColumn(), 2)
                ],
                [
                    'metric' => 'New Patients',
                    'value' => $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(created_at) BETWEEN ? AND ?")->execute([$start_date, $end_date])->fetchColumn()
                ]
            ];
    }
    
    $stmt->execute([$start_date, $end_date]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function sendEmailWithAttachment($to, $subject, $message, $filepath, $filename) {
    // Email headers
    $headers = "From: Pelham Clinic <noreply@pelhamclinic.com>\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    
    // Boundary
    $boundary = md5(time());
    $headers .= "Content-Type: multipart/mixed; boundary=\"{$boundary}\"\r\n";
    
    // Message body
    $body = "--{$boundary}\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
    $body .= $message . "\r\n";
    
    // Attachment
    $file_content = file_get_contents($filepath);
    $file_content = chunk_split(base64_encode($file_content));
    
    $body .= "--{$boundary}\r\n";
    $body .= "Content-Type: application/octet-stream; name=\"{$filename}\"\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n";
    $body .= "Content-Disposition: attachment; filename=\"{$filename}\"\r\n\r\n";
    $body .= $file_content . "\r\n";
    $body .= "--{$boundary}--";
    
    // Send email
    return mail($to, $subject, $body, $headers);
}

echo "Scheduled reports processing completed at " . date('Y-m-d H:i:s') . "\n";
?>
