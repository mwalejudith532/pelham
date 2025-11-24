<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// === 1. AUTHENTICATION & ROLE CHECK ===
if (!is_logged_in() || $_SESSION['role'] !== 'admin') {
    redirect('../authentication/login.php');
}

// Redirect to new dashboard
header('Location: dashboard.php');
exit;

$user_id = $_SESSION['user_id'];

// === 2. FETCH ADMIN NAME ===
$stmt = $pdo->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$admin = $stmt->fetch();
$admin_name = $admin ? $admin['first_name'] . ' ' . $admin['last_name'] : 'Admin';

// === 3. DASHBOARD STATS ===
$stats = [];

// Total Patients
$stmt = $pdo->query("SELECT COUNT(*) FROM patients");
$stats['patients'] = $stmt->fetchColumn();

// Total Doctors
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'doctor'");
$stats['doctors'] = $stmt->fetchColumn();

// Today's Appointments
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE DATE(appointment_date) = ?");
$stmt->execute([$today]);
$stats['today_appointments'] = $stmt->fetchColumn();

// Total Revenue (Paid Invoices)
$stmt = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM invoices WHERE status = 'paid'");
$stats['revenue'] = $stmt->fetchColumn();

// === 4. RECENT ACTIVITY (Last 5 actions) ===
$activity = $pdo->query("
    SELECT a.*, u.first_name, u.last_name, u.role 
    FROM activity_log a 
    LEFT JOIN users u ON a.user_id = u.id 
    ORDER BY a.created_at DESC 
    LIMIT 5
")->fetchAll();

// === 5. UPCOMING APPOINTMENTS (Next 5) ===
$upcoming = $pdo->query("
    SELECT a.*, p.patient_number, CONCAT(d.first_name, ' ', d.last_name) AS doctor_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users d ON a.doctor_id = d.id
    WHERE a.appointment_date >= NOW() AND a.status = 'scheduled'
    ORDER BY a.appointment_date ASC
    LIMIT 5
")->fetchAll();

// === 6. REVENUE CHART DATA (Last 7 Days) ===
$chart_labels = [];
$chart_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chart_labels[] = date('D', strtotime($date));
    
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total), 0) 
        FROM invoices 
        WHERE status = 'paid' AND DATE(issued_at) = ?
    ");
    $stmt->execute([$date]);
    $chart_data[] = (float)$stmt->fetchColumn();
}

// === 7. LIVE ZAMBIA TIME ===
date_default_timezone_set('Africa/Lusaka');
$zm_time = date('h:i A');
$zm_date = date('l, F j, Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Admin Dashboard | Pelham Clinic</title>

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

    <style>
        :root {
            --primary: #7FFFD4;   /* Aquamarine */
            --secondary: #808080; /* Gray */
            --dark: #2c3e50;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --danger: #dc3545;
        }

        * { font-family: 'Poppins', sans-serif; }
        body {
            background: linear-gradient(135deg, #f0f8ff, #e6f9f5);
            min-height: 100vh;
            padding-top: 80px; /* Account for fixed navbar */
        }

        .navbar {
            background: var(--primary) !important;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .nav-link {
            color: var(--dark) !important;
            font-weight: 500;
        }

        .stat-card {
            background: white;
            border-radius: 18px;
            padding: 1.5rem;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .activity-item {
            padding: 0.75rem 0;
            border-bottom: 1px dashed #eee;
        }
        .activity-item:last-child { border-bottom: none; }

        .table-sm th {
            font-weight: 600;
            color: var(--dark);
        }

        .live-clock {
            background: rgba(255,255,255,0.3);
            border-radius: 10px;
            padding: 6px 12px;
            font-size: 0.9rem;
            display: inline-block;
        }

        .page-header {
            background: linear-gradient(135deg, #7FFFD4, #66f7c8);
            color: var(--dark);
            padding: 2.5rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
            position: relative;
        }
        
        .page-header .container {
            position: relative;
            z-index: 1;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#">
            <i class="fas fa-user-shield text-info me-2"></i> Admin Portal
        </a>
        <div class="ms-auto d-flex align-items-center">

            <div class="dropdown">
                <a class="btn btn-outline-dark btn-sm dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                    <i class="fas fa-user"></i> <?= htmlspecialchars($admin_name) ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-cog"></i> Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="../authentication/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<!-- Page Header -->
<div class="page-header text-center">
    <div class="container">
        <h2><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h2>
        <p class="lead">Welcome back, <?= htmlspecialchars($admin_name) ?>!</p>
    </div>
</div>

<div class="container pb-5">
    <!-- Stats Row -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <i class="fas fa-users stat-icon text-primary"></i>
                <h3><?= number_format($stats['patients']) ?></h3>
                <p class="text-muted mb-0">Total Patients</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <i class="fas fa-user-md stat-icon text-success"></i>
                <h3><?= number_format($stats['doctors']) ?></h3>
                <p class="text-muted mb-0">Active Doctors</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <i class="fas fa-calendar-check stat-icon text-info"></i>
                <h3><?= number_format($stats['today_appointments']) ?></h3>
                <p class="text-muted mb-0">Today's Appointments</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <i class="fas fa-sack-dollar stat-icon text-warning"></i>
                <h3>ZMW <?= number_format($stats['revenue'], 2) ?></h3>
                <p class="text-muted mb-0">Total Revenue</p>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Revenue Chart -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-line"></i> Revenue (Last 7 Days)</h5>
                </div>
                <div class="card-body">
                    <canvas id="revenueChart" height="100"></canvas>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-history"></i> Recent Activity</h5>
                </div>
                <div class="card-body p-0">
                    <?php if ($activity): ?>
                        <?php foreach ($activity as $log): ?>
                            <div class="activity-item px-3">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <strong>
                                            <?= htmlspecialchars($log['first_name'] . ' ' . $log['last_name']) ?>
                                            (<?= ucfirst($log['role'] ?? 'unknown') ?>)
                                        </strong>
                                        <br>
                                        <small class="text-muted"><?= htmlspecialchars($log['action']) ?></small>
                                    </div>
                                    <small class="text-muted">
                                        <?= date('h:i A', strtotime($log['created_at'])) ?>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center text-muted p-3">No recent activity.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Appointments -->
    <div class="card shadow-sm">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0"><i class="fas fa-calendar-alt"></i> Upcoming Appointments</h5>
        </div>
        <div class="card-body">
            <?php if ($upcoming): ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcoming as $appt): ?>
                                <tr>
                                    <td><?= date('h:i A', strtotime($appt['appointment_date'])) ?></td>
                                    <td>#<?= htmlspecialchars($appt['patient_number']) ?></td>
                                    <td>Dr. <?= htmlspecialchars($appt['doctor_name']) ?></td>
                                    <td><span class="badge bg-success">Scheduled</span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted">No upcoming appointments.</p>
            <?php endif; ?>
            <a href="appointments.php" class="btn btn-outline-info btn-sm">View All</a>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-dark text-light text-center py-4 mt-5">
    <p class="mb-0">© 2025 Pelham Clinic ECMS | Woodlands, Lusaka, Zambia</p>
</footer>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Live Clock (removed since live-time element doesn't exist)

    // Revenue Chart
    const ctx = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [{
                label: 'Daily Revenue (ZMW)',
                data: <?= json_encode($chart_data) ?>,
                borderColor: '#7FFFD4',
                backgroundColor: 'rgba(127, 255, 212, 0.2)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#2c3e50',
                pointRadius: 5
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top' },
                title: { display: false }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
</script>
</body>
</html>