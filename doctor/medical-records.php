<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// === 1. AUTHENTICATION & AUTHORIZATION ===
if (!is_logged_in() || $_SESSION['role'] !== 'doctor') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];

// === 2. FETCH DOCTOR DATA ===
$stmt = $pdo->prepare("SELECT id, specialization FROM doctors WHERE user_id = ?");
$stmt->execute([$user_id]);
$doctor = $stmt->fetch();

if (!$doctor) {
    session_destroy();
    redirect('../authentication/login.php');
}

$doctor_id = $doctor['id'];
$specialization = $doctor['specialization'];

// === 2.1 TREATMENT TEMPLATES BY SPECIALIZATION ===
$treatment_templates = [
    'General Practice' => [
        'Routine Health Checkup - Annual physical examination and preventive care',
        'Common Cold/Flu Management - Rest, hydration, and symptomatic treatment',
        'Hypertension Management - Lifestyle modifications and medication monitoring',
        'Diabetes Management - Blood sugar monitoring, diet control, and medication',
        'Minor Injury Care - Wound cleaning, dressing, and pain management'
    ],
    'Pediatrics' => [
        'Well-Child Visit - Growth monitoring, developmental assessment, vaccinations',
        'Childhood Immunization Schedule - Age-appropriate vaccines',
        'Fever Management in Children - Temperature monitoring and antipyretics',
        'Asthma Management Plan - Inhaler use, trigger avoidance, action plan',
        'Nutritional Counseling - Age-appropriate diet and growth support'
    ],
    'Cardiology' => [
        'Hypertension Control - Medication, diet (low sodium), regular BP monitoring',
        'Post-MI Care - Cardiac rehabilitation, lifestyle changes, medications',
        'Heart Failure Management - Fluid restriction, diuretics, activity monitoring',
        'Arrhythmia Management - Medication, monitoring, lifestyle modifications',
        'Cholesterol Management - Statins, diet modification, exercise program'
    ],
    'Orthopedics' => [
        'Fracture Care - Immobilization, pain management, follow-up X-rays',
        'Post-Surgical Rehabilitation - Physical therapy, wound care, mobility exercises',
        'Arthritis Management - Pain control, joint protection, exercise program',
        'Sports Injury Recovery - RICE protocol, physical therapy, gradual return to activity',
        'Back Pain Management - Physical therapy, pain medication, posture correction'
    ],
    'Dermatology' => [
        'Acne Treatment - Topical medications, skincare routine, dietary advice',
        'Eczema Management - Moisturizers, topical steroids, trigger avoidance',
        'Psoriasis Treatment - Topical therapy, phototherapy, systemic medications',
        'Skin Infection Care - Antibiotics, wound care, hygiene measures',
        'Skin Cancer Follow-up - Regular monitoring, sun protection, self-examination'
    ],
    'Obstetrics & Gynecology' => [
        'Prenatal Care - Regular checkups, vitamins, ultrasounds, nutrition counseling',
        'Postpartum Care - Recovery monitoring, breastfeeding support, contraception',
        'Menstrual Disorder Management - Hormonal therapy, lifestyle modifications',
        'Menopause Management - Hormone therapy, symptom management, bone health',
        'Family Planning - Contraceptive counseling and management'
    ],
    'Psychiatry' => [
        'Depression Management - Antidepressants, psychotherapy, lifestyle changes',
        'Anxiety Disorder Treatment - Medication, CBT, relaxation techniques',
        'Bipolar Disorder Management - Mood stabilizers, therapy, routine maintenance',
        'ADHD Treatment Plan - Medication, behavioral therapy, educational support',
        'Substance Abuse Recovery - Detox support, counseling, support groups'
    ],
    'Surgery' => [
        'Pre-Operative Preparation - Lab tests, medical clearance, patient education',
        'Post-Operative Care - Wound care, pain management, activity restrictions',
        'Surgical Site Monitoring - Infection prevention, dressing changes',
        'Recovery and Rehabilitation - Physical therapy, gradual activity increase',
        'Follow-up Surgical Assessment - Healing evaluation, complication monitoring'
    ]
];

// Get templates for current doctor's specialization
$doctor_templates = $treatment_templates[$specialization] ?? $treatment_templates['General Practice'];

// === 3. HANDLE FORM SUBMISSIONS ===
$message = '';

// Delete Medical History
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_history'])) {
    $history_id = (int)$_POST['history_id'];
    $patient_id = (int)$_POST['patient'];
    
    $stmt = $pdo->prepare("DELETE FROM medical_history WHERE id = ?");
    $success = $stmt->execute([$history_id]);
    
    if ($success) {
        header("Location: medical-records.php?patient=$patient_id&msg=history_deleted");
        exit();
    } else {
        $message = '<div class="alert alert-danger">Failed to delete medical history.</div>';
    }
}

// Delete Treatment Plan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_treatment'])) {
    $treatment_id = (int)$_POST['treatment_id'];
    $patient_id = (int)$_POST['patient'];
    
    $stmt = $pdo->prepare("DELETE FROM treatment_plans WHERE id = ?");
    $success = $stmt->execute([$treatment_id]);
    
    if ($success) {
        header("Location: medical-records.php?patient=$patient_id&msg=treatment_deleted");
        exit();
    } else {
        $message = '<div class="alert alert-danger">Failed to delete treatment plan.</div>';
    }
}

// Display success messages from redirects
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'history_deleted') {
        $message = '<div class="alert alert-success">Medical history deleted successfully!</div>';
    } elseif ($_GET['msg'] === 'treatment_deleted') {
        $message = '<div class="alert alert-success">Treatment plan deleted successfully!</div>';
    }
}

// Add Medical History
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_history'])) {
    $patient_id = (int)$_POST['patient_id'];
    $condition_name = trim($_POST['condition_name']);
    $description = trim($_POST['description']);
    $diagnosis_date = $_POST['diagnosis_date'];
    
    $stmt = $pdo->prepare("
        INSERT INTO medical_history (patient_id, condition_name, description, diagnosis_date, recorded_by) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $success = $stmt->execute([$patient_id, $condition_name, $description, $diagnosis_date, $user_id]);
    
    if ($success) {
        $message = '<div class="alert alert-success">Medical history added successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Failed to add medical history.</div>';
    }
}

// Add Treatment Plan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_treatment'])) {
    $patient_id = (int)$_POST['patient_id'];
    $plan = trim($_POST['plan']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    $stmt = $pdo->prepare("
        INSERT INTO treatment_plans (patient_id, plan, start_date, end_date, created_by) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $success = $stmt->execute([$patient_id, $plan, $start_date, $end_date, $user_id]);
    
    if ($success) {
        $message = '<div class="alert alert-success">Treatment plan added successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Failed to add treatment plan.</div>';
    }
}

// === 4. FETCH PATIENTS ===
// Note: appointments.doctor_id references users.id, not doctors.id
$stmt = $pdo->prepare("
    SELECT DISTINCT p.id, p.patient_number,
           CONCAT(u.first_name, ' ', u.last_name) AS patient_name
    FROM patients p
    JOIN users u ON p.user_id = u.id
    JOIN appointments a ON p.id = a.patient_id
    WHERE a.doctor_id = ?
    ORDER BY patient_name
");
$stmt->execute([$user_id]); // Use user_id instead of doctor_id
$patients = $stmt->fetchAll();

// === 5. FETCH RECORDS FOR SELECTED PATIENT ===
$selected_patient = $_GET['patient'] ?? '';
$medical_history = [];
$treatment_plans = [];
$patient_info = null;

if ($selected_patient) {
    // Get patient info
    $stmt = $pdo->prepare("
        SELECT p.*, CONCAT(u.first_name, ' ', u.last_name) AS patient_name, u.email
        FROM patients p
        JOIN users u ON p.user_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$selected_patient]);
    $patient_info = $stmt->fetch();
    
    // Get medical history
    $stmt = $pdo->prepare("
        SELECT mh.*, CONCAT(u.first_name, ' ', u.last_name) AS recorded_by_name
        FROM medical_history mh
        LEFT JOIN users u ON mh.recorded_by = u.id
        WHERE mh.patient_id = ?
        ORDER BY mh.diagnosis_date DESC
    ");
    $stmt->execute([$selected_patient]);
    $medical_history = $stmt->fetchAll();
    
    // Get treatment plans
    $stmt = $pdo->prepare("
        SELECT tp.*, CONCAT(u.first_name, ' ', u.last_name) AS created_by_name
        FROM treatment_plans tp
        LEFT JOIN users u ON tp.created_by = u.id
        WHERE tp.patient_id = ?
        ORDER BY tp.start_date DESC
    ");
    $stmt->execute([$selected_patient]);
    $treatment_plans = $stmt->fetchAll();
}

date_default_timezone_set('Africa/Lusaka');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Medical Records | Doctor Portal</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

    <style>
        :root {
            --primary: #7FFFD4;
            --secondary: #808080;
            --dark: #2c3e50;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
        }

        * { 
            font-family: 'Poppins', sans-serif; 
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #f0f8ff, #e6f9f5);
            min-height: 100vh;
            padding-top: 20px;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary), #66f7c8);
            color: var(--dark);
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
        }

        .records-card {
            background: white;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: visible;
        }

        .patient-selector {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }

        .patient-info-card {
            background: linear-gradient(135deg, var(--info), #20c997);
            color: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .record-item {
            border: 1px solid #eee;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .record-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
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

        .btn-add {
            background: var(--success);
            color: white;
            border-radius: 50px;
            padding: 8px 20px;
            font-weight: 600;
        }

        .btn-add:hover {
            background: #218838;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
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
        <h2><i class="fas fa-file-medical-alt"></i> Medical Records</h2>
        <p class="lead">Manage patient medical history and treatment plans</p>
    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-12">
            
            <?= $message ?>
            
            <!-- Patient Selector -->
            <div class="patient-selector">
                <form method="GET" class="row g-3">
                    <div class="col-md-10">
                        <label class="form-label fw-bold">Select Patient</label>
                        <select name="patient" class="form-select" onchange="this.form.submit()">
                            <option value="">-- Choose a patient --</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?= $patient['id'] ?>" <?= $selected_patient == $patient['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($patient['patient_name']) ?> (<?= htmlspecialchars($patient['patient_number']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search"></i> View Records
                        </button>
                    </div>
                </form>
            </div>
            
            <?php if ($patient_info): ?>
                <!-- Patient Info -->
                <div class="patient-info-card">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h4 class="mb-1"><?= htmlspecialchars($patient_info['patient_name']) ?></h4>
                            <p class="mb-1">Patient ID: <?= htmlspecialchars($patient_info['patient_number']) ?></p>
                            <p class="mb-0">
                                <i class="fas fa-birthday-cake"></i> 
                                <?= date('d M Y', strtotime($patient_info['date_of_birth'])) ?>
                                (<?= date_diff(date_create($patient_info['date_of_birth']), date_create('today'))->y ?> years) |
                                <i class="fas fa-venus-mars"></i> <?= ucfirst($patient_info['gender']) ?>
                            </p>
                        </div>
                        <div class="col-md-4 text-end">
                            <button class="btn btn-light btn-sm me-2" data-bs-toggle="modal" data-bs-target="#historyModal">
                                <i class="fas fa-plus"></i> Add History
                            </button>
                            <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#treatmentModal">
                                <i class="fas fa-plus"></i> Add Treatment
                            </button>
                        </div>
                    </div>
                </div>
                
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
                        </ul>

                        <div class="tab-content" id="recordsTabContent">
                            <!-- Medical History -->
                            <div class="tab-pane fade show active" id="history" role="tabpanel">
                                <?php if ($medical_history): ?>
                                    <?php foreach ($medical_history as $record): ?>
                                        <div class="record-item">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-2 text-primary"><?= htmlspecialchars($record['condition_name']) ?></h6>
                                                    <p class="mb-2"><?= htmlspecialchars($record['description']) ?></p>
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar"></i> 
                                                        Diagnosed: <?= date('d M Y', strtotime($record['diagnosis_date'])) ?> |
                                                        <i class="fas fa-user-md"></i>
                                                        Recorded by: <?= htmlspecialchars($record['recorded_by_name'] ?? 'Unknown') ?> |
                                                        <i class="fas fa-clock"></i>
                                                        <?= date('d M Y h:i A', strtotime($record['recorded_at'])) ?>
                                                    </small>
                                                </div>
                                                <div>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this medical history record?');">
                                                        <input type="hidden" name="history_id" value="<?= $record['id'] ?>">
                                                        <input type="hidden" name="patient" value="<?= $selected_patient ?>">
                                                        <button type="submit" name="delete_history" class="btn btn-sm btn-outline-danger">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <i class="fas fa-notes-medical"></i>
                                        <h5>No Medical History</h5>
                                        <p>No medical history recorded for this patient yet.</p>
                                        <button class="btn btn-add" data-bs-toggle="modal" data-bs-target="#historyModal">
                                            <i class="fas fa-plus"></i> Add Medical History
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Treatment Plans -->
                            <div class="tab-pane fade" id="treatment" role="tabpanel">
                                <?php if ($treatment_plans): ?>
                                    <?php foreach ($treatment_plans as $plan): ?>
                                        <div class="record-item">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-2 text-success">Treatment Plan</h6>
                                                    <p class="mb-2"><?= htmlspecialchars($plan['plan']) ?></p>
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar-range"></i> 
                                                        <?= date('d M Y', strtotime($plan['start_date'])) ?> - 
                                                        <?= date('d M Y', strtotime($plan['end_date'])) ?> |
                                                        <i class="fas fa-user-md"></i>
                                                        Created by: <?= htmlspecialchars($plan['created_by_name'] ?? 'Unknown') ?>
                                                    </small>
                                                </div>
                                                <div>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this treatment plan?');">
                                                        <input type="hidden" name="treatment_id" value="<?= $plan['id'] ?>">
                                                        <input type="hidden" name="patient" value="<?= $selected_patient ?>">
                                                        <button type="submit" name="delete_treatment" class="btn btn-sm btn-outline-danger">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <i class="fas fa-clipboard-list"></i>
                                        <h5>No Treatment Plans</h5>
                                        <p>No treatment plans created for this patient yet.</p>
                                        <button class="btn btn-add" data-bs-toggle="modal" data-bs-target="#treatmentModal">
                                            <i class="fas fa-plus"></i> Add Treatment Plan
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="records-card">
                    <div class="empty-state">
                        <i class="fas fa-user-injured"></i>
                        <h5>Select a Patient</h5>
                        <p>Choose a patient from the dropdown above to view their medical records.</p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="text-center mt-4">
                <a href="index.php" class="text-muted">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Add Medical History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add Medical History</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="patient_id" value="<?= $selected_patient ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Condition/Diagnosis</label>
                        <input type="text" name="condition_name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Diagnosis Date</label>
                        <input type="date" name="diagnosis_date" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_history" class="btn btn-success">Add History</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Treatment Plan Modal -->
<div class="modal fade" id="treatmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add Treatment Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="patient_id" value="<?= $selected_patient ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Quick Templates (<?= htmlspecialchars($specialization) ?>)</label>
                        <select class="form-control" id="treatmentTemplate" onchange="applyTemplate()">
                            <option value="">-- Select a template or write custom plan --</option>
                            <?php foreach ($doctor_templates as $template): ?>
                                <option value="<?= htmlspecialchars($template) ?>"><?= htmlspecialchars(substr($template, 0, 50)) ?>...</option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Select a common treatment plan for your specialization</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Treatment Plan *</label>
                        <textarea name="plan" id="treatmentPlan" class="form-control" rows="4" required placeholder="Describe the treatment plan..."></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Start Date</label>
                                <input type="date" name="start_date" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">End Date</label>
                                <input type="date" name="end_date" class="form-control" required>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_treatment" class="btn btn-success">Add Treatment Plan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function applyTemplate() {
    const select = document.getElementById('treatmentTemplate');
    const textarea = document.getElementById('treatmentPlan');
    if (select.value) {
        textarea.value = select.value;
    }
}
</script>
</body>
</html>