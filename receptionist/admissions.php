<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';
require_once '../includes/adt-functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

$message = '';

// Handle new admission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admit_patient'])) {
    $patient_id = $_POST['patient_id'];
    $department_id = $_POST['department_id'];
    $bed_id = !empty($_POST['bed_id']) ? $_POST['bed_id'] : null;
    $doctor_id = $_POST['doctor_id'];
    $admission_type = $_POST['admission_type'];
    $reason = $_POST['reason'];
    
    $result = admitPatient($patient_id, $department_id, $bed_id, $doctor_id, $admission_type, $reason, $_SESSION['user_id']);
    
    if ($result['success']) {
        $message = '<div class="alert alert-success">Patient admitted successfully! Admission #: ' . $result['admission_number'] . '</div>';
    } else {
        $message = '<div class="alert alert-danger">Error: ' . $result['error'] . '</div>';
    }
}

// Get current admissions using the view
$admissions = getCurrentAdmissions();

// Get patients for dropdown
$patients = $pdo->query("
    SELECT p.id, p.patient_number, CONCAT(u.first_name, ' ', u.last_name) as name
    FROM patients p
    JOIN users u ON p.user_id = u.id
    ORDER BY u.first_name
")->fetchAll();

// Get departments
$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();

// Get doctors
$doctors = $pdo->query("
    SELECT d.id, CONCAT(u.first_name, ' ', u.last_name) as name, d.specialization
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    ORDER BY u.first_name
")->fetchAll();

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Admissions | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        .admission-card {
            border-left: 4px solid #7FFFD4;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .badge { padding: 5px 12px; border-radius: 20px; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h2><i class="fas fa-procedures"></i> Patient Admissions (ADT)</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#admitModal">
                <i class="fas fa-plus"></i> Admit Patient
            </button>
        </div>

        <?= $message ?>
        <?php if (isset($_SESSION['message'])): ?>
            <?= $_SESSION['message'] ?>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <div class="content-card">
            <h5 class="mb-4">Current Admissions</h5>
            <?php if (empty($admissions)): ?>
                <p class="text-muted">No patients currently admitted</p>
            <?php else: ?>
                <?php foreach ($admissions as $adm): ?>
                    <div class="admission-card">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h6 class="mb-1"><?= htmlspecialchars($adm['patient_name']) ?></h6>
                                <small class="text-muted">
                                    Patient #: <?= htmlspecialchars($adm['patient_number']) ?> | 
                                    Admission #: <?= htmlspecialchars($adm['admission_number']) ?>
                                </small>
                                <div class="mt-2">
                                    <span class="badge bg-info"><?= htmlspecialchars($adm['department_name']) ?></span>
                                    <?php if ($adm['bed_number']): ?>
                                        <span class="badge bg-secondary">Bed: <?= htmlspecialchars($adm['bed_number']) ?></span>
                                    <?php endif; ?>
                                    <span class="badge bg-success">Dr. <?= htmlspecialchars($adm['doctor_name']) ?></span>
                                </div>
                                <div class="mt-2 small text-muted">
                                    Admitted: <?= date('M d, Y h:i A', strtotime($adm['admission_date'])) ?>
                                </div>
                            </div>
                            <div class="col-md-4 text-end">
                                <a href="discharge.php?id=<?= $adm['id'] ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-sign-out-alt"></i> Discharge
                                </a>
                                <a href="transfer.php?id=<?= $adm['id'] ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-exchange-alt"></i> Transfer
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Admit Patient Modal -->
    <div class="modal fade" id="admitModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Admit Patient</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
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
                            <div class="col-md-6 mb-3">
                                <label>Department/Ward *</label>
                                <select name="department_id" id="department_id" class="form-control" required onchange="loadBeds(this.value)">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?= $dept['id'] ?>">
                                            <?= htmlspecialchars($dept['name']) ?> (<?= $dept['available_beds'] ?> beds available)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Bed (Optional)</label>
                                <select name="bed_id" id="bed_id" class="form-control">
                                    <option value="">No bed assigned</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Attending Doctor *</label>
                                <select name="doctor_id" class="form-control" required>
                                    <option value="">Select Doctor</option>
                                    <?php foreach ($doctors as $doctor): ?>
                                        <option value="<?= $doctor['id'] ?>">
                                            Dr. <?= htmlspecialchars($doctor['name']) ?> - <?= htmlspecialchars($doctor['specialization']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Admission Type *</label>
                                <select name="admission_type" class="form-control" required>
                                    <option value="emergency">Emergency</option>
                                    <option value="planned">Planned</option>
                                    <option value="transfer">Transfer</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label>Reason for Admission *</label>
                                <textarea name="reason" class="form-control" rows="2" required></textarea>
                            </div>
                            <div class="col-12 mb-3">
                                <label>Initial Diagnosis</label>
                                <textarea name="diagnosis" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="admit_patient" class="btn btn-primary">Admit Patient</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function loadBeds(deptId) {
            if (!deptId) {
                document.getElementById('bed_id').innerHTML = '<option value="">No bed assigned</option>';
                return;
            }
            
            fetch(`get-available-beds.php?dept_id=${deptId}`)
                .then(res => res.json())
                .then(beds => {
                    let options = '<option value="">No bed assigned</option>';
                    beds.forEach(bed => {
                        options += `<option value="${bed.id}">${bed.bed_number} (${bed.bed_type})</option>`;
                    });
                    document.getElementById('bed_id').innerHTML = options;
                });
        }
    </script>
</body>
</html>
