<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

$message = '';

// Handle appointment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_appointment'])) {
        $apt_id = $_POST['appointment_id'];
        
        $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
        if ($stmt->execute([$apt_id])) {
            $message = '<div class="alert alert-success">Appointment deleted successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Failed to delete appointment.</div>';
        }
    }
    
    if (isset($_POST['update_status'])) {
        $apt_id = $_POST['appointment_id'];
        $new_status = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
        if ($stmt->execute([$new_status, $apt_id])) {
            $message = '<div class="alert alert-success">Appointment status updated successfully!</div>';
        }
    }
    
    if (isset($_POST['book_appointment'])) {
        $patient_id = $_POST['patient_id'];
        $doctor_id = $_POST['doctor_id'];
        $appointment_date = $_POST['appointment_date'];
        $appointment_time = $_POST['appointment_time'];
        $notes = $_POST['notes'] ?? '';
        
        $full_datetime = $appointment_date . ' ' . $appointment_time;
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO appointments (patient_id, doctor_id, appointment_date, status, notes, created_at)
                VALUES (?, ?, ?, 'scheduled', ?, NOW())
            ");
            
            if ($stmt->execute([$patient_id, $doctor_id, $full_datetime, $notes])) {
                $message = '<div class="alert alert-success">Appointment booked successfully!</div>';
            }
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Error booking appointment: ' . $e->getMessage() . '</div>';
        }
    }
}

// Get all appointments
$filter_date = $_GET['date'] ?? '';
$filter_status = $_GET['status'] ?? '';

$query = "
    SELECT a.*, 
           CONCAT(p.first_name, ' ', p.last_name) as patient_name,
           CONCAT(d.first_name, ' ', d.last_name) as doctor_name,
           pat.patient_number,
           doc.specialization
    FROM appointments a
    JOIN patients pat ON a.patient_id = pat.id
    JOIN users p ON pat.user_id = p.id
    JOIN users d ON a.doctor_id = d.id
    JOIN doctors doc ON d.id = doc.user_id
    WHERE 1=1
";

$params = [];

if ($filter_date) {
    $query .= " AND DATE(a.appointment_date) = ?";
    $params[] = $filter_date;
}

if ($filter_status) {
    $query .= " AND a.status = ?";
    $params[] = $filter_status;
}

$query .= " ORDER BY a.appointment_date ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// Get patients for booking
$patients = $pdo->query("
    SELECT p.id, p.patient_number, CONCAT(u.first_name, ' ', u.last_name) as name
    FROM patients p
    JOIN users u ON p.user_id = u.id
    ORDER BY u.first_name
")->fetchAll();

// Get doctors for booking (use user_id since appointments.doctor_id references users.id)
$doctors = $pdo->query("
    SELECT u.id, CONCAT(u.first_name, ' ', u.last_name) as name, d.specialization
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    ORDER BY u.first_name
")->fetchAll();

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments | Pelham Clinic</title>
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
            <h2><i class="fas fa-calendar-alt"></i> Appointments Management</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bookModal">
                <i class="fas fa-plus"></i> Book Appointment
            </button>
        </div>

        <?= $message ?>

        <div class="content-card">
            <div class="row mb-4">
                <div class="col-md-4">
                    <label>Filter by Date:</label>
                    <input type="date" class="form-control" id="filterDate" value="<?= $filter_date ?>" 
                           onchange="window.location.href='?date='+this.value+'&status=<?= $filter_status ?>'">
                    <small class="text-muted">Leave empty to show all dates</small>
                </div>
                <div class="col-md-4">
                    <label>Filter by Status:</label>
                    <select class="form-control" onchange="window.location.href='?date=<?= $filter_date ?>&status='+this.value">
                        <option value="">All Status</option>
                        <option value="scheduled" <?= $filter_status === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                        <option value="completed" <?= $filter_status === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="cancelled" <?= $filter_status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <?php if ($filter_date || $filter_status): ?>
                        <a href="appointments.php" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-times"></i> Clear Filters
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($appointments)): ?>
                            <tr><td colspan="5" class="text-center text-muted">No appointments found</td></tr>
                        <?php else: ?>
                            <?php foreach ($appointments as $apt): ?>
                                <tr>
                                    <td><?= date('h:i A', strtotime($apt['appointment_date'])) ?></td>
                                    <td>
                                        <?= htmlspecialchars($apt['patient_name']) ?><br>
                                        <small class="text-muted">#<?= htmlspecialchars($apt['patient_number']) ?></small>
                                    </td>
                                    <td>
                                        Dr. <?= htmlspecialchars($apt['doctor_name']) ?><br>
                                        <small class="text-muted"><?= htmlspecialchars($apt['specialization']) ?></small>
                                    </td>
                                    <td>
                                        <?php
                                        $badge_class = match($apt['status']) {
                                            'scheduled' => 'bg-primary',
                                            'completed' => 'bg-success',
                                            'cancelled' => 'bg-danger',
                                            default => 'bg-secondary'
                                        };
                                        ?>
                                        <span class="badge <?= $badge_class ?>"><?= ucfirst($apt['status']) ?></span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#updateModal<?= $apt['id'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this appointment?');">
                                            <input type="hidden" name="appointment_id" value="<?= $apt['id'] ?>">
                                            <button type="submit" name="delete_appointment" class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                                <!-- Update Modal -->
                                <div class="modal fade" id="updateModal<?= $apt['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Update Appointment Status</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="appointment_id" value="<?= $apt['id'] ?>">
                                                    <div class="mb-3">
                                                        <label>Status:</label>
                                                        <select name="status" class="form-control" required>
                                                            <option value="scheduled" <?= $apt['status'] === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                                                            <option value="completed" <?= $apt['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                                            <option value="cancelled" <?= $apt['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                    <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Book Appointment Modal -->
    <div class="modal fade" id="bookModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Book New Appointment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Patient *</label>
                                <select name="patient_id" class="form-control" required>
                                    <option value="">Select Patient</option>
                                    <?php foreach ($patients as $patient): ?>
                                        <option value="<?= $patient['id'] ?>">
                                            <?= htmlspecialchars($patient['name']) ?> (#<?= htmlspecialchars($patient['patient_number']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Doctor *</label>
                                <select name="doctor_id" class="form-control" required>
                                    <option value="">Select Doctor</option>
                                    <?php foreach ($doctors as $doctor): ?>
                                        <option value="<?= $doctor['id'] ?>">
                                            Dr. <?= htmlspecialchars($doctor['name']) ?> - <?= htmlspecialchars($doctor['specialization']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Appointment Date *</label>
                                <input type="date" name="appointment_date" class="form-control" 
                                       min="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Appointment Time *</label>
                                <input type="time" name="appointment_time" class="form-control" required>
                            </div>
                            <div class="col-12 mb-3">
                                <label>Notes (Optional)</label>
                                <textarea name="notes" class="form-control" rows="3" 
                                          placeholder="Any special notes or requirements..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="book_appointment" class="btn btn-primary">
                            <i class="fas fa-check"></i> Book Appointment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
