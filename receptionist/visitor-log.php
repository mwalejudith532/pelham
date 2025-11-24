<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

$message = '';

// Handle visitor check-in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_in_visitor'])) {
    $visitor_name = trim($_POST['visitor_name']);
    $visitor_phone = trim($_POST['visitor_phone']);
    $purpose = trim($_POST['purpose']);
    $visiting_patient = $_POST['visiting_patient'] ?? null;
    $visiting_staff = $_POST['visiting_staff'] ?? null;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO visitor_log (visitor_name, visitor_phone, purpose, visiting_patient_id, visiting_staff_id, check_in_time, checked_in_by)
            VALUES (?, ?, ?, ?, ?, NOW(), ?)
        ");
        $stmt->execute([$visitor_name, $visitor_phone, $purpose, $visiting_patient, $visiting_staff, $_SESSION['user_id']]);
        $message = '<div class="alert alert-success">Visitor checked in successfully!</div>';
    } catch (Exception $e) {
        $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}

// Handle visitor check-out
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_out_visitor'])) {
    $visitor_id = $_POST['visitor_id'];
    
    try {
        $stmt = $pdo->prepare("UPDATE visitor_log SET check_out_time = NOW() WHERE id = ?");
        $stmt->execute([$visitor_id]);
        $message = '<div class="alert alert-success">Visitor checked out successfully!</div>';
    } catch (Exception $e) {
        $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}

// Get today's visitors
$stmt = $pdo->prepare("
    SELECT vl.*, 
           CONCAT(p.first_name, ' ', p.last_name) as patient_name,
           CONCAT(s.first_name, ' ', s.last_name) as staff_name
    FROM visitor_log vl
    LEFT JOIN patients pat ON vl.visiting_patient_id = pat.id
    LEFT JOIN users p ON pat.user_id = p.id
    LEFT JOIN users s ON vl.visiting_staff_id = s.id
    WHERE DATE(vl.check_in_time) = CURDATE()
    ORDER BY vl.check_in_time DESC
");
$stmt->execute();
$visitors = $stmt->fetchAll();

// Get patients for dropdown
$patients = $pdo->query("
    SELECT p.id, CONCAT(u.first_name, ' ', u.last_name) as name, p.patient_number
    FROM patients p
    JOIN users u ON p.user_id = u.id
    ORDER BY u.first_name
")->fetchAll();

// Get staff for dropdown
$staff = $pdo->query("
    SELECT id, CONCAT(first_name, ' ', last_name) as name, role
    FROM users
    WHERE role IN ('doctor', 'receptionist', 'admin')
    ORDER BY first_name
")->fetchAll();

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor Log | Pelham Clinic</title>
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
        .visitor-card {
            border-left: 4px solid #7FFFD4;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .visitor-card.checked-out {
            border-left-color: #6c757d;
            opacity: 0.7;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h2><i class="fas fa-users"></i> Visitor Management</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#checkInModal">
                <i class="fas fa-user-plus"></i> Check-In Visitor
            </button>
        </div>

        <?= $message ?>

        <div class="content-card">
            <h5 class="mb-4">Today's Visitors</h5>
            <?php if (empty($visitors)): ?>
                <p class="text-muted">No visitors today</p>
            <?php else: ?>
                <?php foreach ($visitors as $visitor): ?>
                    <div class="visitor-card <?= $visitor['check_out_time'] ? 'checked-out' : '' ?>">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h6 class="mb-1"><?= htmlspecialchars($visitor['visitor_name']) ?></h6>
                                <small class="text-muted">
                                    Phone: <?= htmlspecialchars($visitor['visitor_phone']) ?>
                                </small>
                                <div class="mt-2">
                                    <span class="badge bg-info"><?= htmlspecialchars($visitor['purpose']) ?></span>
                                    <?php if ($visitor['patient_name']): ?>
                                        <span class="badge bg-secondary">Visiting: <?= htmlspecialchars($visitor['patient_name']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($visitor['staff_name']): ?>
                                        <span class="badge bg-secondary">Meeting: <?= htmlspecialchars($visitor['staff_name']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="mt-2 small text-muted">
                                    Check-in: <?= date('h:i A', strtotime($visitor['check_in_time'])) ?>
                                    <?php if ($visitor['check_out_time']): ?>
                                        | Check-out: <?= date('h:i A', strtotime($visitor['check_out_time'])) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-4 text-end">
                                <?php if (!$visitor['check_out_time']): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="visitor_id" value="<?= $visitor['id'] ?>">
                                        <button type="submit" name="check_out_visitor" class="btn btn-sm btn-warning">
                                            <i class="fas fa-sign-out-alt"></i> Check-Out
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge bg-success">Checked Out</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Check-In Modal -->
    <div class="modal fade" id="checkInModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Check-In Visitor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Visitor Name *</label>
                            <input type="text" name="visitor_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Phone Number *</label>
                            <input type="text" name="visitor_phone" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Purpose of Visit *</label>
                            <select name="purpose" class="form-control" required>
                                <option value="">Select Purpose</option>
                                <option value="Patient Visit">Patient Visit</option>
                                <option value="Consultation">Consultation</option>
                                <option value="Delivery">Delivery</option>
                                <option value="Meeting">Meeting</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Visiting Patient (Optional)</label>
                            <select name="visiting_patient" class="form-control">
                                <option value="">Select Patient</option>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?= $patient['id'] ?>">
                                        <?= htmlspecialchars($patient['name']) ?> (#<?= htmlspecialchars($patient['patient_number']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Meeting Staff (Optional)</label>
                            <select name="visiting_staff" class="form-control">
                                <option value="">Select Staff</option>
                                <?php foreach ($staff as $s): ?>
                                    <option value="<?= $s['id'] ?>">
                                        <?= htmlspecialchars($s['name']) ?> (<?= ucfirst($s['role']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="check_in_visitor" class="btn btn-primary">Check-In Visitor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>