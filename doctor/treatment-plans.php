<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'doctor') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$user_id]);
$doctor = $stmt->fetch();

$message = '';

// Handle new treatment plan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_plan'])) {
    $patient_id = $_POST['patient_id'];
    $diagnosis = trim($_POST['diagnosis']);
    $treatment_plan = trim($_POST['treatment_plan']);
    $medications = trim($_POST['medications']);
    $start_date = $_POST['start_date'];
    $review_date = $_POST['review_date'];
    $special_instructions = trim($_POST['special_instructions']);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO treatment_plans (patient_id, doctor_id, diagnosis, treatment_plan, medications, start_date, review_date, special_instructions, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$patient_id, $doctor['id'], $diagnosis, $treatment_plan, $medications, $start_date, $review_date, $special_instructions, $user_id]);
        $message = '<div class="alert alert-success">Treatment plan created successfully!</div>';
    } catch (Exception $e) {
        $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}

// Get doctor's patients
$patients = $pdo->prepare("
    SELECT DISTINCT p.id, CONCAT(u.first_name, ' ', u.last_name) as name, p.patient_number
    FROM patients p
    JOIN users u ON p.user_id = u.id
    JOIN appointments a ON p.id = a.patient_id
    WHERE a.doctor_id = ?
    ORDER BY u.first_name
");
$patients->execute([$doctor['id']]);
$patients = $patients->fetchAll();

// Get active treatment plans
$plans = $pdo->prepare("
    SELECT tp.*, 
           CONCAT(u.first_name, ' ', u.last_name) as patient_name,
           p.patient_number
    FROM treatment_plans tp
    JOIN patients p ON tp.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE tp.doctor_id = ? AND tp.status = 'active'
    ORDER BY tp.created_at DESC
");
$plans->execute([$doctor['id']]);
$plans = $plans->fetchAll();

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Treatment Plans | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: #ffffff; margin-left: 280px; padding: 20px; }
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .plan-card {
            border-left: 4px solid #28a745;
            padding: 20px;
            margin-bottom: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-notes-medical"></i> Treatment Plans</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createPlanModal">
                <i class="fas fa-plus"></i> Create Treatment Plan
            </button>
        </div>

        <?= $message ?>

        <div class="content-card">
            <h5 class="mb-4">Active Treatment Plans</h5>
            <?php if (empty($plans)): ?>
                <p class="text-muted">No active treatment plans</p>
            <?php else: ?>
                <?php foreach ($plans as $plan): ?>
                    <div class="plan-card">
                        <div class="row">
                            <div class="col-md-10">
                                <h6 class="text-primary mb-2"><?= htmlspecialchars($plan['patient_name']) ?> (#<?= htmlspecialchars($plan['patient_number']) ?>)</h6>
                                <div class="mb-2"><strong>Diagnosis:</strong> <?= htmlspecialchars($plan['diagnosis']) ?></div>
                                <div class="mb-2"><strong>Treatment Plan:</strong><br><?= nl2br(htmlspecialchars($plan['treatment_plan'])) ?></div>
                                <?php if ($plan['medications']): ?>
                                    <div class="mb-2"><strong>Medications:</strong><br><?= nl2br(htmlspecialchars($plan['medications'])) ?></div>
                                <?php endif; ?>
                                <?php if ($plan['special_instructions']): ?>
                                    <div class="mb-2"><strong>Special Instructions:</strong><br><?= nl2br(htmlspecialchars($plan['special_instructions'])) ?></div>
                                <?php endif; ?>
                                <div class="small text-muted mt-3">
                                    Start: <?= date('M d, Y', strtotime($plan['start_date'])) ?> | 
                                    Review: <?= date('M d, Y', strtotime($plan['review_date'])) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Create Plan Modal -->
    <div class="modal fade" id="createPlanModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create Treatment Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Patient *</label>
                            <select name="patient_id" class="form-control" required>
                                <option value="">Select Patient</option>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?= $patient['id'] ?>">
                                        <?= htmlspecialchars($patient['name']) ?> (#<?= htmlspecialchars($patient['patient_number']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Diagnosis *</label>
                            <input type="text" name="diagnosis" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Treatment Plan *</label>
                            <textarea name="treatment_plan" class="form-control" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label>Medications</label>
                            <textarea name="medications" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Start Date *</label>
                                <input type="date" name="start_date" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Review Date *</label>
                                <input type="date" name="review_date" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label>Special Instructions</label>
                            <textarea name="special_instructions" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="create_plan" class="btn btn-primary">Create Plan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>