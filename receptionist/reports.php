<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

// Date range filter
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Appointment statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(CASE WHEN status = 'pending' OR status = 'scheduled' THEN 1 ELSE 0 END) as pending
    FROM appointments
    WHERE DATE(appointment_date) BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$apt_stats = $stmt->fetch();

// Payment statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as count,
        COALESCE(SUM(total), 0) as total
    FROM invoices
    WHERE DATE(issued_at) BETWEEN ? AND ? AND status = 'paid'
");
$stmt->execute([$start_date, $end_date]);
$payment_stats = $stmt->fetch();

// New patient registrations
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count
    FROM patients
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$new_patients = $stmt->fetch()['count'];

// Doctor performance
$stmt = $pdo->prepare("
    SELECT 
        CONCAT(u.first_name, ' ', u.last_name) as doctor_name,
        d.specialization,
        COUNT(a.id) as total_appointments,
        SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed
    FROM users u
    JOIN doctors d ON u.id = d.user_id
    LEFT JOIN appointments a ON u.id = a.doctor_id 
        AND DATE(a.appointment_date) BETWEEN ? AND ?
    WHERE u.role = 'doctor'
    GROUP BY u.id, d.specialization
    ORDER BY total_appointments DESC
    LIMIT 5
");
$stmt->execute([$start_date, $end_date]);
$top_doctors = $stmt->fetchAll();

// Revenue by payment method
$stmt = $pdo->prepare("
    SELECT 
        COALESCE(pm.name, 'Cash') as payment_method,
        COUNT(*) as count,
        SUM(i.total) as total
    FROM invoices i
    LEFT JOIN payment_methods pm ON i.payment_method_id = pm.id
    WHERE DATE(i.issued_at) BETWEEN ? AND ? AND i.status = 'paid'
    GROUP BY i.payment_method_id, pm.name
");
$stmt->execute([$start_date, $end_date]);
$payment_methods = $stmt->fetchAll();

// Daily appointment trend
$stmt = $pdo->prepare("
    SELECT DATE(appointment_date) as date, COUNT(*) as count
    FROM appointments
    WHERE DATE(appointment_date) BETWEEN ? AND ?
    GROUP BY DATE(appointment_date)
    ORDER BY date ASC
");
$stmt->execute([$start_date, $end_date]);
$daily_appointments = $stmt->fetchAll();

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            margin-bottom: 20px;
        }
        .stat-box {
            background: linear-gradient(135deg, #7FFFD4, #66f7c8);
            color: #2c3e50;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
        }
        .stat-box h3 { font-size: 2rem; font-weight: 700; margin: 0; }
        .stat-box p { margin: 5px 0 0; opacity: 0.9; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header">
            <h2><i class="fas fa-file-alt"></i> Reports & Analytics</h2>
        </div>

        <div class="content-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Date Range Filter</h5>
                <div class="btn-group">
                    <button type="button" class="btn btn-sm btn-success dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="fas fa-download"></i> Export Reports
                    </button>
                    <ul class="dropdown-menu">
                        <li><h6 class="dropdown-header">Appointments Report</h6></li>
                        <li><a class="dropdown-item" href="export-report.php?type=appointments&format=csv&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>">
                            <i class="fas fa-file-csv"></i> Export as CSV
                        </a></li>
                        <li><a class="dropdown-item" href="export-report.php?type=appointments&format=excel&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>">
                            <i class="fas fa-file-excel"></i> Export as Excel
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><h6 class="dropdown-header">Payments Report</h6></li>
                        <li><a class="dropdown-item" href="export-report.php?type=payments&format=csv&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>">
                            <i class="fas fa-file-csv"></i> Export as CSV
                        </a></li>
                        <li><a class="dropdown-item" href="export-report.php?type=payments&format=excel&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>">
                            <i class="fas fa-file-excel"></i> Export as Excel
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><h6 class="dropdown-header">Patients Report</h6></li>
                        <li><a class="dropdown-item" href="export-report.php?type=patients&format=csv&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>">
                            <i class="fas fa-file-csv"></i> Export as CSV
                        </a></li>
                        <li><a class="dropdown-item" href="export-report.php?type=patients&format=excel&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>">
                            <i class="fas fa-file-excel"></i> Export as Excel
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><h6 class="dropdown-header">Doctor Performance</h6></li>
                        <li><a class="dropdown-item" href="export-report.php?type=doctor_performance&format=csv&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>">
                            <i class="fas fa-file-csv"></i> Export as CSV
                        </a></li>
                        <li><a class="dropdown-item" href="export-report.php?type=doctor_performance&format=excel&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>">
                            <i class="fas fa-file-excel"></i> Export as Excel
                        </a></li>
                    </ul>
                </div>
            </div>
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label>Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?= $start_date ?>">
                </div>
                <div class="col-md-4">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?= $end_date ?>">
                </div>
                <div class="col-md-4">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter"></i> Apply Filter
                    </button>
                </div>
            </form>
        </div>

        <div class="row">
            <div class="col-md-3">
                <div class="stat-box">
                    <h3><?= $apt_stats['total'] ?></h3>
                    <p>Total Appointments</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box" style="background: linear-gradient(135deg, #808080, #999999);">
                    <h3><?= $apt_stats['completed'] ?></h3>
                    <p>Completed</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box" style="background: linear-gradient(135deg, #7FFFD4, #66f7c8);">
                    <h3>K<?= number_format($payment_stats['total'], 2) ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box" style="background: linear-gradient(135deg, #808080, #999999);">
                    <h3><?= $new_patients ?></h3>
                    <p>New Patients</p>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="content-card">
                    <h5 class="mb-3">Appointment Status Breakdown</h5>
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="content-card">
                    <h5 class="mb-3">Daily Appointment Trend</h5>
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="content-card">
                    <h5 class="mb-3">Summary Statistics</h5>
                    <div class="table-responsive">
                        <table class="table">
                            <tr>
                                <th>Total Appointments</th>
                                <td><?= $apt_stats['total'] ?></td>
                            </tr>
                            <tr>
                                <th>Completed Appointments</th>
                                <td><?= $apt_stats['completed'] ?></td>
                            </tr>
                            <tr>
                                <th>Cancelled Appointments</th>
                                <td><?= $apt_stats['cancelled'] ?></td>
                            </tr>
                            <tr>
                                <th>Pending Appointments</th>
                                <td><?= $apt_stats['pending'] ?></td>
                            </tr>
                            <tr>
                                <th>Total Payments Collected</th>
                                <td>K<?= number_format($payment_stats['total'], 2) ?></td>
                            </tr>
                            <tr>
                                <th>Number of Transactions</th>
                                <td><?= $payment_stats['count'] ?></td>
                            </tr>
                            <tr>
                                <th>New Patient Registrations</th>
                                <td><?= $new_patients ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="content-card">
                    <h5 class="mb-3">Top Performing Doctors</h5>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Doctor</th>
                                    <th>Specialization</th>
                                    <th>Appointments</th>
                                    <th>Completed</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_doctors as $doc): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($doc['doctor_name']) ?></td>
                                        <td><small><?= htmlspecialchars($doc['specialization']) ?></small></td>
                                        <td><?= $doc['total_appointments'] ?></td>
                                        <td><?= $doc['completed'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="content-card mt-3">
                    <h5 class="mb-3">Revenue by Payment Method</h5>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Payment Method</th>
                                    <th>Transactions</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payment_methods as $pm): ?>
                                    <tr>
                                        <td><?= ucfirst($pm['payment_method'] ?? 'N/A') ?></td>
                                        <td><?= $pm['count'] ?></td>
                                        <td>K<?= number_format($pm['total'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Status Chart
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: ['Completed', 'Cancelled', 'Pending'],
                datasets: [{
                    data: [<?= $apt_stats['completed'] ?>, <?= $apt_stats['cancelled'] ?>, <?= $apt_stats['pending'] ?>],
                    backgroundColor: ['#7FFFD4', '#808080', '#FFC107']
                }]
            }
        });

        // Trend Chart
        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($daily_appointments, 'date')) ?>,
                datasets: [{
                    label: 'Appointments',
                    data: <?= json_encode(array_column($daily_appointments, 'count')) ?>,
                    borderColor: '#7FFFD4',
                    backgroundColor: 'rgba(127, 255, 212, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    </script>
</body>
</html>
