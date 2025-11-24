<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

$message = '';

// Handle AJAX request to run task
if (isset($_GET['action']) && $_GET['action'] === 'run_task') {
    exec('schtasks /run /tn "Pelham Clinic - Daily Reports" 2>&1', $output, $return_code);
    header('Content-Type: application/json');
    if ($return_code === 0) {
        echo json_encode(['success' => true, 'message' => 'Task executed successfully! Check the schedules table for updates.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to run task. Error: ' . implode("\n", $output)]);
    }
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_schedule'])) {
        $report_type = $_POST['report_type'];
        $frequency = $_POST['frequency'];
        $email_recipients = $_POST['email_recipients'];
        $format = $_POST['format'];
        
        // Calculate next send date
        $next_send = match($frequency) {
            'daily' => date('Y-m-d H:i:s', strtotime('+1 day')),
            'weekly' => date('Y-m-d H:i:s', strtotime('+7 days')),
            'monthly' => date('Y-m-d H:i:s', strtotime('+1 month'))
        };
        
        $stmt = $pdo->prepare("
            INSERT INTO scheduled_reports (report_type, frequency, email_recipients, format, next_send, created_by)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$report_type, $frequency, $email_recipients, $format, $next_send, $_SESSION['user_id']])) {
            $message = '<div class="alert alert-success">Scheduled report added successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Failed to add scheduled report.</div>';
        }
    }
    
    if (isset($_POST['toggle_status'])) {
        $id = $_POST['schedule_id'];
        $stmt = $pdo->prepare("UPDATE scheduled_reports SET is_active = NOT is_active WHERE id = ?");
        if ($stmt->execute([$id])) {
            $message = '<div class="alert alert-success">Schedule status updated!</div>';
        }
    }
    
    if (isset($_POST['delete_schedule'])) {
        $id = $_POST['schedule_id'];
        $stmt = $pdo->prepare("DELETE FROM scheduled_reports WHERE id = ?");
        if ($stmt->execute([$id])) {
            $message = '<div class="alert alert-success">Schedule deleted successfully!</div>';
        }
    }
}

// Get all scheduled reports
$stmt = $pdo->query("
    SELECT sr.*, CONCAT(u.first_name, ' ', u.last_name) as created_by_name
    FROM scheduled_reports sr
    LEFT JOIN users u ON sr.created_by = u.id
    ORDER BY sr.created_at DESC
");
$schedules = $stmt->fetchAll();

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scheduled Reports | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: #ffffff; }
        .page-header { margin-bottom: 30px; }
        .page-header h2 { color: #2c3e50; font-weight: 700; }
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .table th { background: #7FFFD4; color: #2c3e50; }
        .badge { padding: 5px 12px; border-radius: 20px; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h2><i class="fas fa-clock"></i> Scheduled Reports</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="fas fa-plus"></i> Add Schedule
            </button>
        </div>

        <?= $message ?>

        <div class="content-card">
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> <strong>Automated Reports:</strong> Reports will be automatically generated and emailed to recipients based on the schedule below.
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Report Type</th>
                            <th>Frequency</th>
                            <th>Recipients</th>
                            <th>Format</th>
                            <th>Last Sent</th>
                            <th>Next Send</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($schedules)): ?>
                            <tr><td colspan="8" class="text-center text-muted">No scheduled reports</td></tr>
                        <?php else: ?>
                            <?php foreach ($schedules as $schedule): ?>
                                <tr>
                                    <td><?= ucfirst(str_replace('_', ' ', $schedule['report_type'])) ?></td>
                                    <td><span class="badge bg-info"><?= ucfirst($schedule['frequency']) ?></span></td>
                                    <td><small><?= htmlspecialchars($schedule['email_recipients']) ?></small></td>
                                    <td><?= strtoupper($schedule['format']) ?></td>
                                    <td><?= $schedule['last_sent'] ? date('M d, Y H:i', strtotime($schedule['last_sent'])) : 'Never' ?></td>
                                    <td><?= date('M d, Y H:i', strtotime($schedule['next_send'])) ?></td>
                                    <td>
                                        <?php if ($schedule['is_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="schedule_id" value="<?= $schedule['id'] ?>">
                                            <button type="submit" name="toggle_status" class="btn btn-sm btn-warning" title="Toggle Status">
                                                <i class="fas fa-power-off"></i>
                                            </button>
                                        </form>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this schedule?');">
                                            <input type="hidden" name="schedule_id" value="<?= $schedule['id'] ?>">
                                            <button type="submit" name="delete_schedule" class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="content-card mt-3">
            <h5><i class="fas fa-check-circle text-success"></i> Automation Status</h5>
            
            <?php
            // Check if Windows Task Scheduler task exists
            $task_exists = false;
            $task_status = 'Not Configured';
            $last_run = 'Never';
            
            exec('schtasks /query /tn "Pelham Clinic - Daily Reports" /fo LIST /v 2>&1', $output, $return_code);
            if ($return_code === 0) {
                $task_exists = true;
                $task_status = 'Active';
                
                // Extract last run time
                foreach ($output as $line) {
                    if (strpos($line, 'Last Run Time:') !== false) {
                        $last_run = trim(str_replace('Last Run Time:', '', $line));
                        break;
                    }
                }
            }
            ?>
            
            <?php if ($task_exists): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <strong>Automation is Active!</strong><br>
                    Task Name: <strong>Pelham Clinic - Daily Reports</strong><br>
                    Schedule: <strong>Daily at 6:00 AM</strong><br>
                    Last Run: <strong><?= htmlspecialchars($last_run) ?></strong><br>
                    <small class="text-muted">Reports will be automatically generated and emailed based on the schedules above.</small>
                </div>
                
                <h6 class="mt-3">Manage Task:</h6>
                <div class="btn-group mb-3">
                    <button class="btn btn-sm btn-primary" onclick="runTaskNow()" id="runTaskBtn">
                        <i class="fas fa-play"></i> Run Now (Test)
                    </button>
                    <a href="#" class="btn btn-sm btn-secondary" onclick="openTaskScheduler(); return false;">
                        <i class="fas fa-cog"></i> View in Task Scheduler
                    </a>
                </div>
                <div id="taskMessage"></div>
            <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> <strong>Automation Not Configured</strong><br>
                    To enable automated report sending, set up a cron job (Linux/Mac) or Task Scheduler (Windows):
                </div>
                
                <h6>Windows Task Scheduler:</h6>
                <pre class="bg-light p-3 rounded">C:\xampp\php\php.exe C:\xampp\htdocs\pelham\cron\send-scheduled-reports.php</pre>
                
                <h6>Linux/Mac Cron Job:</h6>
                <pre class="bg-light p-3 rounded">0 6 * * * /usr/bin/php /path/to/pelham/cron/send-scheduled-reports.php</pre>
                
                <p class="text-muted mt-2"><small>This will run daily at 6:00 AM and send all due reports.</small></p>
            <?php endif; ?>
            
            <script>
            function runTaskNow() {
                if (!confirm('Run the scheduled reports task now?\n\nThis will process all due reports and send emails.')) {
                    return;
                }
                
                const btn = document.getElementById('runTaskBtn');
                const msgDiv = document.getElementById('taskMessage');
                
                // Disable button and show loading
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Running...';
                msgDiv.innerHTML = '<div class="alert alert-info"><i class="fas fa-spinner fa-spin"></i> Processing reports...</div>';
                
                fetch('<?= $_SERVER['PHP_SELF'] ?>?action=run_task')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            msgDiv.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' + data.message + '</div>';
                        } else {
                            msgDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> ' + data.message + '</div>';
                        }
                        
                        // Re-enable button
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-play"></i> Run Now (Test)';
                        
                        // Reload after 2 seconds
                        setTimeout(() => location.reload(), 2000);
                    })
                    .catch(error => {
                        msgDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error: ' + error.message + '</div>';
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-play"></i> Run Now (Test)';
                    });
            }
            
            function openTaskScheduler() {
                // Show instructions
                const instructions = 'To view the task in Task Scheduler:\n\n' +
                    '1. Press Windows + R\n' +
                    '2. Type: taskschd.msc\n' +
                    '3. Press Enter\n' +
                    '4. Look for "Pelham Clinic - Daily Reports"\n\n' +
                    'You can right-click the task to:\n' +
                    '- Run it immediately\n' +
                    '- View properties\n' +
                    '- Check history\n' +
                    '- Disable/Enable it';
                
                alert(instructions);
            }
            </script>
        </div>
    </div>

    <!-- Add Schedule Modal -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Scheduled Report</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Report Type *</label>
                            <select name="report_type" class="form-control" required>
                                <option value="appointments">Appointments Report</option>
                                <option value="payments">Payments Report</option>
                                <option value="patients">Patients Report</option>
                                <option value="doctor_performance">Doctor Performance</option>
                                <option value="summary">Summary Report</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Frequency *</label>
                            <select name="frequency" class="form-control" required>
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Email Recipients * <small class="text-muted">(comma-separated)</small></label>
                            <input type="text" name="email_recipients" class="form-control" 
                                   placeholder="admin@example.com, manager@example.com" required>
                        </div>
                        <div class="mb-3">
                            <label>Format *</label>
                            <select name="format" class="form-control" required>
                                <option value="csv">CSV</option>
                                <option value="excel">Excel</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add_schedule" class="btn btn-primary">Add Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
