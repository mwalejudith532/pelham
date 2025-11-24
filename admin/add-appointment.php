<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// === 1. AUTHENTICATION & ROLE CHECK ===
if (!is_logged_in() || $_SESSION['role'] !== 'admin') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];

// === 2. FETCH ADMIN NAME ===
$stmt = $pdo->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$admin = $stmt->fetch();
$admin_name = $admin ? $admin['first_name'] . ' ' . $admin['last_name'] : 'Admin';

// === 3. FETCH DOCTORS ===
$doctors = $pdo->query("
    SELECT id, first_name, last_name 
    FROM users 
    WHERE role = 'doctor' 
    ORDER BY first_name
")->fetchAll();

// === 4. FETCH PATIENTS (for search) ===
$patients = $pdo->query("
    SELECT p.id, p.patient_number, u.first_name, u.last_name 
    FROM patients p
    JOIN users u ON p.user_id = u.id
    ORDER BY p.patient_number
")->fetchAll();

// === 5. HANDLE FORM SUBMISSION ===
$errors = [];
$success = false;

if ($_POST['submit'] ?? false) {
    $patient_id = (int)($_POST['patient_id'] ?? 0);
    $doctor_id = (int)($_POST['doctor_id'] ?? 0);
    $appointment_date = trim($_POST['appointment_date'] ?? '');
    $appointment_time = trim($_POST['appointment_time'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    // Combine date + time
    $datetime = $appointment_date . ' ' . $appointment_time;

    // Validate
    if ($patient_id <= 0) $errors[] = "Please select a patient.";
    if ($doctor_id <= 0) $errors[] = "Please select a doctor.";
    if (!strtotime($datetime)) $errors[] = "Invalid date or time.";
    if (strtotime($datetime) < time()) $errors[] = "Appointment cannot be in the past.";

    // Check if slot is free
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            SELECT id FROM appointments 
            WHERE doctor_id = ? 
            AND appointment_date = ? 
            AND status != 'cancelled'
        ");
        $stmt->execute([$doctor_id, $datetime]);
        if ($stmt->fetch()) {
            $errors[] = "Doctor is already booked at this time.";
        }
    }

    // Save
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO appointments 
            (patient_id, doctor_id, appointment_date, notes, status) 
            VALUES (?, ?, ?, ?, 'scheduled')
        ");
        $result = $stmt->execute([$patient_id, $doctor_id, $datetime, $notes]);

        if ($result) {
            log_activity($pdo, $user_id, "Created appointment for patient #$patient_id");
            $success = true;
        } else {
            $errors[] = "Failed to save appointment.";
        }
    }
}

// === 6. LIVE ZAMBIA TIME ===
date_default_timezone_set('Africa/Lusaka');
$zm_time = date('h:i A');
$zm_date = date('l, F j, Y');
$today = date('Y-m-d');
$now_time = date('H:i');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Add Appointment | Admin | Pelham Clinic</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
    <!-- Flatpickr for Date/Time -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <style>
        :root {
            --primary: #7FFFD4;
            --secondary: #808080;
            --dark: #2c3e50;
        }

        * { font-family: 'Poppins', sans-serif; }
        body {
            background: linear-gradient(135deg, #f0f8ff, #e6f9f5);
            min-height: 100vh;
            padding-top: 80px; /* Account for fixed navbar */
        }

        .navbar {
            background: var(--primary) !important;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary), #66f7c8);
            color: var(--dark);
            padding: 2rem 0;
            border-radius: 0 0 20px 20px;
        }

        .form-card {
            background: white;
            border-radius: 18px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        .live-clock {
            background: rgba(255,255,255,0.3);
            border-radius: 10px;
            padding: 6px 12px;
            font-size: 0.9rem;
            display: inline-block;
        }

        .patient-search {
            position: relative;
        }
        .patient-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }
        .patient-results.show { display: block; }
        .patient-item {
            padding: 0.5rem 1rem;
            cursor: pointer;
            border-bottom: 1px solid #eee;
        }
        .patient-item:hover {
            background: #f8f9fa;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="fas fa-user-shield text-info me-2"></i> Admin Portal
        </a>
        <div class="ms-auto d-flex align-items-center">

            <div class="dropdown">
                <a class="btn btn-outline-dark btn-sm dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                    <i class="fas fa-user"></i> <?= htmlspecialchars($admin_name) ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="profile.php"> Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="../authentication/logout.php"> Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<!-- Page Header -->
<div class="page-header text-center">
    <div class="container">
        <h2><i class="fas fa-calendar-plus"></i> Add New Appointment</h2>
        <p class="lead">Schedule a new patient appointment</p>

    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="form-card">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> Appointment created successfully!
                        <a href="appointments.php" class="alert-link">View all appointments</a>
                    </div>
                <?php endif; ?>

                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?= htmlspecialchars($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" id="apptForm">
                    <!-- Patient Search -->
                    <div class="mb-3 patient-search">
                        <label class="form-label">Patient <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="patientSearch" placeholder="Search by name or patient number..." autocomplete="off">
                        <input type="hidden" name="patient_id" id="patientId" required>
                        <div class="patient-results" id="patientResults"></div>
                    </div>

                    <!-- Doctor -->
                    <div class="mb-3">
                        <label class="form-label">Doctor <span class="text-danger">*</span></label>
                        <select name="doctor_id" class="form-select" required>
                            <option value="">— Select Doctor —</option>
                            <?php foreach ($doctors as $doc): ?>
                                <option value="<?= $doc['id'] ?>">
                                    Dr. <?= htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Date -->
                    <div class="mb-3">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" name="appointment_date" class="form-control" min="<?= $today ?>" required>
                    </div>

                    <!-- Time -->
                    <div class="mb-3">
                        <label class="form-label">Time <span class="text-danger">*</span></label>
                        <input type="time" name="appointment_time" class="form-control" min="08:00" max="17:00" required>
                    </div>

                    <!-- Notes -->
                    <div class="mb-3">
                        <label class="form-label">Notes (Optional)</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Reason for visit, symptoms, etc."></textarea>
                    </div>

                    <!-- Submit -->
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="appointments.php" class="btn btn-secondary me-md-2">Cancel</a>
                        <button type="submit" name="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Create Appointment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<footer class="bg-dark text-light text-center py-4 mt-5">
    <p class="mb-0">© 2025 Pelham Clinic ECMS | Woodlands, Lusaka, Zambia</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    // Live Clock (removed since live-time element doesn't exist)

    // Patient Search
    const searchInput = document.getElementById('patientSearch');
    const resultsDiv = document.getElementById('patientResults');
    const patientIdInput = document.getElementById('patientId');

    const patients = <?= json_encode($patients) ?>;

    searchInput.addEventListener('input', () => {
        const query = searchInput.value.trim().toLowerCase();
        resultsDiv.innerHTML = '';
        resultsDiv.classList.remove('show');

        if (!query) return;

        const matches = patients.filter(p => 
            p.patient_number.toLowerCase().includes(query) ||
            (p.first_name + ' ' + p.last_name).toLowerCase().includes(query)
        );

        if (matches.length === 0) {
            resultsDiv.innerHTML = '<div class="patient-item text-muted">No patients found</div>';
            resultsDiv.classList.add('show');
            return;
        }

        matches.forEach(p => {
            const item = document.createElement('div');
            item.className = 'patient-item';
            item.innerHTML = `<strong>#${p.patient_number}</strong> - ${p.first_name} ${p.last_name}`;
            item.onclick = () => {
                searchInput.value = `#${p.patient_number} - ${p.first_name} ${p.last_name}`;
                patientIdInput.value = p.id;
                resultsDiv.classList.remove('show');
            };
            resultsDiv.appendChild(item);
        });

        resultsDiv.classList.add('show');
    });

    // Hide results when clicking outside
    document.addEventListener('click', (e) => {
        if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
            resultsDiv.classList.remove('show');
        }
    });
</script>
</body>
</html>