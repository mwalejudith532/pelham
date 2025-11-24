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

// === 2.1 MEDICATION DATABASE BY SPECIALIZATION ===
$medications_by_specialty = [
    'General Practice' => [
        ['name' => 'Paracetamol (Acetaminophen)', 'dosages' => ['500mg', '1000mg'], 'frequency' => 'Every 6-8 hours'],
        ['name' => 'Ibuprofen', 'dosages' => ['200mg', '400mg', '600mg'], 'frequency' => 'Every 6-8 hours'],
        ['name' => 'Amoxicillin', 'dosages' => ['250mg', '500mg', '875mg'], 'frequency' => 'Every 8-12 hours'],
        ['name' => 'Metformin', 'dosages' => ['500mg', '850mg', '1000mg'], 'frequency' => 'Once or twice daily'],
        ['name' => 'Amlodipine', 'dosages' => ['5mg', '10mg'], 'frequency' => 'Once daily'],
        ['name' => 'Omeprazole', 'dosages' => ['20mg', '40mg'], 'frequency' => 'Once daily'],
        ['name' => 'Cetirizine', 'dosages' => ['10mg'], 'frequency' => 'Once daily'],
        ['name' => 'Azithromycin', 'dosages' => ['250mg', '500mg'], 'frequency' => 'Once daily']
    ],
    'Pediatrics' => [
        ['name' => 'Paracetamol Syrup', 'dosages' => ['120mg/5ml', '250mg/5ml'], 'frequency' => 'Every 4-6 hours'],
        ['name' => 'Ibuprofen Suspension', 'dosages' => ['100mg/5ml'], 'frequency' => 'Every 6-8 hours'],
        ['name' => 'Amoxicillin Suspension', 'dosages' => ['125mg/5ml', '250mg/5ml'], 'frequency' => 'Every 8 hours'],
        ['name' => 'Salbutamol Inhaler', 'dosages' => ['100mcg'], 'frequency' => '1-2 puffs as needed'],
        ['name' => 'Cetirizine Syrup', 'dosages' => ['5mg/5ml'], 'frequency' => 'Once daily'],
        ['name' => 'Zinc Sulfate', 'dosages' => ['20mg'], 'frequency' => 'Once daily'],
        ['name' => 'Vitamin D3 Drops', 'dosages' => ['400IU', '800IU'], 'frequency' => 'Once daily']
    ],
    'Cardiology' => [
        ['name' => 'Atorvastatin', 'dosages' => ['10mg', '20mg', '40mg', '80mg'], 'frequency' => 'Once daily at night'],
        ['name' => 'Aspirin', 'dosages' => ['75mg', '100mg'], 'frequency' => 'Once daily'],
        ['name' => 'Metoprolol', 'dosages' => ['25mg', '50mg', '100mg'], 'frequency' => 'Once or twice daily'],
        ['name' => 'Lisinopril', 'dosages' => ['5mg', '10mg', '20mg'], 'frequency' => 'Once daily'],
        ['name' => 'Furosemide', 'dosages' => ['20mg', '40mg', '80mg'], 'frequency' => 'Once or twice daily'],
        ['name' => 'Clopidogrel', 'dosages' => ['75mg'], 'frequency' => 'Once daily'],
        ['name' => 'Warfarin', 'dosages' => ['2mg', '5mg'], 'frequency' => 'Once daily'],
        ['name' => 'Digoxin', 'dosages' => ['0.125mg', '0.25mg'], 'frequency' => 'Once daily']
    ],
    'Orthopedics' => [
        ['name' => 'Diclofenac', 'dosages' => ['50mg', '75mg'], 'frequency' => 'Twice or thrice daily'],
        ['name' => 'Naproxen', 'dosages' => ['250mg', '500mg'], 'frequency' => 'Twice daily'],
        ['name' => 'Tramadol', 'dosages' => ['50mg', '100mg'], 'frequency' => 'Every 4-6 hours'],
        ['name' => 'Calcium + Vitamin D', 'dosages' => ['500mg + 400IU'], 'frequency' => 'Once or twice daily'],
        ['name' => 'Methocarbamol', 'dosages' => ['500mg', '750mg'], 'frequency' => 'Three times daily'],
        ['name' => 'Celecoxib', 'dosages' => ['100mg', '200mg'], 'frequency' => 'Once or twice daily'],
        ['name' => 'Prednisolone', 'dosages' => ['5mg', '10mg', '20mg'], 'frequency' => 'Once daily']
    ],
    'Dermatology' => [
        ['name' => 'Hydrocortisone Cream', 'dosages' => ['1%', '2.5%'], 'frequency' => 'Apply twice daily'],
        ['name' => 'Clotrimazole Cream', 'dosages' => ['1%'], 'frequency' => 'Apply twice daily'],
        ['name' => 'Doxycycline', 'dosages' => ['50mg', '100mg'], 'frequency' => 'Once or twice daily'],
        ['name' => 'Isotretinoin', 'dosages' => ['10mg', '20mg', '40mg'], 'frequency' => 'Once or twice daily'],
        ['name' => 'Fluconazole', 'dosages' => ['150mg'], 'frequency' => 'Once weekly'],
        ['name' => 'Betamethasone Cream', 'dosages' => ['0.1%'], 'frequency' => 'Apply once or twice daily'],
        ['name' => 'Mupirocin Ointment', 'dosages' => ['2%'], 'frequency' => 'Apply three times daily']
    ],
    'Obstetrics & Gynecology' => [
        ['name' => 'Folic Acid', 'dosages' => ['400mcg', '5mg'], 'frequency' => 'Once daily'],
        ['name' => 'Iron + Folic Acid', 'dosages' => ['60mg + 400mcg'], 'frequency' => 'Once daily'],
        ['name' => 'Progesterone', 'dosages' => ['200mg', '400mg'], 'frequency' => 'Once or twice daily'],
        ['name' => 'Misoprostol', 'dosages' => ['200mcg'], 'frequency' => 'As directed'],
        ['name' => 'Clomiphene', 'dosages' => ['50mg', '100mg'], 'frequency' => 'Once daily for 5 days'],
        ['name' => 'Metronidazole', 'dosages' => ['400mg', '500mg'], 'frequency' => 'Twice or thrice daily'],
        ['name' => 'Calcium Carbonate', 'dosages' => ['500mg', '1000mg'], 'frequency' => 'Once or twice daily']
    ],
    'Psychiatry' => [
        ['name' => 'Sertraline', 'dosages' => ['25mg', '50mg', '100mg'], 'frequency' => 'Once daily'],
        ['name' => 'Fluoxetine', 'dosages' => ['10mg', '20mg', '40mg'], 'frequency' => 'Once daily'],
        ['name' => 'Escitalopram', 'dosages' => ['5mg', '10mg', '20mg'], 'frequency' => 'Once daily'],
        ['name' => 'Lorazepam', 'dosages' => ['0.5mg', '1mg', '2mg'], 'frequency' => 'As needed'],
        ['name' => 'Diazepam', 'dosages' => ['2mg', '5mg', '10mg'], 'frequency' => 'As needed'],
        ['name' => 'Risperidone', 'dosages' => ['1mg', '2mg', '3mg'], 'frequency' => 'Once or twice daily'],
        ['name' => 'Lithium Carbonate', 'dosages' => ['300mg', '400mg'], 'frequency' => 'Twice daily']
    ],
    'Surgery' => [
        ['name' => 'Cefazolin', 'dosages' => ['1g', '2g'], 'frequency' => 'Pre-operative single dose'],
        ['name' => 'Morphine', 'dosages' => ['10mg', '15mg'], 'frequency' => 'Every 4-6 hours'],
        ['name' => 'Ondansetron', 'dosages' => ['4mg', '8mg'], 'frequency' => 'Every 8 hours'],
        ['name' => 'Enoxaparin', 'dosages' => ['40mg', '60mg'], 'frequency' => 'Once daily subcutaneous'],
        ['name' => 'Ciprofloxacin', 'dosages' => ['500mg', '750mg'], 'frequency' => 'Twice daily'],
        ['name' => 'Metronidazole', 'dosages' => ['400mg', '500mg'], 'frequency' => 'Three times daily'],
        ['name' => 'Paracetamol IV', 'dosages' => ['1g'], 'frequency' => 'Every 6 hours']
    ]
];

// Get medications for current doctor's specialization
$doctor_medications = $medications_by_specialty[$specialization] ?? $medications_by_specialty['General Practice'];

// === 3. HANDLE FORM SUBMISSIONS ===
$message = '';

// Add Prescription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_prescription'])) {
    $patient_id = (int)$_POST['patient_id'];
    $medication = trim($_POST['medication']);
    $dosage = trim($_POST['dosage']);
    $frequency = trim($_POST['frequency']);
    $duration = trim($_POST['duration']);
    $instructions = trim($_POST['instructions']);
    
    // For now, we'll store prescriptions in the treatment_plans table with a specific format
    $prescription_plan = "PRESCRIPTION:\nMedication: $medication\nDosage: $dosage\nFrequency: $frequency\nDuration: $duration\nInstructions: $instructions";
    
    $stmt = $pdo->prepare("
        INSERT INTO treatment_plans (patient_id, plan, start_date, end_date, created_by) 
        VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), ?)
    ");
    $success = $stmt->execute([$patient_id, $prescription_plan, $user_id]);
    
    if ($success) {
        $message = '<div class="alert alert-success">Prescription added successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Failed to add prescription.</div>';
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

// === 5. FETCH PRESCRIPTIONS FOR SELECTED PATIENT ===
$selected_patient = $_GET['patient'] ?? '';
$prescriptions = [];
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
    
    // Get prescriptions (stored as treatment plans starting with "PRESCRIPTION:")
    $stmt = $pdo->prepare("
        SELECT tp.*, CONCAT(u.first_name, ' ', u.last_name) AS created_by_name
        FROM treatment_plans tp
        LEFT JOIN users u ON tp.created_by = u.id
        WHERE tp.patient_id = ? AND tp.plan LIKE 'PRESCRIPTION:%'
        ORDER BY tp.created_at DESC
    ");
    $stmt->execute([$selected_patient]);
    $prescriptions = $stmt->fetchAll();
}

date_default_timezone_set('Africa/Lusaka');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Prescriptions | Doctor Portal</title>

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

        .prescriptions-card {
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

        .prescription-item {
            border: 1px solid #eee;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            background: linear-gradient(135deg, #fff, #f8f9fa);
        }

        .prescription-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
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

        .prescription-header {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 1rem;
            border-radius: 8px;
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
        <h2><i class="fas fa-prescription-bottle-alt"></i> Prescriptions</h2>
        <p class="lead">Manage patient prescriptions and medications</p>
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
                            <i class="fas fa-search"></i> View Prescriptions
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
                            <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#prescriptionModal">
                                <i class="fas fa-plus"></i> Add Prescription
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="prescriptions-card">
                    <div class="card-body p-4">
                        <h5 class="mb-4"><i class="fas fa-pills"></i> Patient Prescriptions</h5>
                        
                        <?php if ($prescriptions): ?>
                            <?php foreach ($prescriptions as $prescription): ?>
                                <?php
                                // Parse prescription data
                                $prescription_text = $prescription['plan'];
                                $lines = explode("\n", $prescription_text);
                                $medication = $dosage = $frequency = $duration = $instructions = '';
                                
                                foreach ($lines as $line) {
                                    if (strpos($line, 'Medication:') !== false) {
                                        $medication = trim(str_replace('Medication:', '', $line));
                                    } elseif (strpos($line, 'Dosage:') !== false) {
                                        $dosage = trim(str_replace('Dosage:', '', $line));
                                    } elseif (strpos($line, 'Frequency:') !== false) {
                                        $frequency = trim(str_replace('Frequency:', '', $line));
                                    } elseif (strpos($line, 'Duration:') !== false) {
                                        $duration = trim(str_replace('Duration:', '', $line));
                                    } elseif (strpos($line, 'Instructions:') !== false) {
                                        $instructions = trim(str_replace('Instructions:', '', $line));
                                    }
                                }
                                ?>
                                <div class="prescription-item">
                                    <div class="prescription-header">
                                        <h6 class="mb-0"><i class="fas fa-prescription"></i> <?= htmlspecialchars($medication) ?></h6>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p class="mb-2"><strong>Dosage:</strong> <?= htmlspecialchars($dosage) ?></p>
                                            <p class="mb-2"><strong>Frequency:</strong> <?= htmlspecialchars($frequency) ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p class="mb-2"><strong>Duration:</strong> <?= htmlspecialchars($duration) ?></p>
                                            <p class="mb-2"><strong>Instructions:</strong> <?= htmlspecialchars($instructions) ?></p>
                                        </div>
                                    </div>
                                    <small class="text-muted">
                                        <i class="fas fa-user-md"></i>
                                        Prescribed by: <?= htmlspecialchars($prescription['created_by_name'] ?? 'Unknown') ?> |
                                        <i class="fas fa-clock"></i>
                                        <?= date('d M Y h:i A', strtotime($prescription['created_at'])) ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-prescription-bottle"></i>
                                <h5>No Prescriptions</h5>
                                <p>No prescriptions have been written for this patient yet.</p>
                                <button class="btn btn-add" data-bs-toggle="modal" data-bs-target="#prescriptionModal">
                                    <i class="fas fa-plus"></i> Add Prescription
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="prescriptions-card">
                    <div class="empty-state">
                        <i class="fas fa-user-injured"></i>
                        <h5>Select a Patient</h5>
                        <p>Choose a patient from the dropdown above to view their prescriptions.</p>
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

<!-- Add Prescription Modal -->
<div class="modal fade" id="prescriptionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add Prescription</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="patient_id" value="<?= $selected_patient ?>">
                    
                    <div class="alert alert-info">
                        <small><i class="fas fa-info-circle"></i> Showing common medications for <strong><?= htmlspecialchars($specialization) ?></strong></small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Medication Name *</label>
                                <select name="medication" id="medicationSelect" class="form-select" required onchange="updateDosages()">
                                    <option value="">-- Select Medication --</option>
                                    <?php foreach ($doctor_medications as $index => $med): ?>
                                        <option value="<?= htmlspecialchars($med['name']) ?>" data-index="<?= $index ?>">
                                            <?= htmlspecialchars($med['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="custom">-- Custom Medication --</option>
                                </select>
                                <input type="text" id="customMedication" class="form-control mt-2" style="display:none;" placeholder="Enter custom medication name">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Dosage *</label>
                                <select name="dosage" id="dosageSelect" class="form-select" required>
                                    <option value="">-- Select medication first --</option>
                                </select>
                                <input type="text" id="customDosage" class="form-control mt-2" style="display:none;" placeholder="Enter custom dosage">
                                <small class="text-muted" id="frequencyHint"></small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Frequency</label>
                                <select name="frequency" class="form-select" required>
                                    <option value="">Select frequency</option>
                                    <option value="Once daily">Once daily</option>
                                    <option value="Twice daily">Twice daily</option>
                                    <option value="Three times daily">Three times daily</option>
                                    <option value="Four times daily">Four times daily</option>
                                    <option value="Every 4 hours">Every 4 hours</option>
                                    <option value="Every 6 hours">Every 6 hours</option>
                                    <option value="Every 8 hours">Every 8 hours</option>
                                    <option value="As needed">As needed</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Duration</label>
                                <select name="duration" class="form-select" required>
                                    <option value="">Select duration</option>
                                    <option value="3 days">3 days</option>
                                    <option value="5 days">5 days</option>
                                    <option value="7 days">7 days</option>
                                    <option value="10 days">10 days</option>
                                    <option value="14 days">14 days</option>
                                    <option value="21 days">21 days</option>
                                    <option value="30 days">30 days</option>
                                    <option value="Until finished">Until finished</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Special Instructions</label>
                        <textarea name="instructions" class="form-control" rows="3" placeholder="e.g., Take with food, avoid alcohol, etc."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_prescription" class="btn btn-success">Add Prescription</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Medication database for JavaScript
const medications = <?= json_encode($doctor_medications) ?>;

function updateDosages() {
    const medSelect = document.getElementById('medicationSelect');
    const dosageSelect = document.getElementById('dosageSelect');
    const frequencyHint = document.getElementById('frequencyHint');
    const customMed = document.getElementById('customMedication');
    const customDose = document.getElementById('customDosage');
    
    const selectedValue = medSelect.value;
    const selectedIndex = medSelect.options[medSelect.selectedIndex].dataset.index;
    
    // Handle custom medication
    if (selectedValue === 'custom') {
        customMed.style.display = 'block';
        customMed.required = true;
        customDose.style.display = 'block';
        customDose.required = true;
        dosageSelect.style.display = 'none';
        dosageSelect.required = false;
        frequencyHint.textContent = '';
        return;
    } else {
        customMed.style.display = 'none';
        customMed.required = false;
        customDose.style.display = 'none';
        customDose.required = false;
        dosageSelect.style.display = 'block';
        dosageSelect.required = true;
    }
    
    // Clear dosage options
    dosageSelect.innerHTML = '<option value="">-- Select dosage --</option>';
    frequencyHint.textContent = '';
    
    if (selectedIndex !== undefined && medications[selectedIndex]) {
        const med = medications[selectedIndex];
        
        // Add dosage options
        med.dosages.forEach(dosage => {
            const option = document.createElement('option');
            option.value = dosage;
            option.textContent = dosage;
            dosageSelect.appendChild(option);
        });
        
        // Show frequency hint
        frequencyHint.textContent = 'Typical: ' + med.frequency;
    }
}

// Handle form submission for custom medication
document.querySelector('form[name="add_prescription"]')?.addEventListener('submit', function(e) {
    const medSelect = document.getElementById('medicationSelect');
    const customMed = document.getElementById('customMedication');
    const customDose = document.getElementById('customDosage');
    
    if (medSelect.value === 'custom') {
        // Replace hidden field values with custom inputs
        medSelect.value = customMed.value;
        document.querySelector('select[name="dosage"]').value = customDose.value;
    }
});
</script>
</body>
</html>