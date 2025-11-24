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

// Handle discharge
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['discharge_patient'])) {
    $discharge_type = $_POST['discharge_type'];
    $discharge_summary = $_POST['discharge_summary'];
    $final_diagnosis = $_POST['final_diagnosis'];
    $follow_up_instructions = $_POST['follow_up_instructions'] ?? '';
    $medications_prescribed = $_POST['medications_prescribed'] ?? '';
    
    $result = dischargePatient($admission_id, $discharge_type, $discharge_summary, 
                              $final_diagnosis, $follow_up_instructions, 
                              $medications_prescribed, $_SESSION['user_id']);
    
    if ($result['success']) {
        $_SESSION['message'] = '<div class="alert alert-success">Patient discharged successfully!</div>';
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
    <title>Discharge Patient | Pelham Clinic</title>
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
            <h2><i class="fas fa-sign-out-alt"></i> Discharge Patient</h2>
            <a href="admissions.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Admissions
            </a>
        </div>

        <?= $message ?>

        <div class="content-card">
            <div class="patient-info">
                <h5>Patient Information</h5>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Name:</strong> <?= htmlspecialchars($admission['patient_name']) ?></p>
                        <p><strong>Patient #:</strong> <?= htmlspecialchars($admission['patient_number']) ?></p>
                        <p><strong>Admission #:</strong> <?= htmlspecialchars($admission['admission_number']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Department:</strong> <?= htmlspecialchars($admission['department_name']) ?></p>
                        <?php if ($admission['bed_number']): ?>
                            <p><strong>Bed:</strong> <?= htmlspecialchars($admission['bed_number']) ?></p>
                        <?php endif; ?>
                        <p><strong>Attending Doctor:</strong> Dr. <?= htmlspecialchars($admission['doctor_name']) ?></p>
                        <p><strong>Admitted:</strong> <?= date('M d, Y h:i A', strtotime($admission['admission_date'])) ?></p>
                    </div>
                </div>
                <p><strong>Admission Reason:</strong> <?= htmlspecialchars($admission['reason']) ?></p>
            </div>

            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label>Discharge Type *</label>
                        <select name="discharge_type" class="form-control" required>
                            <option value="normal">Normal Discharge</option>
                            <option value="against_medical_advice">Against Medical Advice</option>
                            <option value="transfer">Transfer to Another Facility</option>
                            <option value="deceased">Deceased</option>
                        </select>
                    </div>
                    <div class="col-12 mb-3">
                        <label>Final Diagnosis *</label>
                        <textarea name="final_diagnosis" class="form-control" rows="3" required 
                                  placeholder="Enter the final diagnosis..."><?= htmlspecialchars($admission['diagnosis'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12 mb-3">
                        <label>Discharge Summary *</label>
                        <textarea name="discharge_summary" class="form-control" rows="4" required 
                                  placeholder="Summarize the patient's stay, treatment provided, and current condition..."></textarea>
                    </div>
                    <div class="col-12 mb-3">
                        <label>Follow-up Instructions</label>
                        <textarea name="follow_up_instructions" class="form-control" rows="3" 
                                  placeholder="Any follow-up appointments, care instructions, or precautions..."></textarea>
                    </div>
                    <div class="col-12 mb-3">
                        <label>Medications Prescribed</label>
                        <textarea name="medications_prescribed" class="form-control" rows="3" 
                                  placeholder="List medications prescribed at discharge with dosages and instructions..."></textarea>
                    </div>
                </div>
                
                <div class="text-end">
                    <a href="admissions.php" class="btn btn-secondary me-2">Cancel</a>
                    <button type="submit" name="discharge_patient" class="btn btn-warning">
                        <i class="fas fa-sign-out-alt"></i> Discharge Patient
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>