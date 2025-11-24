<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';
require_once '../includes/adt-functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

$message = '';
$admission_id = $_GET['id'] ?? null;

if (!$admission_id) {
    redirect('admissions.php');
}

// Get admission details
$stmt = $conn->prepare("
    SELECT a.*, 
           CONCAT(u.first_name, ' ', u.last_name) as patient_name,
           p.patient_number,
           d.name as department_name,
           b.bed_number,
           CONCAT(doc.first_name, ' ', doc.last_name) as doctor_name
    FROM admissions a
    JOIN patients p ON a.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN departments d ON a.department_id = d.id
    LEFT JOIN beds b ON a.bed_id = b.id
    JOIN doctors doc ON a.attending_doctor_id = doc.id
    JOIN users docu ON doc.user_id = docu.id
    WHERE a.id = ? AND a.status = 'admitted'
");
$stmt->bind_param("i", $admission_id);
$stmt->execute();
$admission = $stmt->get_result()->fetch_assoc();

if (!$admission) {
    redirect('admissions.php');
}

// Get departments (excluding current one)
$stmt = $conn->prepare("SELECT * FROM departments WHERE id != ? ORDER BY name");
$stmt->bind_param("i", $admission['department_id']);
$stmt->execute();
$departments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle transfer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transfer_patient'])) {
    $to_department_id = $_POST['to_department_id'];
    $to_bed_id = !empty($_POST['to_bed_id']) ? $_POST['to_bed_id'] : null;
    $reason = $_POST['reason'];
    
    $result = transferPatient($admission_id, $to_department_id, $to_bed_id, $reason, $_SESSION['user_id']);
    
    if ($result['success']) {
        $_SESSION['message'] = '<div class="alert alert-success">Patient transferred successfully!</div>';
        redirect('admissions.php');
    } else {
        $message = '<div class="alert alert-danger">Error: ' . $result['error'] . '</div>';
    }
}

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Patient | Pelham Clinic</title>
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
        .patient-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h2><i class="fas fa-exchange-alt"></i> Transfer Patient</h2>
            <a href="admissions.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Admissions
            </a>
        </div>

        <?= $message ?>

        <div class="content-card">
            <div class="patient-info">
                <h5>Current Patient Information</h5>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Name:</strong> <?= htmlspecialchars($admission['patient_name']) ?></p>
                        <p><strong>Patient #:</strong> <?= htmlspecialchars($admission['patient_number']) ?></p>
                        <p><strong>Admission #:</strong> <?= htmlspecialchars($admission['admission_number']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Current Department:</strong> <?= htmlspecialchars($admission['department_name']) ?></p>
                        <?php if ($admission['bed_number']): ?>
                            <p><strong>Current Bed:</strong> <?= htmlspecialchars($admission['bed_number']) ?></p>
                        <?php endif; ?>
                        <p><strong>Attending Doctor:</strong> Dr. <?= htmlspecialchars($admission['doctor_name']) ?></p>
                        <p><strong>Admitted:</strong> <?= date('M d, Y h:i A', strtotime($admission['admission_date'])) ?></p>
                    </div>
                </div>
            </div>

            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label>Transfer To Department *</label>
                        <select name="to_department_id" id="to_department_id" class="form-control" required onchange="loadBeds(this.value)">
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= $dept['id'] ?>">
                                    <?= htmlspecialchars($dept['name']) ?> (<?= $dept['available_beds'] ?> beds available)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Assign Bed (Optional)</label>
                        <select name="to_bed_id" id="to_bed_id" class="form-control">
                            <option value="">No bed assigned</option>
                        </select>
                    </div>
                    <div class="col-12 mb-3">
                        <label>Reason for Transfer *</label>
                        <textarea name="reason" class="form-control" rows="4" required 
                                  placeholder="Explain the medical reason for transferring this patient..."></textarea>
                    </div>
                </div>
                
                <div class="text-end">
                    <a href="admissions.php" class="btn btn-secondary me-2">Cancel</a>
                    <button type="submit" name="transfer_patient" class="btn btn-info">
                        <i class="fas fa-exchange-alt"></i> Transfer Patient
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function loadBeds(deptId) {
            if (!deptId) {
                document.getElementById('to_bed_id').innerHTML = '<option value="">No bed assigned</option>';
                return;
            }
            
            fetch(`get-available-beds.php?dept_id=${deptId}`)
                .then(res => res.json())
                .then(beds => {
                    let options = '<option value="">No bed assigned</option>';
                    beds.forEach(bed => {
                        options += `<option value="${bed.id}">${bed.bed_number} (${bed.bed_type})</option>`;
                    });
                    document.getElementById('to_bed_id').innerHTML = options;
                });
        }
    </script>
</body>
</html>