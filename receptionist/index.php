<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

// Get dashboard statistics
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM appointments WHERE DATE(appointment_date) = CURDATE()");
    $stmt->execute();
    $today_appointments = $stmt->fetch()['count'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'");
    $stmt->execute();
    $pending_appointments = $stmt->fetch()['count'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'patient'");
    $stmt->execute();
    $total_patients = $stmt->fetch()['count'];

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) as total FROM invoices WHERE DATE(issued_at) = CURDATE() AND status = 'paid'");
    $stmt->execute();
    $today_payments = $stmt->fetch()['total'];

    // Try to get today's appointments first
    $stmt = $pdo->prepare("
        SELECT a.*, 
               CONCAT(p.first_name, ' ', p.last_name) as patient_name,
               CONCAT(d.first_name, ' ', d.last_name) as doctor_name,
               doc.specialization,
               pat.patient_number
        FROM appointments a
        JOIN patients pat ON a.patient_id = pat.id
        JOIN users p ON pat.user_id = p.id
        JOIN users d ON a.doctor_id = d.id
        JOIN doctors doc ON d.id = doc.user_id
        WHERE DATE(a.appointment_date) = CURDATE()
        ORDER BY a.appointment_date ASC
        LIMIT 10
    ");
    $stmt->execute();
    $recent_appointments = $stmt->fetchAll();
    
    // If no appointments today, show upcoming appointments
    if (empty($recent_appointments)) {
        $stmt = $pdo->prepare("
            SELECT a.*, 
                   CONCAT(p.first_name, ' ', p.last_name) as patient_name,
                   CONCAT(d.first_name, ' ', d.last_name) as doctor_name,
                   doc.specialization,
                   pat.patient_number
            FROM appointments a
            JOIN patients pat ON a.patient_id = pat.id
            JOIN users p ON pat.user_id = p.id
            JOIN users d ON a.doctor_id = d.id
            JOIN doctors doc ON d.id = doc.user_id
            WHERE a.appointment_date >= CURDATE()
            ORDER BY a.appointment_date ASC
            LIMIT 10
        ");
        $stmt->execute();
        $recent_appointments = $stmt->fetchAll();
    }

} catch (PDOException $e) {
    $error = "Error loading dashboard data.";
    $recent_appointments = [];
    $today_appointments = 0;
    $pending_appointments = 0;
    $total_patients = 0;
    $today_payments = 0;
}

// Ensure $recent_appointments is always an array
if (!isset($recent_appointments)) {
    $recent_appointments = [];
}

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reception Dashboard | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: #ffffff; }
        .page-header { 
            margin-bottom: 30px;
            background: linear-gradient(135deg, rgba(127, 255, 212, 0.95), rgba(102, 247, 200, 0.95)),
                        url('https://images.unsplash.com/photo-1538108149393-fbbd81895907?w=1200&h=300&fit=crop&q=80') center/cover;
            padding: 2.5rem;
            border-radius: 15px;
            position: relative;
            overflow: hidden;
        }
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(127, 255, 212, 0.9), rgba(102, 247, 200, 0.9));
            border-radius: 15px;
        }
        .page-header > * {
            position: relative;
            z-index: 1;
        }
        .page-header h2 { color: #2c3e50; font-weight: 700; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card.coral { border-left: 4px solid #7FFFD4; }
        .stat-card.teal { border-left: 4px solid #808080; }
        .stat-card.blue { border-left: 4px solid #7FFFD4; }
        .stat-card.purple { border-left: 4px solid #808080; }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 15px;
        }
        .stat-icon.coral { background: rgba(127, 255, 212, 0.1); color: #7FFFD4; }
        .stat-icon.teal { background: rgba(128, 128, 128, 0.1); color: #808080; }
        .stat-icon.blue { background: rgba(127, 255, 212, 0.1); color: #7FFFD4; }
        .stat-icon.purple { background: rgba(128, 128, 128, 0.1); color: #808080; }
        .stat-value { font-size: 2rem; font-weight: 700; color: #2c3e50; margin-bottom: 5px; }
        .stat-label { color: #6c757d; font-size: 0.9rem; }
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .content-card h5 { color: #2c3e50; font-weight: 600; margin-bottom: 20px; }
        .appointment-item {
            padding: 15px;
            border-left: 3px solid #7FFFD4;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        .appointment-time { font-weight: 600; color: #7FFFD4; }
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header">
            <img src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?w=1000&h=200&fit=crop&q=80" 
                 alt="African Medical Reception" 
                 class="img-fluid rounded-3 mb-3 shadow-lg"
                 style="max-height: 150px; width: 100%; object-fit: cover;">
            <h2><i class="fas fa-chart-line"></i> Reception Dashboard</h2>
            <p class="text-muted">Welcome back, <?= htmlspecialchars($_SESSION['name']) ?>!</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card coral">
                <div class="stat-icon coral"><i class="fas fa-calendar-day"></i></div>
                <div class="stat-value"><?= $today_appointments ?></div>
                <div class="stat-label">Today's Appointments</div>
            </div>
            <div class="stat-card teal">
                <div class="stat-icon teal"><i class="fas fa-clock"></i></div>
                <div class="stat-value"><?= $pending_appointments ?></div>
                <div class="stat-label">Pending Appointments</div>
            </div>
            <div class="stat-card blue">
                <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                <div class="stat-value"><?= $total_patients ?></div>
                <div class="stat-label">Total Patients</div>
            </div>
            <div class="stat-card purple">
                <div class="stat-icon purple"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-value">K<?= number_format($today_payments, 2) ?></div>
                <div class="stat-label">Today's Payments</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="content-card">
            <h5><i class="fas fa-bolt"></i> Quick Actions</h5>
            <div class="row g-3">
                <div class="col-md-3 col-sm-6">
                    <a href="check-in.php" class="btn btn-outline-primary w-100 py-3" style="border-radius: 12px;">
                        <i class="fas fa-clipboard-check fa-2x mb-2 d-block"></i>
                        <strong>Check-In Patient</strong>
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="appointments.php" class="btn btn-outline-success w-100 py-3" style="border-radius: 12px;">
                        <i class="fas fa-calendar-plus fa-2x mb-2 d-block"></i>
                        <strong>Book Appointment</strong>
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="patients.php" class="btn btn-outline-info w-100 py-3" style="border-radius: 12px;">
                        <i class="fas fa-user-plus fa-2x mb-2 d-block"></i>
                        <strong>Register Patient</strong>
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="payments.php" class="btn btn-outline-warning w-100 py-3" style="border-radius: 12px;">
                        <i class="fas fa-money-bill-wave fa-2x mb-2 d-block"></i>
                        <strong>Process Payment</strong>
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="admissions.php" class="btn btn-outline-secondary w-100 py-3" style="border-radius: 12px;">
                        <i class="fas fa-procedures fa-2x mb-2 d-block"></i>
                        <strong>Admit Patient</strong>
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="lab-results.php" class="btn btn-outline-danger w-100 py-3" style="border-radius: 12px;">
                        <i class="fas fa-flask fa-2x mb-2 d-block"></i>
                        <strong>Lab Results</strong>
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="reports.php" class="btn btn-outline-dark w-100 py-3" style="border-radius: 12px;">
                        <i class="fas fa-file-alt fa-2x mb-2 d-block"></i>
                        <strong>Generate Report</strong>
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="bed-occupancy.php" class="btn btn-outline-primary w-100 py-3" style="border-radius: 12px;">
                        <i class="fas fa-bed fa-2x mb-2 d-block"></i>
                        <strong>Bed Status</strong>
                    </a>
                </div>
            </div>
        </div>

        <div class="content-card">
            <h5><i class="fas fa-calendar-alt"></i> 
                <?php 
                $has_today = false;
                if (!empty($recent_appointments)) {
                    foreach ($recent_appointments as $apt) {
                        if (date('Y-m-d', strtotime($apt['appointment_date'])) === date('Y-m-d')) {
                            $has_today = true;
                            break;
                        }
                    }
                }
                echo $has_today ? "Today's Appointments" : "Upcoming Appointments";
                ?>
            </h5>
            <?php if (empty($recent_appointments)): ?>
                <p class="text-muted">No appointments found. <a href="appointments.php">View all appointments</a></p>
            <?php else: ?>
                <?php foreach ($recent_appointments as $apt): ?>
                    <div class="appointment-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="appointment-time">
                                    <i class="fas fa-calendar"></i> 
                                    <?= date('M d, Y', strtotime($apt['appointment_date'])) ?> - 
                                    <?= date('h:i A', strtotime($apt['appointment_date'])) ?>
                                </div>
                                <div class="mt-2">
                                    <strong><?= htmlspecialchars($apt['patient_name']) ?></strong>
                                    <span class="text-muted">(#<?= htmlspecialchars($apt['patient_number']) ?>)</span>
                                </div>
                                <div class="text-muted small">
                                    Dr. <?= htmlspecialchars($apt['doctor_name']) ?> - <?= htmlspecialchars($apt['specialization']) ?>
                                </div>
                            </div>
                            <div>
                                <?php
                                $badge_class = match($apt['status']) {
                                    'confirmed' => 'bg-success',
                                    'pending' => 'bg-warning',
                                    'completed' => 'bg-info',
                                    'cancelled' => 'bg-danger',
                                    default => 'bg-secondary'
                                };
                                ?>
                                <span class="badge <?= $badge_class ?>"><?= ucfirst($apt['status']) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
