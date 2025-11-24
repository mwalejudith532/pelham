<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// === 1. AUTHENTICATION & AUTHORIZATION ===
if (!is_logged_in() || $_SESSION['role'] !== 'doctor') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];

// === 2. FETCH DOCTOR DATA ===
// Use user_id directly since appointments.doctor_id references users.id
$doctor_id = $user_id;

// === 3. FETCH PATIENTS ===
$search = $_GET['search'] ?? '';
$search_condition = '';
$params = [$doctor_id];

if ($search) {
    $search_condition = "AND (CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR p.patient_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare("
    SELECT DISTINCT p.*, 
           CONCAT(u.first_name, ' ', u.last_name) AS patient_name,
           u.email, u.phone,
           COUNT(a.id) as appointment_count,
           MAX(a.appointment_date) as last_appointment
    FROM patients p
    JOIN users u ON p.user_id = u.id
    JOIN appointments a ON p.id = a.patient_id
    WHERE a.doctor_id = ? $search_condition
    GROUP BY p.id
    ORDER BY last_appointment DESC
");
$stmt->execute($params);
$patients = $stmt->fetchAll();

date_default_timezone_set('Africa/Lusaka');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>My Patients | Doctor Portal</title>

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

        .patients-card {
            background: white;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: visible;
        }

        .search-bar {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }

        .patient-item {
            border: 1px solid #eee;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .patient-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .patient-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--dark);
            font-weight: bold;
            font-size: 1.2rem;
        }

        .btn-action {
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 0.85rem;
            margin-right: 5px;
        }

        .stats-badge {
            background: #e9ecef;
            color: var(--dark);
            padding: 4px 8px;
            border-radius: 50px;
            font-size: 0.8rem;
            margin-right: 8px;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--secondary);
        }

        .empty-state i {
            font-size: 4rem;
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
        <h2><i class="fas fa-users"></i> My Patients</h2>
        <p class="lead">Manage your patient records and history</p>
    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-12">
            
            <!-- Search Bar -->
            <div class="search-bar">
                <form method="GET" class="row g-3">
                    <div class="col-md-10">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Search patients by name or ID..." 
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="patients-card">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0">
                            <i class="fas fa-list"></i> Patient List 
                            <span class="badge bg-primary"><?= count($patients) ?></span>
                        </h5>
                        <?php if ($search): ?>
                            <a href="patients.php" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-times"></i> Clear Search
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if ($patients): ?>
                        <?php foreach ($patients as $patient): ?>
                            <div class="patient-item">
                                <div class="row align-items-center">
                                    <div class="col-md-1">
                                        <div class="patient-avatar">
                                            <?= strtoupper(substr($patient['patient_name'], 0, 2)) ?>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <div class="fw-bold text-primary">
                                            <?= htmlspecialchars($patient['patient_name']) ?>
                                        </div>
                                        <div class="text-muted small">
                                            ID: <?= htmlspecialchars($patient['patient_number']) ?>
                                        </div>
                                        <div class="text-muted small">
                                            <i class="fas fa-birthday-cake"></i> 
                                            <?= date('d M Y', strtotime($patient['date_of_birth'])) ?>
                                            (<?= date_diff(date_create($patient['date_of_birth']), date_create('today'))->y ?> years)
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-3">
                                        <div class="text-muted small">
                                            <i class="fas fa-envelope"></i> <?= htmlspecialchars($patient['email']) ?>
                                        </div>
                                        <?php if ($patient['phone']): ?>
                                            <div class="text-muted small">
                                                <i class="fas fa-phone"></i> <?= htmlspecialchars($patient['phone']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="text-muted small">
                                            <i class="fas fa-venus-mars"></i> <?= ucfirst($patient['gender']) ?>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-2">
                                        <div class="stats-badge">
                                            <i class="fas fa-calendar-check"></i> 
                                            <?= $patient['appointment_count'] ?> visits
                                        </div>
                                        <div class="text-muted small">
                                            Last: <?= $patient['last_appointment'] ? date('d M Y', strtotime($patient['last_appointment'])) : 'Never' ?>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-2 text-end">
                                        <button class="btn btn-info btn-action btn-sm" onclick="viewPatient(<?= $patient['id'] ?>)">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                        <button class="btn btn-primary btn-action btn-sm" onclick="viewHistory(<?= $patient['id'] ?>)">
                                            <i class="fas fa-history"></i> History
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-user-friends"></i>
                            <h5>No Patients Found</h5>
                            <p>
                                <?php if ($search): ?>
                                    No patients match your search criteria.
                                <?php else: ?>
                                    You haven't seen any patients yet.
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="index.php" class="text-muted">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Patient Details Modal -->
<div class="modal fade" id="patientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Patient Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="patientDetails">
                <!-- Patient details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function viewPatient(patientId) {
    // You can implement patient details view here
    alert('View patient details for ID: ' + patientId);
}

function viewHistory(patientId) {
    // Redirect to medical records page with patient filter
    window.location.href = 'medical-records.php?patient=' + patientId;
}
</script>
</body>
</html>