<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// === 1. AUTHENTICATION & AUTHORIZATION ===
if (!is_logged_in() || $_SESSION['role'] !== 'doctor') {
    redirect('../authentication/login.php');
}

// The logged-in user IS the doctor – no extra table needed
$doctor_user_id = $_SESSION['user_id'];

// === 2. HANDLE APPOINTMENT DELETION ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_appointment'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    
    $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ? AND doctor_id = ?");
    $success = $stmt->execute([$appointment_id, $doctor_user_id]);
    
    $message = $success
        ? '<div class="alert alert-success">Appointment deleted successfully!</div>'
        : '<div class="alert alert-danger">Failed to delete appointment.</div>';
}

// === 2.1 HANDLE APPOINTMENT STATUS UPDATE ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $new_status     = $_POST['status'];
    $notes          = trim($_POST['notes'] ?? '');

    $stmt = $pdo->prepare(
        "UPDATE appointments 
         SET status = ?, notes = ? 
         WHERE id = ? AND doctor_id = ?"
    );
    $success = $stmt->execute([$new_status, $notes, $appointment_id, $doctor_user_id]);

    $message = $success
        ? '<div class="alert alert-success">Appointment status updated successfully!</div>'
        : '<div class="alert alert-danger">Failed to update appointment status.</div>';
}

// === 2.2 HANDLE BOOK APPOINTMENT ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_appointment'])) {
    $patient_id = (int)$_POST['patient_id'];
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $notes = trim($_POST['notes'] ?? '');
    
    $full_datetime = $appointment_date . ' ' . $appointment_time;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO appointments (patient_id, doctor_id, appointment_date, status, notes, created_at)
            VALUES (?, ?, ?, 'scheduled', ?, NOW())
        ");
        
        if ($stmt->execute([$patient_id, $doctor_user_id, $full_datetime, $notes])) {
            $message = '<div class="alert alert-success">Appointment booked successfully!</div>';
        }
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Error booking appointment: ' . $e->getMessage() . '</div>';
    }
}

// === 3. FETCH APPOINTMENTS (filtered) ===
$filter = $_GET['filter'] ?? 'all';
$date_filter = '';
$params = [$doctor_user_id];

switch ($filter) {
    case 'today':
        $date_filter = 'AND DATE(a.appointment_date) = CURDATE()';
        break;
    case 'upcoming':
        $date_filter = 'AND a.appointment_date > NOW()';
        break;
    case 'completed':
        $date_filter = 'AND a.status = "completed"';
        break;
    case 'cancelled':
        $date_filter = 'AND a.status = "cancelled"';
        break;
    // 'all' → no extra WHERE clause
}

$sql = "
    SELECT 
        a.*, 
        CONCAT(u.first_name, ' ', u.last_name) AS patient_name,
        p.patient_number,
        u.phone AS patient_phone
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE a.doctor_id = ? $date_filter
    ORDER BY a.appointment_date DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debug: Show info temporarily
$debug_info = "<!-- Debug: Doctor User ID: $doctor_user_id, Filter: $filter, Appointments found: " . count($appointments) . " -->";

// Get patients for booking
$patients_stmt = $pdo->prepare("
    SELECT DISTINCT p.id, p.patient_number, CONCAT(u.first_name, ' ', u.last_name) as name
    FROM patients p
    JOIN users u ON p.user_id = u.id
    JOIN appointments a ON p.id = a.patient_id
    WHERE a.doctor_id = ?
    ORDER BY name
");
$patients_stmt->execute([$doctor_user_id]);
$patients = $patients_stmt->fetchAll(PDO::FETCH_ASSOC);

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments | Doctor Portal</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #7FFFD4;
            --secondary: #808080;
            --dark: #2c3e50;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
        }
        * { font-family: 'Poppins', sans-serif; box-sizing: border-box; }
        body { background: linear-gradient(135deg, #f0f8ff, #e6f9f5); min-height: 100vh; padding-top: 20px; }
        .page-header { background: linear-gradient(135deg, var(--primary), #66f7c8); color: var(--dark); padding: 2rem 0; margin-bottom: 2rem; border-radius: 0 0 20px 20px; }
        .appointments-card { background: white; border-radius: 18px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); overflow: visible; }
        .filter-tabs { border-bottom: 1px solid #eee; padding: 1rem; }
        .filter-btn { background: transparent; border: 1px solid #ddd; color: var(--secondary); padding: 8px 16px; border-radius: 50px; margin-right: 10px; margin-bottom: 10px; transition: all .3s ease; }
        .filter-btn.active { background: var(--primary); color: var(--dark); border-color: var(--primary); }
        .appointment-item { border: 1px solid #eee; border-radius: 12px; padding: 1.5rem; margin-bottom: 1rem; transition: all .3s ease; }
        .appointment-item:hover { box-shadow: 0 5px 15px rgba(0,0,0,.1); transform: translateY(-2px); }
        .status-badge { padding: 6px 12px; border-radius: 50px; font-size: .8rem; font-weight: 600; }
        .status-scheduled { background: var(--info); color: white; }
        .status-completed { background: var(--success); color: white; }
        .status-cancelled { background: var(--danger); color: white; }
        .btn-action { padding: 6px 12px; border-radius: 50px; font-size: .85rem; margin-right: 5px; }
        .empty-state { text-align: center; padding: 4rem 2rem; color: var(--secondary); }
        .empty-state i { font-size: 4rem; color: #ccc; margin-bottom: 1rem; }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="page-header text-center">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div></div>
            <div>
                <h2><i class="fas fa-calendar-check"></i> My Appointments</h2>
                <p class="lead mb-0">Manage your patient appointments</p>
            </div>
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#bookAppointmentModal">
                <i class="fas fa-plus"></i> Book Appointment
            </button>
        </div>
    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-12">

            <?= $debug_info ?? '' ?>
            <?= $message ?? '' ?>

            <div class="appointments-card">
                <!-- Filter Tabs -->
                <div class="filter-tabs">
                    <a href="?filter=all"       class="filter-btn <?= $filter === 'all'       ? 'active' : '' ?>">All Appointments</a>
                    <a href="?filter=today"     class="filter-btn <?= $filter === 'today'     ? 'active' : '' ?>">Today</a>
                    <a href="?filter=upcoming"  class="filter-btn <?= $filter === 'upcoming'  ? 'active' : '' ?>">Upcoming</a>
                    <a href="?filter=completed" class="filter-btn <?= $filter === 'completed' ? 'active' : '' ?>">Completed</a>
                    <a href="?filter=cancelled" class="filter-btn <?= $filter === 'cancelled' ? 'active' : '' ?>">Cancelled</a>
                </div>

                <div class="card-body p-4">
                    <?php if ($appointments): ?>
                        <?php foreach ($appointments as $appt): ?>
                            <div class="appointment-item">
                                <div class="row align-items-center">
                                    <div class="col-md-3">
                                        <div class="fw-bold text-primary">
                                            <?= date('d M Y', strtotime($appt['appointment_date'])) ?>
                                        </div>
                                        <div class="text-muted">
                                            <?= date('h:i A', strtotime($appt['appointment_date'])) ?>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="fw-bold">
                                            <?= htmlspecialchars($appt['patient_name']) ?>
                                        </div>
                                        <div class="text-muted small">
                                            ID: <?= htmlspecialchars($appt['patient_number']) ?>
                                        </div>
                                        <?php if ($appt['patient_phone']): ?>
                                            <div class="text-muted small">
                                                <?= htmlspecialchars($appt['patient_phone']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="col-md-2">
                                        <span class="status-badge status-<?= $appt['status'] ?>">
                                            <?= ucfirst($appt['status']) ?>
                                        </span>
                                    </div>

                                    <div class="col-md-3 text-end">
                                        <?php if ($appt['status'] === 'scheduled'): ?>
                                            <button class="btn btn-success btn-action btn-sm"
                                                    onclick="updateStatus(<?= $appt['id'] ?>, 'completed')">
                                                Complete
                                            </button>
                                            <button class="btn btn-warning btn-action btn-sm"
                                                    onclick="updateStatus(<?= $appt['id'] ?>, 'cancelled')">
                                                Cancel
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-info btn-action btn-sm"
                                                onclick="viewDetails(<?= $appt['id'] ?>)">
                                            View
                                        </button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this appointment?');">
                                            <input type="hidden" name="appointment_id" value="<?= $appt['id'] ?>">
                                            <button type="submit" name="delete_appointment" class="btn btn-danger btn-action btn-sm">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <?php if ($appt['notes']): ?>
                                    <div class="mt-3 p-3 bg-light rounded">
                                        <strong>Notes:</strong> <?= htmlspecialchars($appt['notes']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <h5>No Appointments Found</h5>
                            <p>No appointments match your current filter.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="index.php" class="text-muted">
                    Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Status Update Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Update Appointment Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="appointment_id" id="appointmentId">
                    <input type="hidden" name="status" id="appointmentStatus">

                    <div class="mb-3">
                        <label class="form-label">Notes (Optional)</label>
                        <textarea name="notes" class="form-control" rows="3"
                                  placeholder="Add any notes about this appointment..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Book Appointment Modal -->
<div class="modal fade" id="bookAppointmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Book New Appointment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Patient *</label>
                        <select name="patient_id" class="form-control" required>
                            <option value="">Select Patient</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?= $patient['id'] ?>">
                                    <?= htmlspecialchars($patient['name']) ?> (#<?= htmlspecialchars($patient['patient_number']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Appointment Date *</label>
                        <input type="date" name="appointment_date" class="form-control" 
                               min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Appointment Time *</label>
                        <input type="time" name="appointment_time" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes (Optional)</label>
                        <textarea name="notes" class="form-control" rows="3" 
                                  placeholder="Any special notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="book_appointment" class="btn btn-primary">
                        <i class="fas fa-check"></i> Book Appointment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function updateStatus(appointmentId, status) {
    document.getElementById('appointmentId').value = appointmentId;
    document.getElementById('appointmentStatus').value = status;
    new bootstrap.Modal(document.getElementById('statusModal')).show();
}
function viewDetails(appointmentId) {
    window.location.href = 'appointment-details.php?id=' + appointmentId;
}
</script>
</body>
</html>