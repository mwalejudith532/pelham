<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'patient') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
$stmt->execute([$user_id]);
$patient_id = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT a.*, CONCAT(d.first_name, ' ', d.last_name) AS doctor_name 
    FROM appointments a 
    JOIN users d ON a.doctor_id = d.id 
    WHERE a.patient_id = ? 
    ORDER BY a.appointment_date DESC
");
$stmt->execute([$patient_id]);
$appointments = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    $appt_id = (int)$_POST['cancel_id'];
    $stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ? AND patient_id = ?");
    $stmt->execute([$appt_id, $patient_id]);
    $message = '<div class="alert alert-success">Appointment cancelled.</div>';
    $appointments = $stmt->fetchAll(); // Refresh
}

date_default_timezone_set('Africa/Lusaka');
$zm_time = date('H:i');
$zm_date = date('l, F j, Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Appointments | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
    <style>
        :root {
            --primary: #7FFFD4;
            --secondary: #808080;
            --dark: #2c3e50;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
        }

        * { 
            font-family: 'Poppins', sans-serif; 
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #f0f8ff, #e6f9f5);
            min-height: 100vh;
            padding-top: 20px;
        }

        .container {
            padding-left: 15px;
            padding-right: 15px;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary), #66f7c8);
            color: var(--dark);
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
            margin-top: 0;
        }

        .appointments-card {
            background: white;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: visible;
        }

        .appt-item {
            border: 1px solid #eee;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .appt-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            color: white;
        }

        .status-scheduled { background: var(--warning); color: var(--dark); }
        .status-completed { background: var(--success); }
        .status-cancelled { background: var(--danger); }

        .btn-cancel {
            background: var(--danger);
            color: white;
            border-radius: 50px;
            padding: 6px 16px;
            font-size: 0.85rem;
        }

        .btn-cancel:hover {
            background: #c82333;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--secondary);
        }

        .empty-state i {
            font-size: 4rem;
            color: #ccc;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?>

<div class="page-header text-center">
    <div class="container">
        <h2>My Appointments</h2>
        <p class="lead">View, cancel, or reschedule</p>

    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            
            <?= $message ?? '' ?>
            
            <div class="appointments-card">
                <div class="card-body p-4">
                    <h5 class="mb-4">
                        <i class="fas fa-calendar-check"></i> My Appointments 
                        <span class="badge bg-primary"><?= count($appointments) ?></span>
                    </h5>

                    <?php if ($appointments): ?>
                        <?php foreach ($appointments as $appt): ?>
                            <div class="appt-item">
                                <div class="row align-items-center">
                                    <div class="col-md-4">
                                        <div class="fw-bold text-primary">
                                            <?= date('d M Y', strtotime($appt['appointment_date'])) ?>
                                        </div>
                                        <div class="text-muted">
                                            <i class="fas fa-clock"></i> 
                                            <?= date('h:i A', strtotime($appt['appointment_date'])) ?>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <div class="fw-bold">
                                            <i class="fas fa-user-md"></i> 
                                            Dr. <?= htmlspecialchars($appt['doctor_name']) ?>
                                        </div>
                                        <?php if ($appt['notes']): ?>
                                            <div class="text-muted small">
                                                <i class="fas fa-sticky-note"></i> 
                                                <?= htmlspecialchars($appt['notes']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="col-md-2">
                                        <span class="status-badge status-<?= $appt['status'] ?>">
                                            <i class="fas fa-<?= $appt['status'] === 'completed' ? 'check-circle' : ($appt['status'] === 'cancelled' ? 'times-circle' : 'clock') ?>"></i>
                                            <?= ucfirst($appt['status']) ?>
                                        </span>
                                    </div>
                                    
                                    <div class="col-md-2 text-end">
                                        <?php if ($appt['status'] === 'scheduled' && strtotime($appt['appointment_date']) > time()): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to cancel this appointment?')">
                                                <input type="hidden" name="cancel_id" value="<?= $appt['id'] ?>">
                                                <button type="submit" class="btn btn-cancel btn-sm">
                                                    <i class="fas fa-times"></i> Cancel
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <h5>No Appointments Yet</h5>
                            <p>You haven't booked any appointments yet.</p>
                            <a href="book-appointment.php" class="btn btn-primary">
                                <i class="fas fa-calendar-plus"></i> Book Your First Appointment
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="book-appointment.php" class="btn btn-success me-2">
                    <i class="fas fa-calendar-plus"></i> Book New Appointment
                </a>
                <a href="index.php" class="text-muted me-3">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <a href="../doctor-access.php" class="btn btn-info btn-sm">
                    <i class="fas fa-user-md"></i> Doctor Portal
                </a>
            </div>
        </div>
    </div>
</div>

<footer class="bg-dark text-light text-center py-4 mt-5">
    <p class="mb-0">© 2025 Pelham Clinic | Woodlands, Lusaka, Zambia</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    setInterval(() => {
        const now = new Date();
        const opts = { timeZone: 'Africa/Lusaka', hour: '2-digit', minute: '2-digit', hour12: false };
        document.getElementById('live-time').textContent = now.toLocaleTimeString('en-GB', opts);
    }, 1000);
</script>
</body>
</html>