<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// === 1. AUTHENTICATION & AUTHORIZATION ===
if (!is_logged_in() || $_SESSION['role'] !== 'doctor') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];

// === 2. FETCH DOCTOR DATA ===
$stmt = $pdo->prepare("
    SELECT d.*, u.first_name, u.last_name, u.email, u.phone
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    WHERE d.user_id = ?
");
$stmt->execute([$user_id]);
$doctor = $stmt->fetch();

if (!$doctor) {
    session_destroy();
    redirect('../authentication/login.php');
}

// === 3. SET AVATAR PATH ===
$default_avatar = '../uploads/avatars/default.png';
$avatar_path = $default_avatar; // Default avatar for now

// Check if avatar column exists and has value
if (isset($doctor['avatar']) && !empty($doctor['avatar'])) {
    $potential_path = '../' . $doctor['avatar'];
    if (file_exists(__DIR__ . '/../' . $doctor['avatar'])) {
        $avatar_path = $potential_path;
    }
}

// === 4. FETCH TODAY'S APPOINTMENTS ===
$today = date('Y-m-d');
$appointments = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) AS patient_name, p.patient_number
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE a.doctor_id = ? AND DATE(a.appointment_date) = ?
        ORDER BY a.appointment_date ASC
    ");
    $stmt->execute([$doctor['id'], $today]);
    $appointments = $stmt->fetchAll();
} catch (Exception $e) {
    // If there's an error, continue with empty appointments array
    $appointments = [];
}

// === 5. FETCH UPCOMING APPOINTMENTS ===
$upcoming = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) AS patient_name, p.patient_number
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE a.doctor_id = ? AND a.appointment_date > NOW() AND a.status = 'scheduled'
        ORDER BY a.appointment_date ASC
        LIMIT 5
    ");
    $stmt->execute([$doctor['id']]);
    $upcoming = $stmt->fetchAll();
} catch (Exception $e) {
    // If there's an error, continue with empty upcoming array
    $upcoming = [];
}

// === 6. LIVE ZAMBIA TIME (CAT) ===
date_default_timezone_set('Africa/Lusaka');
$zm_time = date('h:i A');  // e.g., 04:13 PM
$zm_date = date('l, F j, Y'); // e.g., Tuesday, November 11, 2025
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Doctor Portal | Pelham Clinic ECMS</title>

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

    <style>
        :root {
            --primary: #7FFFD4;   /* Aquamarine */
            --secondary: #808080; /* Gray */
            --dark: #2c3e50;
            --light: #f8f9fa;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --danger: #dc3545;
        }

        * { 
            font-family: 'Poppins', sans-serif; 
            box-sizing: border-box;
        }
        
        .container {
            padding-left: 15px;
            padding-right: 15px;
        }
        body {
            background: #ffffff;
            min-height: 100vh;
            padding-top: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Subtle Animated Background */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(127, 255, 212, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(23, 162, 184, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(40, 167, 69, 0.05) 0%, transparent 50%);
            z-index: -1;
            animation: backgroundShift 20s ease-in-out infinite;
        }

        @keyframes backgroundShift {
            0%, 100% { transform: translateX(0) translateY(0); }
            25% { transform: translateX(-20px) translateY(-10px); }
            50% { transform: translateX(20px) translateY(10px); }
            75% { transform: translateX(-10px) translateY(20px); }
        }

        /* Welcome Header */
        .welcome-header {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(248, 249, 250, 0.95)),
                        url('https://images.unsplash.com/photo-1631217868264-e5b90bb7e133?w=1200&h=400&fit=crop&q=80') center/cover;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 1px solid rgba(127, 255, 212, 0.2);
            animation: slideInDown 0.8s ease-out;
            position: relative;
            overflow: hidden;
        }
        
        .welcome-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.92), rgba(248, 249, 250, 0.92));
            border-radius: 20px;
        }
        
        .welcome-header > * {
            position: relative;
            z-index: 1;
        }

        @keyframes slideInDown {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .welcome-header h1 {
            background: linear-gradient(135deg, var(--info), var(--success));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .live-time {
            background: linear-gradient(135deg, var(--success), var(--info));
            color: white;
            padding: 8px 16px;
            border-radius: 50px;
            font-weight: 600;
            display: inline-block;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Profile Card */
        .profile-card {
            background: #ffffff;
            border-radius: 25px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            border: 1px solid rgba(127, 255, 212, 0.2);
            overflow: hidden;
            transition: all 0.3s ease;
            animation: slideInLeft 0.8s ease-out;
        }

        @keyframes slideInLeft {
            from { transform: translateX(-50px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .profile-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
        }

        .profile-header {
            background: linear-gradient(135deg, var(--primary), #66f7c8);
            color: var(--dark);
            padding: 2.5rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .profile-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border: 6px solid white;
            object-fit: cover;
            border-radius: 50%;
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
            position: relative;
            z-index: 1;
        }

        .profile-avatar:hover {
            transform: scale(1.1) rotate(5deg);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            border: 1px solid rgba(127, 255, 212, 0.2);
            transition: all 0.3s ease;
            cursor: pointer;
            animation: slideInUp 0.8s ease-out;
            animation-fill-mode: both;
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }

        @keyframes slideInUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .stat-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.8rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .stat-icon::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: iconShine 2s infinite;
        }

        @keyframes iconShine {
            0% { left: -100%; }
            100% { left: 100%; }
        }

        .stat-icon.appointments { background: linear-gradient(135deg, var(--success), #20c997); }
        .stat-icon.patients { background: linear-gradient(135deg, var(--info), #6f42c1); }
        .stat-icon.records { background: linear-gradient(135deg, var(--warning), #fd7e14); }
        .stat-icon.schedule { background: linear-gradient(135deg, #e83e8c, var(--danger)); }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--dark), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--secondary);
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Content Cards */
        .content-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            border: 1px solid rgba(127, 255, 212, 0.2);
            overflow: hidden;
            margin-bottom: 2rem;
            animation: fadeInUp 0.8s ease-out;
        }

        @keyframes fadeInUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .content-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        }

        .card-header-custom {
            background: linear-gradient(135deg, var(--primary), #66f7c8);
            color: var(--dark);
            padding: 1.5rem 2rem;
            font-weight: 600;
            border: none;
            position: relative;
        }

        .card-header-custom::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--success), var(--info), var(--warning), var(--danger));
        }

        .appointment-item {
            background: rgba(127, 255, 212, 0.1);
            border-left: 4px solid var(--primary);
            border-radius: 0 12px 12px 0;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .appointment-item:hover {
            background: rgba(127, 255, 212, 0.2);
            transform: translateX(10px);
        }

        .btn-action {
            background: linear-gradient(135deg, var(--secondary), var(--dark));
            color: white;
            border: none;
            border-radius: 50px;
            padding: 12px 24px;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-action::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn-action:hover::before {
            left: 100%;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
            color: white;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            
            .stat-card {
                padding: 1.5rem;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .welcome-header {
                padding: 1.5rem;
            }
            
            .welcome-header h1 {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?>

<div class="container mt-4">
    <!-- Welcome Header -->
    <div class="welcome-header text-center">
        <img src="https://images.unsplash.com/photo-1666214280391-8ff5bd3c0bf0?w=1000&h=250&fit=crop&q=80" 
             alt="African Doctor Consultation" 
             class="img-fluid rounded-3 mb-3 shadow-lg"
             style="max-height: 180px; width: 100%; object-fit: cover;">
        <h1>Good afternoon, welcome back Dr. <?= htmlspecialchars($doctor['first_name']) ?>! 👩‍⚕️</h1>
        <p class="lead mb-3">Ready to provide excellent healthcare at Pelham Clinic</p>
        <div class="live-time">
            <i class="fas fa-clock"></i> 
            <span id="live-time"><?= $zm_time ?></span> | <?= $zm_date ?> (CAT)
        </div>
    </div>

    <div class="row">
        <!-- Profile Card -->
        <div class="col-lg-4 mb-4">
            <div class="profile-card">
                <div class="profile-header">
                    <img src="<?= htmlspecialchars($avatar_path) ?>" alt="Doctor Avatar" class="profile-avatar mb-3">
                    <h4 class="mb-1">Dr. <?= htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']) ?></h4>
                    <p class="mb-0 opacity-75"><?= htmlspecialchars($doctor['specialization']) ?></p>
                    <small class="opacity-75">ID: <?= htmlspecialchars($doctor['doctor_number']) ?></small>
                </div>
                <div class="p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-6 text-center">
                            <div class="fw-bold text-primary"><?= count($appointments) ?></div>
                            <small class="text-muted">Today</small>
                        </div>
                        <div class="col-6 text-center">
                            <div class="fw-bold text-success"><?= count($upcoming) ?></div>
                            <small class="text-muted">Upcoming</small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <small class="text-muted d-block">Professional Information</small>
                        <div class="small">
                            <i class="fas fa-envelope text-primary me-2"></i><?= htmlspecialchars($doctor['email']) ?><br>
                            <i class="fas fa-phone text-success me-2"></i><?= htmlspecialchars($doctor['phone'] ?? 'Not set') ?><br>
                            <i class="fas fa-certificate text-warning me-2"></i><?= htmlspecialchars($doctor['license_number']) ?>
                        </div>
                    </div>
                    
                    <a href="profile.php" class="btn btn-action w-100">
                        <i class="fas fa-user-edit"></i> Edit Profile
                    </a>
                </div>
            </div>
        </div>

        <!-- Main Dashboard -->
        <div class="col-lg-8">
            <!-- Quick Stats -->
            <div class="stats-grid">
                <a href="appointments.php" class="text-decoration-none">
                    <div class="stat-card">
                        <div class="stat-icon appointments">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-number"><?= count($appointments) ?></div>
                        <div class="stat-label">Today's Appointments</div>
                    </div>
                </a>
                
                <a href="patients.php" class="text-decoration-none">
                    <div class="stat-card">
                        <div class="stat-icon patients">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-number">
                            <?php
                            try {
                                $stmt = $pdo->prepare("SELECT COUNT(DISTINCT a.patient_id) FROM appointments a WHERE a.doctor_id = ?");
                                $stmt->execute([$doctor['id']]);
                                echo $stmt->fetchColumn();
                            } catch (Exception $e) {
                                echo "0";
                            }
                            ?>
                        </div>
                        <div class="stat-label">Total Patients</div>
                    </div>
                </a>
                
                <a href="medical-records.php" class="text-decoration-none">
                    <div class="stat-card">
                        <div class="stat-icon records">
                            <i class="fas fa-file-medical-alt"></i>
                        </div>
                        <div class="stat-number">
                            <?php
                            try {
                                $stmt = $pdo->prepare("SELECT COUNT(*) FROM medical_history WHERE recorded_by = ?");
                                $stmt->execute([$user_id]);
                                echo $stmt->fetchColumn();
                            } catch (Exception $e) {
                                echo "0";
                            }
                            ?>
                        </div>
                        <div class="stat-label">Medical Records</div>
                    </div>
                </a>
                
                <a href="schedule.php" class="text-decoration-none">
                    <div class="stat-card">
                        <div class="stat-icon schedule">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="stat-number">
                            <?php
                            try {
                                $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date > NOW()");
                                $stmt->execute([$doctor['id']]);
                                echo $stmt->fetchColumn();
                            } catch (Exception $e) {
                                echo "0";
                            }
                            ?>
                        </div>
                        <div class="stat-label">Scheduled</div>
                    </div>
                </a>
            </div>

            <!-- Today's Appointments -->
            <div class="content-card">
                <div class="card-header-custom">
                    <h5 class="mb-0">
                        <i class="fas fa-calendar-day me-2"></i>
                        Today's Schedule
                        <span class="badge bg-white text-dark ms-2"><?= count($appointments) ?></span>
                    </h5>
                </div>
                <div class="p-4">
                    <?php if ($appointments): ?>
                        <?php foreach ($appointments as $appt): ?>
                            <div class="appointment-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-bold text-primary mb-1">
                                            <i class="fas fa-clock me-2"></i>
                                            <?= date('h:i A', strtotime($appt['appointment_date'])) ?>
                                        </div>
                                        <div class="mb-1">
                                            <i class="fas fa-user me-2"></i>
                                            <?= htmlspecialchars($appt['patient_name']) ?>
                                        </div>
                                        <div class="small text-muted">
                                            <i class="fas fa-id-card me-2"></i>
                                            Patient ID: <?= htmlspecialchars($appt['patient_number']) ?>
                                        </div>
                                        <?php if ($appt['notes']): ?>
                                            <div class="small text-muted mt-1">
                                                <i class="fas fa-sticky-note me-2"></i>
                                                <?= htmlspecialchars($appt['notes']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-<?= $appt['status'] === 'completed' ? 'success' : 'warning' ?> px-3 py-2">
                                            <i class="fas fa-<?= $appt['status'] === 'completed' ? 'check-circle' : 'clock' ?> me-1"></i>
                                            <?= ucfirst($appt['status']) ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="text-center mt-3">
                            <a href="appointments.php" class="btn btn-action">
                                <i class="fas fa-eye me-2"></i>View All Appointments
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Appointments Today</h5>
                            <p class="text-muted mb-4">Enjoy your free day or catch up on patient records</p>
                            <a href="patients.php" class="btn btn-action">
                                <i class="fas fa-users me-2"></i>Review Patient Records
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Upcoming Appointments -->
            <div class="content-card">
                <div class="card-header-custom">
                    <h5 class="mb-0">
                        <i class="fas fa-calendar-check me-2"></i>
                        Upcoming Appointments
                    </h5>
                </div>
                <div class="p-4">
                    <?php if ($upcoming): ?>
                        <?php foreach (array_slice($upcoming, 0, 3) as $appt): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3 p-3 bg-light rounded">
                                <div>
                                    <div class="fw-bold text-primary">
                                        <?= date('M j, Y', strtotime($appt['appointment_date'])) ?>
                                    </div>
                                    <div class="small text-muted">
                                        <?= date('h:i A', strtotime($appt['appointment_date'])) ?> - 
                                        <?= htmlspecialchars($appt['patient_name']) ?>
                                    </div>
                                </div>
                                <span class="badge bg-success">Scheduled</span>
                            </div>
                        <?php endforeach; ?>
                        <div class="text-center">
                            <a href="appointments.php" class="btn btn-outline-primary btn-sm">View All Upcoming</a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3">
                            <i class="fas fa-calendar-plus fa-2x text-muted mb-2"></i>
                            <p class="text-muted">No upcoming appointments scheduled</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Live Clock with smooth updates
    function updateClock() {
        const now = new Date();
        const opts = { 
            timeZone: 'Africa/Lusaka', 
            hour: '2-digit', 
            minute: '2-digit', 
            second: '2-digit',
            hour12: true 
        };
        const timeElement = document.getElementById('live-time');
        if (timeElement) {
            const newTime = now.toLocaleTimeString('en-US', opts);
            if (timeElement.textContent !== newTime) {
                timeElement.style.transform = 'scale(1.1)';
                setTimeout(() => {
                    timeElement.textContent = newTime;
                    timeElement.style.transform = 'scale(1)';
                }, 100);
            }
        }
    }
    
    updateClock();
    setInterval(updateClock, 1000);

    // Intersection Observer for animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);

    // Initialize when DOM is loaded
    document.addEventListener('DOMContentLoaded', () => {
        const animatedElements = document.querySelectorAll('.stat-card, .content-card, .appointment-item');
        animatedElements.forEach(el => {
            observer.observe(el);
        });

        // Add hover effects to stat cards
        const statCards = document.querySelectorAll('.stat-card');
        statCards.forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-10px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', () => {
                card.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Add click ripple effect
        const clickableElements = document.querySelectorAll('.stat-card, .btn-action');
        clickableElements.forEach(element => {
            element.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple');
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });

        // Dynamic greeting based on time
        const hour = new Date().getHours();
        const welcomeHeader = document.querySelector('.welcome-header h1');
        if (welcomeHeader) {
            let greeting = 'welcome back';
            if (hour < 12) greeting = 'Good morning, welcome back';
            else if (hour < 17) greeting = 'Good afternoon, welcome back';
            else greeting = 'Good evening, welcome back';
            
            const doctorName = welcomeHeader.textContent.match(/Dr\. (\w+)/);
            if (doctorName) {
                welcomeHeader.innerHTML = `${greeting} Dr. ${doctorName[1]}! 👩‍⚕️`;
            }
        }
    });

    // Add CSS for ripple effect
    const style = document.createElement('style');
    style.textContent = `
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            transform: scale(0);
            animation: rippleEffect 0.6s linear;
            pointer-events: none;
        }
        
        @keyframes rippleEffect {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);
</script>
</body>
</html>
