<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

$message = '';

// Get success/error messages from session
if (isset($_SESSION['success_message'])) {
    $message = '<div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i>' . htmlspecialchars($_SESSION['success_message']) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $message = '<div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-2"></i>' . htmlspecialchars($_SESSION['error_message']) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    unset($_SESSION['error_message']);
}

// Handle patient registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_patient'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $dob = $_POST['date_of_birth'];
    $gender = $_POST['gender'];
    
    // Generate patient number
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(patient_number, 4) AS UNSIGNED)) as max_num FROM patients");
    $max_num = $stmt->fetch()['max_num'] ?? 0;
    $patient_number = 'PAT' . str_pad($max_num + 1, 5, '0', STR_PAD_LEFT);
    
    // Generate default password
    $default_password = 'patient' . rand(1000, 9999);
    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
    
    try {
        $pdo->beginTransaction();
        
        // Create user account
        $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, ?, 'patient')");
        $stmt->execute([$first_name, $last_name, $email, $hashed_password, $phone]);
        $user_id = $pdo->lastInsertId();
        
        // Create patient record
        $stmt = $pdo->prepare("INSERT INTO patients (user_id, patient_number, date_of_birth, gender) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $patient_number, $dob, $gender]);
        
        $pdo->commit();
        $message = '<div class="alert alert-success">Patient registered successfully!<br>Patient Number: <strong>' . $patient_number . '</strong><br>Default Password: <strong>' . $default_password . '</strong></div>';
    } catch (PDOException $e) {
        $pdo->rollBack();
        $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}

// Get all patients
$search = $_GET['search'] ?? '';
$query = "
    SELECT p.*, u.first_name, u.last_name, u.email, u.phone
    FROM patients p
    JOIN users u ON p.user_id = u.id
    WHERE 1=1
";

if ($search) {
    $query .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR p.patient_number LIKE ? OR u.phone LIKE ?)";
    $search_param = "%$search%";
    $stmt = $pdo->prepare($query . " ORDER BY p.created_at DESC");
    $stmt->execute([$search_param, $search_param, $search_param, $search_param, $search_param]);
} else {
    $stmt = $pdo->prepare($query . " ORDER BY p.created_at DESC LIMIT 50");
    $stmt->execute();
}

$patients = $stmt->fetchAll();

// Debug: Check if query is working
error_log("Patients query executed. Count: " . count($patients));
if (empty($patients)) {
    error_log("No patients found. Checking database...");
    $debug_stmt = $pdo->query("SELECT COUNT(*) as total FROM patients");
    $debug_total = $debug_stmt->fetch()['total'];
    error_log("Total patients in database: " . $debug_total);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients | Pelham Clinic</title>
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
        }
        .table th { background: #7FFFD4; color: #2c3e50; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h2><i class="fas fa-users"></i> Patient Management</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#registerModal">
                <i class="fas fa-user-plus"></i> Register New Patient
            </button>
        </div>

        <?= $message ?>

        <div class="content-card">
            <div class="row mb-4">
                <div class="col-md-6">
                    <form method="GET" class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="Search by name, email, phone, or patient number..." value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Search</button>
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Patient #</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>DOB</th>
                            <th>Gender</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($patients)): ?>
                            <tr><td colspan="7" class="text-center text-muted">No patients found</td></tr>
                        <?php else: ?>
                            <?php foreach ($patients as $patient): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($patient['patient_number']) ?></strong></td>
                                    <td><?= htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']) ?></td>
                                    <td><?= htmlspecialchars($patient['email']) ?></td>
                                    <td><?= htmlspecialchars($patient['phone'] ?? 'N/A') ?></td>
                                    <td><?= date('M d, Y', strtotime($patient['date_of_birth'])) ?></td>
                                    <td><?= ucfirst($patient['gender']) ?></td>
                                    <td style="white-space: nowrap;">
                                        <button type="button" class="btn btn-sm btn-danger delete-btn" 
                                                data-patient-id="<?= $patient['id'] ?>"
                                                data-patient-name="<?= htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']) ?>"
                                                data-patient-number="<?= htmlspecialchars($patient['patient_number']) ?>"
                                                title="Delete Patient">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Register Patient Modal -->
    <div class="modal fade" id="registerModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Register New Patient</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>First Name *</label>
                                <input type="text" name="first_name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Last Name *</label>
                                <input type="text" name="last_name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Email *</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Phone *</label>
                                <input type="tel" name="phone" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Date of Birth *</label>
                                <input type="date" name="date_of_birth" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Gender *</label>
                                <select name="gender" class="form-control" required>
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="register_patient" class="btn btn-primary">Register Patient</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle me-2"></i>Confirm Patient Deletion
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <strong>Warning:</strong> This action cannot be undone!
                    </div>
                    <p>Are you sure you want to delete this patient?</p>
                    <div class="card bg-light">
                        <div class="card-body">
                            <p class="mb-1"><strong>Patient Name:</strong> <span id="deletePatientName"></span></p>
                            <p class="mb-0"><strong>Patient Number:</strong> <span id="deletePatientNumber"></span></p>
                        </div>
                    </div>
                    <p class="text-danger mt-3 mb-0">
                        <small>
                            <i class="fas fa-info-circle me-1"></i>
                            This will permanently delete all patient records including appointments, medical history, prescriptions, and invoices.
                        </small>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Cancel
                    </button>
                    <form method="POST" action="delete-patient.php" id="deleteForm">
                        <input type="hidden" name="patient_id" id="deletePatientId">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash me-1"></i>Delete Patient
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Delete button event listeners
        document.addEventListener('DOMContentLoaded', function() {
            const deleteButtons = document.querySelectorAll('.delete-btn');
            
            deleteButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const patientId = this.getAttribute('data-patient-id');
                    const patientName = this.getAttribute('data-patient-name');
                    const patientNumber = this.getAttribute('data-patient-number');
                    
                    document.getElementById('deletePatientId').value = patientId;
                    document.getElementById('deletePatientName').textContent = patientName;
                    document.getElementById('deletePatientNumber').textContent = patientNumber;
                    
                    const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
                    modal.show();
                });
            });
        });
    </script>
</body>
</html>
