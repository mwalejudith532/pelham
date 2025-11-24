<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// === 1. AUTHENTICATION & AUTHORIZATION ===
if (!is_logged_in() || $_SESSION['role'] !== 'doctor') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];

// === 2. FETCH DOCTOR DATA ===
$stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$user_id]);
$doctor_id = $stmt->fetchColumn();

if (!$doctor_id) {
    session_destroy();
    redirect('../authentication/login.php');
}

// === 3. FETCH SCHEDULE DATA ===
$current_week = $_GET['week'] ?? date('Y-m-d');
$week_start = date('Y-m-d', strtotime('monday this week', strtotime($current_week)));
$week_end = date('Y-m-d', strtotime('sunday this week', strtotime($current_week)));

// Get appointments for this week
$stmt = $pdo->prepare("
    SELECT a.*, 
           CONCAT(u.first_name, ' ', u.last_name) AS patient_name,
           p.patient_number,
           DATE(a.appointment_date) as appointment_day,
           TIME(a.appointment_date) as appointment_time
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE a.doctor_id = ? 
    AND DATE(a.appointment_date) BETWEEN ? AND ?
    ORDER BY a.appointment_date
");
$stmt->execute([$doctor_id, $week_start, $week_end]);
$appointments = $stmt->fetchAll();

// Group appointments by day
$schedule = [];
for ($i = 0; $i < 7; $i++) {
    $day = date('Y-m-d', strtotime($week_start . " +$i days"));
    $schedule[$day] = [];
}

foreach ($appointments as $appointment) {
    $schedule[$appointment['appointment_day']][] = $appointment;
}

date_default_timezone_set('Africa/Lusaka');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>My Schedule | Doctor Portal</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

    <style>
        :root {
            --primary: #7FFFD4;
            --secondary: #808080;
            --dark: #2c3e50;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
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

        .page-header {
            background: linear-gradient(135deg, var(--primary), #66f7c8);
            color: var(--dark);
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
        }

        .schedule-card {
            background: white;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .week-navigation {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }

        .day-column {
            background: white;
            border-radius: 12px;
            margin-bottom: 1rem;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .day-header {
            background: linear-gradient(135deg, var(--info), #20c997);
            color: white;
            padding: 1rem;
            text-align: center;
            font-weight: 600;
        }

        .day-header.today {
            background: linear-gradient(135deg, var(--primary), #66f7c8);
            color: var(--dark);
        }

        .appointment-item {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            transition: all 0.3s ease;
        }

        .appointment-item:last-child {
            border-bottom: none;
        }

        .appointment-item:hover {
            background: #f8f9fa;
        }

        .appointment-time {
            font-weight: 600;
            color: var(--info);
        }

        .appointment-status {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-weight: 600;
        }

        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .empty-day {
            padding: 2rem;
            text-align: center;
            color: var(--secondary);
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Page Header -->
<div class="page-header text-center">
    <div class="container">
        <h2><i class="fas fa-calendar-alt"></i> My Schedule</h2>
        <p class="lead">View your weekly appointment schedule</p>
    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-12">
            
            <!-- Week Navigation -->
            <div class="week-navigation">
                <div class="row align-items-center">
                    <div class="col-md-4">
                        <a href="?week=<?= date('Y-m-d', strtotime($week_start . ' -7 days')) ?>" class="btn btn-outline-primary">
                            <i class="fas fa-chevron-left"></i> Previous Week
                        </a>
                    </div>
                    <div class="col-md-4 text-center">
                        <h5 class="mb-0">
                            <?= date('d M', strtotime($week_start)) ?> - <?= date('d M Y', strtotime($week_end)) ?>
                        </h5>
                    </div>
                    <div class="col-md-4 text-end">
                        <a href="?week=<?= date('Y-m-d', strtotime($week_start . ' +7 days')) ?>" class="btn btn-outline-primary">
                            Next Week <i class="fas fa-chevron-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Schedule Grid -->
            <div class="schedule-card">
                <div class="card-body p-4">
                    <div class="row">
                        <?php
                        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                        $today = date('Y-m-d');
                        
                        for ($i = 0; $i < 7; $i++):
                            $day_date = date('Y-m-d', strtotime($week_start . " +$i days"));
                            $day_name = $days[$i];
                            $is_today = $day_date === $today;
                            $day_appointments = $schedule[$day_date] ?? [];
                        ?>
                        <div class="col-lg-12 col-xl-6 mb-3">
                            <div class="day-column">
                                <div class="day-header <?= $is_today ? 'today' : '' ?>">
                                    <div><?= $day_name ?></div>
                                    <small><?= date('d M', strtotime($day_date)) ?></small>
                                </div>
                                
                                <?php if (empty($day_appointments)): ?>
                                    <div class="empty-day">
                                        <i class="fas fa-calendar-times"></i>
                                        <p class="mb-0">No appointments</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($day_appointments as $appointment): ?>
                                        <div class="appointment-item">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <div class="appointment-time">
                                                        <?= date('h:i A', strtotime($appointment['appointment_time'])) ?>
                                                    </div>
                                                    <div class="fw-bold">
                                                        <?= htmlspecialchars($appointment['patient_name']) ?>
                                                    </div>
                                                    <small class="text-muted">
                                                        ID: <?= htmlspecialchars($appointment['patient_number']) ?>
                                                    </small>
                                                    <?php if ($appointment['notes']): ?>
                                                        <div class="mt-1">
                                                            <small><?= htmlspecialchars($appointment['notes']) ?></small>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <span class="appointment-status status-<?= strtolower($appointment['status']) ?>">
                                                        <?= ucfirst($appointment['status']) ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="index.php" class="text-muted">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>