<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';
require_once '../includes/adt-functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

// Get bed occupancy data
$occupancy_data = getBedOccupancy();

// Get detailed bed status
$stmt = $conn->prepare("
    SELECT 
        b.id,
        b.bed_number,
        b.status,
        b.bed_type,
        d.name as department_name,
        CONCAT(u.first_name, ' ', u.last_name) as patient_name,
        a.admission_number,
        a.admission_date
    FROM beds b
    JOIN departments d ON b.department_id = d.id
    LEFT JOIN admissions a ON b.id = a.bed_id AND a.status = 'admitted'
    LEFT JOIN patients p ON a.patient_id = p.id
    LEFT JOIN users u ON p.user_id = u.id
    ORDER BY d.name, b.bed_number
");
$stmt->execute();
$beds = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bed Occupancy | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: #ffffff; }
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .occupancy-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .bed-item {
            padding: 10px;
            margin: 5px;
            border-radius: 8px;
            border: 2px solid;
            display: inline-block;
            min-width: 120px;
            text-align: center;
        }
        .bed-available { background: #d4edda; border-color: #28a745; color: #155724; }
        .bed-occupied { background: #f8d7da; border-color: #dc3545; color: #721c24; }
        .bed-maintenance { background: #fff3cd; border-color: #ffc107; color: #856404; }
        .bed-reserved { background: #d1ecf1; border-color: #17a2b8; color: #0c5460; }
        .progress-custom {
            height: 25px;
            border-radius: 15px;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h2><i class="fas fa-bed"></i> Bed Occupancy Dashboard</h2>
            <a href="admissions.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> New Admission
            </a>
        </div>

        <!-- Occupancy Overview -->
        <div class="row">
            <?php foreach ($occupancy_data as $dept): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="occupancy-card">
                        <h5><?= htmlspecialchars($dept['department']) ?></h5>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Occupied: <?= $dept['occupied_beds'] ?>/<?= $dept['total_beds'] ?></span>
                            <span><?= $dept['occupancy_rate'] ?>%</span>
                        </div>
                        <div class="progress progress-custom">
                            <div class="progress-bar bg-warning" style="width: <?= $dept['occupancy_rate'] ?>%"></div>
                        </div>
                        <small class="mt-2 d-block">Available: <?= $dept['available_beds'] ?> beds</small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Detailed Bed Status -->
        <div class="content-card">
            <h5 class="mb-4">Detailed Bed Status</h5>
            
            <div class="mb-3">
                <span class="bed-item bed-available"><i class="fas fa-bed"></i> Available</span>
                <span class="bed-item bed-occupied"><i class="fas fa-bed"></i> Occupied</span>
                <span class="bed-item bed-maintenance"><i class="fas fa-tools"></i> Maintenance</span>
                <span class="bed-item bed-reserved"><i class="fas fa-clock"></i> Reserved</span>
            </div>

            <?php 
            $current_dept = '';
            foreach ($beds as $bed): 
                if ($current_dept !== $bed['department_name']):
                    if ($current_dept !== '') echo '</div>';
                    $current_dept = $bed['department_name'];
                    echo '<h6 class="mt-4 mb-3">' . htmlspecialchars($current_dept) . '</h6>';
                    echo '<div class="row">';
                endif;
            ?>
                <div class="col-md-3 mb-3">
                    <div class="bed-item bed-<?= $bed['status'] ?> w-100">
                        <div><strong><?= htmlspecialchars($bed['bed_number']) ?></strong></div>
                        <small><?= ucfirst($bed['bed_type']) ?></small>
                        <?php if ($bed['status'] === 'occupied' && $bed['patient_name']): ?>
                            <div class="mt-2">
                                <small><strong><?= htmlspecialchars($bed['patient_name']) ?></strong></small>
                                <br><small>Adm: <?= htmlspecialchars($bed['admission_number']) ?></small>
                                <br><small><?= date('M d', strtotime($bed['admission_date'])) ?></small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if ($current_dept !== '') echo '</div>'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>