<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'admin') {
    redirect('../authentication/login.php');
}

// Get admin info
$stmt = $pdo->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();
$admin_name = $admin ? $admin['first_name'] . ' ' . $admin['last_name'] : 'Admin';

// Handle success messages
$message = '';
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'pharmacist_added':
            $number = $_GET['number'] ?? '';
            $message = '<div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>Pharmacist added successfully! Pharmacist Number: ' . htmlspecialchars($number) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
            break;
    }
}

// Dashboard stats
$stats = [];
$stats['patients'] = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
$stats['doctors'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'doctor'")->fetchColumn();
$stats['receptionists'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'receptionist'")->fetchColumn();
$stats['appointments_today'] = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE DATE(appointment_date) = CURDATE()")->execute() ? $pdo->query("SELECT COUNT(*) FROM appointments WHERE DATE(appointment_date) = CURDATE()")->fetchColumn() : 0;

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
            color: white;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 3s ease-in-out infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }
        .stat-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.4);
        }
        .stat-card.purple { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-card.green { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
        .stat-card.orange { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .stat-card.blue { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        
        .stat-content {
            position: relative;
            z-index: 1;
        }
        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 20px;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 5px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }
        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
            font-weight: 500;
        }
        .quick-action-card {
            background: white;
            border-radius: 20px;
            padding: 30px 20px;
            text-align: center;
            text-decoration: none;
            color: inherit;
            display: block;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            border: 2px solid transparent;
        }
        .quick-action-card:hover {
            transform: translateY(-10px) scale(1.05);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
            border-color: #7FFFD4;
            color: inherit;
        }
        .quick-action-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            transition: transform 0.3s;
        }
        .quick-action-card:hover .quick-action-icon {
            transform: scale(1.2) rotate(5deg);
        }
        .info-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            height: 100%;
        }
        .info-card h5 {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h2><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h2>
            <p>Welcome back, <?= htmlspecialchars($admin_name) ?>! | <?= date('l, F j, Y - h:i A') ?></p>
        </div>

        <?= $message ?>

        <!-- Stats Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="stat-card purple">
                    <div class="stat-content">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-number"><?= number_format($stats['patients']) ?></div>
                        <div class="stat-label">Total Patients</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card green">
                    <div class="stat-content">
                        <div class="stat-icon">
                            <i class="fas fa-user-md"></i>
                        </div>
                        <div class="stat-number"><?= number_format($stats['doctors']) ?></div>
                        <div class="stat-label">Active Doctors</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card orange">
                    <div class="stat-content">
                        <div class="stat-icon">
                            <i class="fas fa-desktop"></i>
                        </div>
                        <div class="stat-number"><?= number_format($stats['receptionists']) ?></div>
                        <div class="stat-label">Receptionists</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card blue">
                    <div class="stat-content">
                        <div class="stat-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-number"><?= number_format($stats['appointments_today']) ?></div>
                        <div class="stat-label">Today's Appointments</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row g-4 mb-4">
            <div class="col-12">
                <h5 class="mb-3">Quick Actions</h5>
            </div>
            <div class="col-md-3">
                <a href="add-doctor.php" class="quick-action-card">
                    <div class="quick-action-icon" style="color: #28a745;">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <h6>Add Doctor</h6>
                    <small class="text-muted">Register new doctor</small>
                </a>
            </div>
            <div class="col-md-3">
                <a href="add-receptionist.php" class="quick-action-card">
                    <div class="quick-action-icon" style="color: #17a2b8;">
                        <i class="fas fa-desktop"></i>
                    </div>
                    <h6>Add Receptionist</h6>
                    <small class="text-muted">Register new receptionist</small>
                </a>
            </div>
            <div class="col-md-3">
                <a href="add-pharmacist.php" class="quick-action-card">
                    <div class="quick-action-icon" style="color: #9b59b6;">
                        <i class="fas fa-pills"></i>
                    </div>
                    <h6>Add Pharmacist</h6>
                    <small class="text-muted">Register new pharmacist</small>
                </a>
            </div>
            <div class="col-md-3">
                <a href="manage-staff.php" class="quick-action-card">
                    <div class="quick-action-icon" style="color: #667eea;">
                        <i class="fas fa-users-cog"></i>
                    </div>
                    <h6>Manage Staff</h6>
                    <small class="text-muted">View all staff members</small>
                </a>
            </div>
            <div class="col-md-3">
                <a href="reports.php" class="quick-action-card">
                    <div class="quick-action-icon" style="color: #ffc107;">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <h6>View Reports</h6>
                    <small class="text-muted">Analytics & insights</small>
                </a>
            </div>
        </div>

        <!-- System Overview -->
        <div class="row g-4">
            <div class="col-md-6">
                <div class="info-card">
                    <h5><i class="fas fa-info-circle" style="color: #667eea;"></i> System Information</h5>
                    <table class="table table-borderless">
                        <tr>
                            <td><i class="fas fa-code text-primary"></i> <strong>System Version:</strong></td>
                            <td><span class="badge bg-primary">v1.0.0</span></td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-database text-success"></i> <strong>Database:</strong></td>
                            <td>MySQL/MariaDB</td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-clock text-info"></i> <strong>Server Time:</strong></td>
                            <td><?= date('h:i:s A') ?></td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-globe text-warning"></i> <strong>Timezone:</strong></td>
                            <td>Africa/Lusaka (CAT)</td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <div class="info-card">
                    <h5><i class="fas fa-chart-pie" style="color: #28a745;"></i> Quick Stats</h5>
                    <div class="d-flex justify-content-between align-items-center mb-3 p-2" style="background: #f8f9fa; border-radius: 10px;">
                        <span><i class="fas fa-users text-primary"></i> Total Users:</span>
                        <strong style="font-size: 1.2rem; color: #667eea;"><?= $stats['patients'] + $stats['doctors'] + $stats['receptionists'] ?></strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3 p-2" style="background: #f8f9fa; border-radius: 10px;">
                        <span><i class="fas fa-user-tie text-success"></i> Staff Members:</span>
                        <strong style="font-size: 1.2rem; color: #28a745;"><?= $stats['doctors'] + $stats['receptionists'] ?></strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3 p-2" style="background: #f8f9fa; border-radius: 10px;">
                        <span><i class="fas fa-heartbeat text-danger"></i> System Status:</span>
                        <span class="badge bg-success" style="font-size: 0.9rem;">● Online</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center p-2" style="background: #f8f9fa; border-radius: 10px;">
                        <span><i class="fas fa-save text-warning"></i> Last Backup:</span>
                        <small class="text-muted">Not configured</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
