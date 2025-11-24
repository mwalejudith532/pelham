<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'doctor') {
    redirect('../authentication/login.php');
}

$doctor_user_id = $_SESSION['user_id'];
$appointment_id = $_GET['id'] ?? 0;

// Fetch appointment details
$stmt = $pdo->prepare("
    SELECT 
        a.*, 
        CONCAT(u.first_name, ' ', u.last_name) AS patient_name,
        p.patient_number,
        p.date_of_birth,
        p.gender,
        u.phone AS patient_phone,
        u.email AS patient_email
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE a.id = ? AND a.doctor_id = ?
");
$stmt->execute([$appointment_id, $doctor_user_id]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    redirect('appointments.php');
}

// Calculate patient age
$age = date_diff(date_create($appointment['date_of_birth']), date_create('today'))->y;

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Details | Doctor Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: linear-gradient(135deg, #f0f8ff, #e6f9f5); min-height: 100vh; padding-top: 20px; }
        .details-card { background: white; border-radius: 18px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); padding: 2rem; margin-bottom: 2rem; }
        .section-title { color: #2c3e50; font-weight: 600; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #7FFFD4; }
        .info-row { padding: 0.75rem 0; border-bottom: 1px solid #f0f0f0; }
        .info-label { font-weight: 600; color: #6c757d; }
        .status-badge { padding: 8px 16px; border-radius: 50px; font-weight: 600; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="mb-4">
                    <a href="appointments.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Appointments
                    </a>
                </div>

                <div class="details-card">
                    <h3 class="mb-4"><i class="fas fa-calendar-check"></i> Appointment Details</h3>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="section-title">Appointment Information</h5>
                            <div class="info-row">
                                <div class="info-label">Appointment ID</div>
                                <div>#<?= $appointment['id'] ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">Date & Time</div>
                                <div>
                                    <?= date('l, F j, Y', strtotime($appointment['appointment_date'])) ?><br>
                                    <?= date('h:i A', strtotime($appointment['appointment_date'])) ?>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">Status</div>
                                <div>
                                    <?php
                                    $badge_class = match($appointment['status']) {
                                        'scheduled' => 'bg-info',
                                        'completed' => 'bg-success',
                                        'cancelled' => 'bg-danger',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="status-badge <?= $badge_class ?> text-white">
                                        <?= ucfirst($appointment['status']) ?>
                                    </span>
                                </div>
                            </div>
                            <?php if ($appointment['notes']): ?>
                                <div class="info-row">
                                    <div class="info-label">Notes</div>
                                    <div><?= nl2br(htmlspecialchars($appointment['notes'])) ?></div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <h5 class="section-title">Patient Information</h5>
                            <div class="info-row">
                                <div class="info-label">Patient Name</div>
                                <div><?= htmlspecialchars($appointment['patient_name']) ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">Patient Number</div>
                                <div><?= htmlspecialchars($appointment['patient_number']) ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">Age</div>
                                <div><?= $age ?> years old</div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">Gender</div>
                                <div><?= ucfirst($appointment['gender']) ?></div>
                            </div>
                            <?php if ($appointment['patient_phone']): ?>
                                <div class="info-row">
                                    <div class="info-label">Phone</div>
                                    <div><?= htmlspecialchars($appointment['patient_phone']) ?></div>
                                </div>
                            <?php endif; ?>
                            <?php if ($appointment['patient_email']): ?>
                                <div class="info-row">
                                    <div class="info-label">Email</div>
                                    <div><?= htmlspecialchars($appointment['patient_email']) ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mt-4 text-center">
                        <?php if ($appointment['status'] === 'scheduled'): ?>
                            <a href="medical-records.php?patient_id=<?= $appointment['patient_id'] ?>" class="btn btn-primary">
                                <i class="fas fa-file-medical"></i> View Medical Records
                            </a>
                            <a href="prescriptions.php?appointment_id=<?= $appointment['id'] ?>" class="btn btn-success">
                                <i class="fas fa-prescription"></i> Add Prescription
                            </a>
                        <?php endif; ?>
                        <a href="appointments.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Close
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
