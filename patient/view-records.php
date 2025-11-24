<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// === 1. AUTHENTICATION & ROLE CHECK ===
if (!is_logged_in() || $_SESSION['role'] !== 'patient') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];

// === 2. FETCH PATIENT ID ===
$stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
$stmt->execute([$user_id]);
$patient_id = $stmt->fetchColumn();

if (!$patient_id) {
    session_destroy();
    redirect('../authentication/login.php');
}

// === 3. FETCH MEDICAL RECORDS ===
$medical_history = $pdo->prepare("
    SELECT mh.*, u.first_name, u.last_name 
    FROM medical_history mh
    LEFT JOIN users u ON mh.recorded_by = u.id
    WHERE mh.patient_id = ?
    ORDER BY mh.recorded_at DESC
");
$medical_history->execute([$patient_id]);
$history = $medical_history->fetchAll();

$treatment_plans = $pdo->prepare("
    SELECT tp.*, u.first_name, u.last_name 
    FROM treatment_plans tp
    LEFT JOIN users u ON tp.created_by = u.id
    WHERE tp.patient_id = ?
    ORDER BY tp.start_date DESC
");
$treatment_plans->execute([$patient_id]);
$plans = $treatment_plans->fetchAll();

$test_results = $pdo->prepare("
    SELECT tr.*, u.first_name, u.last_name 
    FROM test_results tr
    LEFT JOIN users u ON tr.uploaded_by = u.id
    WHERE tr.patient_id = ?
    ORDER BY tr.uploaded_at DESC
");
$test_results->execute([$patient_id]);
$tests = $test_results->fetchAll();

// === 4. LIVE ZAMBIA TIME ===
date_default_timezone_set('Africa/Lusaka');
$zm_time = date('H:i');
$zm_date = date('l, F j, Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Medical Records | Pelham Clinic</title>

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
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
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
            background: linear-gradient(135deg, #f0f8ff, #e6f9f5);
            min-height: 100vh;
            padding-top: 20px;
        }

        .navbar {
            background: var(--primary) !important;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .nav-link {
            color: var(--dark) !important;
            font-weight: 500;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary), #66f7c8);
            color: var(--dark);
            padding: 2.5rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
            margin-top: 0;
        }

        .records-card {
            background: white;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: visible;
        }

        .nav-tabs .nav-link {
            border: none;
            color: var(--secondary);
            font-weight: 600;
            padding: 1rem 1.5rem;
        }
        .nav-tabs .nav-link.active {
            background: var(--primary);
            color: var(--dark);
            border-radius: 50px 50px 0 0;
        }

        .record-item {
            border-bottom: 1px solid #eee;
            padding: 1rem 0;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .record-item:last-child { border-bottom: none; }

        .btn-download {
            background: var(--info);
            color: white;
            border-radius: 50px;
            padding: 6px 16px;
            font-size: 0.9rem;
        }
        .btn-download:hover {
            background: #117a8b;
        }

        .live-clock {
            background: rgba(255,255,255,0.3);
            border-radius: 10px;
            padding: 6px 12px;
            font-size: 0.9rem;
            display: inline-block;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--secondary);
        }
        .empty-state i {
            font-size: 3rem;
            color: #ccc;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?> 

<!-- Page Header -->
<div class="page-header text-center">
    <div class="container">
        <h2><i class="fas fa-file-medical"></i> My Medical Records</h2>
        <p class="lead">View your complete health history securely</p>

    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="records-card">
                <div class="card-body p-4">

                    <!-- Tabs -->
                    <ul class="nav nav-tabs mb-4" id="recordsTab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="history-tab" data-bs-toggle="tab" href="#history" role="tab">
                                <i class="fas fa-history"></i> Medical History
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="treatment-tab" data-bs-toggle="tab" href="#treatment" role="tab">
                                <i class="fas fa-prescription-bottle-alt"></i> Treatment Plans
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tests-tab" data-bs-toggle="tab" href="#tests" role="tab">
                                <i class="fas fa-file-alt"></i> Test Results
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content" id="recordsTabContent">

                        <!-- Medical History -->
                        <div class="tab-pane fade show active" id="history" role="tabpanel">
                            <?php if ($history): ?>
                                <?php foreach ($history as $item): ?>
                                    <div class="record-item">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1"><?= htmlspecialchars($item['condition_name']) ?></h6>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar"></i> 
                                                    <?= date('d M Y, h:i A', strtotime($item['recorded_at'])) ?>
                                                    <?php if ($item['first_name']): ?>
                                                        | by Dr. <?= htmlspecialchars($item['first_name'] . ' ' . $item['last_name']) ?>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-notes-medical"></i>
                                    <p>No medical history recorded yet.</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Treatment Plans -->
                        <div class="tab-pane fade" id="treatment" role="tabpanel">
                            <?php if ($plans): ?>
                                <?php foreach ($plans as $plan): ?>
                                    <div class="record-item">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?= htmlspecialchars($plan['plan']) ?></h6>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar-range"></i> 
                                                    <?= date('d M Y', strtotime($plan['start_date'])) ?> 
                                                    to <?= date('d M Y', strtotime($plan['end_date'])) ?>
                                                    <?php if ($plan['first_name']): ?>
                                                        | by Dr. <?= htmlspecialchars($plan['first_name'] . ' ' . $plan['last_name']) ?>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-clipboard-list"></i>
                                    <p>No treatment plans available.</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Test Results -->
                        <div class="tab-pane fade" id="tests" role="tabpanel">
                            <?php if ($tests): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Test Name</th>
                                                <th>Uploaded</th>
                                                <th>By</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($tests as $test): ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($test['test_name']) ?></strong></td>
                                                    <td><?= date('d M Y, h:i A', strtotime($test['uploaded_at'])) ?></td>
                                                    <td>
                                                        <?php if ($test['first_name']): ?>
                                                            Dr. <?= htmlspecialchars($test['first_name'] . ' ' . $test['last_name']) ?>
                                                        <?php else: ?>
                                                            <em>Staff</em>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($test['file_path'] && file_exists('../' . $test['file_path'])): ?>
                                                            <a href="../<?= htmlspecialchars($test['file_path']) ?>" 
                                                               class="btn btn-download btn-sm" target="_blank">
                                                                <i class="fas fa-download"></i> Download
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-muted">—</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-file-medical"></i>
                                    <p>No test results uploaded yet.</p>
                                </div>
                            <?php endif; ?>
                        </div>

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

<!-- Footer -->
<footer class="bg-dark text-light text-center py-4 mt-5">
    <p class="mb-0">© 2025 Pelham Clinic ECMS | Woodlands, Lusaka, Zambia</p>
</footer>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Live Clock
    setInterval(() => {
        const now = new Date();
        const opts = { timeZone: 'Africa/Lusaka', hour: '2-digit', minute: '2-digit', hour12: false };
        document.getElementById('live-time').textContent = now.toLocaleTimeString('en-GB', opts);
    }, 1000);
</script>
</body>
</html>