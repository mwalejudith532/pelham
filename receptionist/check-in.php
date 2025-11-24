<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

$message = '';

// Handle check-in/check-out
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $apt_id = $_POST['appointment_id'];
    $action = $_POST['action'];
    
    if ($action === 'check_in') {
        $stmt = $pdo->prepare("UPDATE appointments SET status = 'confirmed', notes = CONCAT(COALESCE(notes, ''), '\nChecked in at ', NOW()) WHERE id = ?");
        if ($stmt->execute([$apt_id])) {
            $message = '<div class="alert alert-success">Patient checked in successfully!</div>';
        }
    } elseif ($action === 'check_out') {
        $stmt = $pdo->prepare("UPDATE appointments SET status = 'completed', notes = CONCAT(COALESCE(notes, ''), '\nChecked out at ', NOW()) WHERE id = ?");
        if ($stmt->execute([$apt_id])) {
            $message = '<div class="alert alert-success">Patient checked out successfully!</div>';
        }
    }
}

// Get today's appointments
$stmt = $pdo->prepare("
    SELECT a.*, 
           CONCAT(p.first_name, ' ', p.last_name) as patient_name,
           CONCAT(d.first_name, ' ', d.last_name) as doctor_name,
           pat.patient_number
    FROM appointments a
    JOIN patients pat ON a.patient_id = pat.id
    JOIN users p ON pat.user_id = p.id
    JOIN users d ON a.doctor_id = d.id
    WHERE DATE(a.appointment_date) = CURDATE()
    ORDER BY a.appointment_date ASC
");
$stmt->execute();
$appointments = $stmt->fetchAll();

// If no appointments today, show all appointments for testing
if (empty($appointments)) {
    $stmt = $pdo->prepare("
        SELECT a.*, 
               CONCAT(p.first_name, ' ', p.last_name) as patient_name,
               CONCAT(d.first_name, ' ', d.last_name) as doctor_name,
               pat.patient_number
        FROM appointments a
        JOIN patients pat ON a.patient_id = pat.id
        JOIN users p ON pat.user_id = p.id
        JOIN users d ON a.doctor_id = d.id
        ORDER BY a.appointment_date ASC
        LIMIT 20
    ");
    $stmt->execute();
    $appointments = $stmt->fetchAll();
}

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check-In/Out | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: #ffffff; }
        .page-header { margin-bottom: 30px; }
        .page-header h2 { color: #2c3e50; font-weight: 700; }
        .appointment-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 5px solid #ddd;
        }
        .appointment-card.waiting { border-left-color: #7FFFD4; }
        .appointment-card.in-progress { border-left-color: #808080; }
        .appointment-card.completed { border-left-color: #28a745; }
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header">
            <h2><i class="fas fa-clipboard-check"></i> Patient Check-In/Out</h2>
            <p class="text-muted">Manage patient arrivals and departures</p>
        </div>

        <?= $message ?>

        <div class="row">
            <div class="col-md-4">
                <h5 class="mb-3"><i class="fas fa-clock text-warning"></i> Waiting</h5>
                <?php 
                $waiting = array_filter($appointments, fn($a) => $a['status'] === 'pending' || $a['status'] === 'scheduled');
                if (empty($waiting)): ?>
                    <p class="text-muted">No patients waiting</p>
                <?php else: ?>
                    <?php foreach ($waiting as $apt): ?>
                        <div class="appointment-card waiting">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="mb-1"><?= htmlspecialchars($apt['patient_name']) ?></h6>
                                    <small class="text-muted">#<?= htmlspecialchars($apt['patient_number']) ?></small>
                                </div>
                                <span class="status-badge bg-warning text-dark">Waiting</span>
                            </div>
                            <div class="small text-muted mb-2">
                                <i class="fas fa-clock"></i> <?= date('h:i A', strtotime($apt['appointment_date'])) ?><br>
                                <i class="fas fa-user-md"></i> Dr. <?= htmlspecialchars($apt['doctor_name']) ?>
                            </div>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="appointment_id" value="<?= $apt['id'] ?>">
                                <input type="hidden" name="action" value="check_in">
                                <button type="submit" class="btn btn-sm btn-success w-100">
                                    <i class="fas fa-check"></i> Check In
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="col-md-4">
                <h5 class="mb-3"><i class="fas fa-stethoscope text-info"></i> In Consultation</h5>
                <?php 
                $in_progress = array_filter($appointments, fn($a) => $a['status'] === 'confirmed');
                if (empty($in_progress)): ?>
                    <p class="text-muted">No patients in consultation</p>
                <?php else: ?>
                    <?php foreach ($in_progress as $apt): ?>
                        <div class="appointment-card in-progress">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="mb-1"><?= htmlspecialchars($apt['patient_name']) ?></h6>
                                    <small class="text-muted">#<?= htmlspecialchars($apt['patient_number']) ?></small>
                                </div>
                                <span class="status-badge bg-info text-white">In Progress</span>
                            </div>
                            <div class="small text-muted mb-2">
                                <i class="fas fa-clock"></i> <?= date('h:i A', strtotime($apt['appointment_date'])) ?><br>
                                <i class="fas fa-user-md"></i> Dr. <?= htmlspecialchars($apt['doctor_name']) ?>
                            </div>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="appointment_id" value="<?= $apt['id'] ?>">
                                <input type="hidden" name="action" value="check_out">
                                <button type="submit" class="btn btn-sm btn-primary w-100">
                                    <i class="fas fa-sign-out-alt"></i> Check Out
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="col-md-4">
                <h5 class="mb-3"><i class="fas fa-check-circle text-success"></i> Completed</h5>
                <?php 
                $completed = array_filter($appointments, fn($a) => $a['status'] === 'completed');
                if (empty($completed)): ?>
                    <p class="text-muted">No completed visits today</p>
                <?php else: ?>
                    <?php foreach ($completed as $apt): ?>
                        <div class="appointment-card completed">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="mb-1"><?= htmlspecialchars($apt['patient_name']) ?></h6>
                                    <small class="text-muted">#<?= htmlspecialchars($apt['patient_number']) ?></small>
                                </div>
                                <span class="status-badge bg-success text-white">Completed</span>
                            </div>
                            <div class="small text-muted">
                                <i class="fas fa-clock"></i> <?= date('h:i A', strtotime($apt['appointment_date'])) ?><br>
                                <i class="fas fa-user-md"></i> Dr. <?= htmlspecialchars($apt['doctor_name']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
