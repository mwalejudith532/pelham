<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'pharmacist') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];

// Get pharmacist data
$stmt = $pdo->prepare("
    SELECT ph.*, u.first_name, u.last_name, u.email, u.phone
    FROM pharmacists ph
    JOIN users u ON ph.user_id = u.id
    WHERE ph.user_id = ?
");
$stmt->execute([$user_id]);
$pharmacist = $stmt->fetch();

if (!$pharmacist) {
    session_destroy();
    redirect('../authentication/login.php');
}

// Get dashboard statistics
$pending_prescriptions = $pdo->query("SELECT COUNT(*) FROM prescriptions WHERE status = 'pending'")->fetchColumn();
$critical_interactions = $pdo->query("SELECT COUNT(*) FROM drug_interaction_alerts WHERE resolved = FALSE AND interaction_severity IN ('major', 'contraindicated')")->fetchColumn();
$low_stock_items = $pdo->query("SELECT COUNT(*) FROM medication_formulary WHERE stock_quantity <= reorder_level")->fetchColumn();
$pending_reviews = $pdo->query("SELECT COUNT(*) FROM medication_reviews WHERE status = 'pending_action'")->fetchColumn();

// Get pending prescriptions
$prescriptions = $pdo->query("SELECT * FROM pending_prescription_reviews LIMIT 10")->fetchAll();

// Get critical interactions
$interactions = $pdo->query("SELECT * FROM critical_drug_interactions LIMIT 5")->fetchAll();

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacist Portal | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: #ffffff; margin-left: 280px; padding: 20px; }
        .page-header { 
            margin-bottom: 30px;
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.95), rgba(32, 201, 151, 0.95)),
                        url('https://images.unsplash.com/photo-1587854692152-cbe660dbde88?w=1200&h=300&fit=crop&q=80') center/cover;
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
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.9), rgba(32, 201, 151, 0.9));
            border-radius: 15px;
        }
        .page-header > *, .page-header p {
            position: relative;
            z-index: 1;
            color: white !important;
        }
        .page-header h2 { color: white !important; font-weight: 700; }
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
        .stat-card.green { border-left: 4px solid #28a745; }
        .stat-card.red { border-left: 4px solid #dc3545; }
        .stat-card.orange { border-left: 4px solid #fd7e14; }
        .stat-card.blue { border-left: 4px solid #17a2b8; }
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
        .stat-icon.green { background: rgba(40, 167, 69, 0.1); color: #28a745; }
        .stat-icon.red { background: rgba(220, 53, 69, 0.1); color: #dc3545; }
        .stat-icon.orange { background: rgba(253, 126, 20, 0.1); color: #fd7e14; }
        .stat-icon.blue { background: rgba(23, 162, 184, 0.1); color: #17a2b8; }
        .stat-value { font-size: 2rem; font-weight: 700; color: #2c3e50; margin-bottom: 5px; }
        .stat-label { color: #6c757d; font-size: 0.9rem; }
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .prescription-item {
            padding: 15px;
            border-left: 3px solid #28a745;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        .alert-item {
            padding: 15px;
            border-left: 3px solid #dc3545;
            background: #fff5f5;
            border-radius: 8px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="container-fluid">
        <div class="page-header">
            <img src="https://images.unsplash.com/photo-1471864190281-a93a3070b6de?w=1000&h=200&fit=crop&q=80" 
                 alt="African Pharmacy" 
                 class="img-fluid rounded-3 mb-3 shadow-lg"
                 style="max-height: 150px; width: 100%; object-fit: cover;">
            <h2><i class="fas fa-pills"></i> Pharmacist Dashboard</h2>
            <p style="color: white !important;">Welcome back, <?= htmlspecialchars($pharmacist['first_name']) ?>!</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card green">
                <div class="stat-icon green"><i class="fas fa-prescription"></i></div>
                <div class="stat-value"><?= $pending_prescriptions ?></div>
                <div class="stat-label">Pending Prescriptions</div>
            </div>
            <div class="stat-card red">
                <div class="stat-icon red"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stat-value"><?= $critical_interactions ?></div>
                <div class="stat-label">Critical Interactions</div>
            </div>
            <div class="stat-card orange">
                <div class="stat-icon orange"><i class="fas fa-boxes"></i></div>
                <div class="stat-value"><?= $low_stock_items ?></div>
                <div class="stat-label">Low Stock Items</div>
            </div>
            <div class="stat-card blue">
                <div class="stat-icon blue"><i class="fas fa-clipboard-check"></i></div>
                <div class="stat-value"><?= $pending_reviews ?></div>
                <div class="stat-label">Pending Reviews</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="content-card">
            <h5 class="mb-4"><i class="fas fa-bolt"></i> Quick Actions</h5>
            <div class="row g-3">
                <div class="col-md-3">
                    <a href="prescriptions.php" class="btn btn-outline-success w-100 py-3">
                        <i class="fas fa-prescription fa-2x mb-2 d-block"></i>
                        <strong>Review Prescriptions</strong>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="medication-review.php" class="btn btn-outline-primary w-100 py-3">
                        <i class="fas fa-user-md fa-2x mb-2 d-block"></i>
                        <strong>Medication Review</strong>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="drug-interactions.php" class="btn btn-outline-danger w-100 py-3">
                        <i class="fas fa-exclamation-circle fa-2x mb-2 d-block"></i>
                        <strong>Drug Interactions</strong>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="inventory.php" class="btn btn-outline-warning w-100 py-3">
                        <i class="fas fa-warehouse fa-2x mb-2 d-block"></i>
                        <strong>Inventory</strong>
                    </a>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="content-card">
                    <h5 class="mb-4">Pending Prescriptions</h5>
                    <?php if (empty($prescriptions)): ?>
                        <p class="text-muted">No pending prescriptions</p>
                    <?php else: ?>
                        <?php foreach ($prescriptions as $rx): ?>
                            <div class="prescription-item">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <strong><?= htmlspecialchars($rx['patient_name']) ?></strong>
                                        <small class="text-muted d-block">#<?= htmlspecialchars($rx['prescription_number']) ?></small>
                                        <small class="text-muted">Dr. <?= htmlspecialchars($rx['doctor_name']) ?></small>
                                    </div>
                                    <a href="prescriptions.php?id=<?= $rx['id'] ?>" class="btn btn-sm btn-success">Review</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-6">
                <div class="content-card">
                    <h5 class="mb-4">Critical Drug Interactions</h5>
                    <?php if (empty($interactions)): ?>
                        <p class="text-muted">No critical interactions detected</p>
                    <?php else: ?>
                        <?php foreach ($interactions as $alert): ?>
                            <div class="alert-item">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <strong class="text-danger"><?= htmlspecialchars($alert['patient_name']) ?></strong>
                                        <small class="d-block"><?= htmlspecialchars($alert['medication_1']) ?> + <?= htmlspecialchars($alert['medication_2']) ?></small>
                                        <span class="badge bg-danger"><?= ucfirst($alert['interaction_severity']) ?></span>
                                    </div>
                                    <a href="drug-interactions.php?id=<?= $alert['id'] ?>" class="btn btn-sm btn-danger">Review</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>