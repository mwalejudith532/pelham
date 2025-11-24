<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'admin') {
    redirect('../authentication/login.php');
}

$message = '';

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_staff'])) {
    $user_id = $_POST['user_id'];
    $role = $_POST['role'];
    
    try {
        $pdo->beginTransaction();
        
        // Delete from role-specific table first
        if ($role === 'doctor') {
            $pdo->prepare("DELETE FROM doctors WHERE user_id = ?")->execute([$user_id]);
        }
        
        // Delete from users table
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
        
        $pdo->commit();
        $message = '<div class="alert alert-success">Staff member deleted successfully!</div>';
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = '<div class="alert alert-danger">Error deleting staff: ' . $e->getMessage() . '</div>';
    }
}

// Get all staff members
$doctors = $pdo->query("
    SELECT u.*, d.doctor_number, d.specialization, d.license_number 
    FROM users u 
    JOIN doctors d ON u.id = d.user_id 
    WHERE u.role = 'doctor' 
    ORDER BY u.first_name
")->fetchAll();

$receptionists = $pdo->query("
    SELECT * FROM users 
    WHERE role = 'receptionist' 
    ORDER BY first_name
")->fetchAll();

$pharmacists = $pdo->query("
    SELECT * FROM users 
    WHERE role = 'pharmacist' 
    ORDER BY first_name
")->fetchAll();

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff | Admin | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .staff-card {
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .staff-card:hover {
            border-color: #7FFFD4;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h2><i class="fas fa-users-cog"></i> Manage Staff</h2>
                <p>View and manage all staff members</p>
            </div>
            <div>
                <a href="add-doctor.php" class="btn btn-success me-2">
                    <i class="fas fa-user-md"></i> Add Doctor
                </a>
                <a href="add-receptionist.php" class="btn btn-info">
                    <i class="fas fa-desktop"></i> Add Receptionist
                </a>
            </div>
        </div>

        <!-- Doctors -->
        <div class="content-card">
            <h5 class="mb-4">
                <i class="fas fa-user-md text-success"></i> Doctors 
                <span class="badge bg-success"><?= count($doctors) ?></span>
            </h5>
            <?php if (empty($doctors)): ?>
                <p class="text-muted">No doctors registered yet.</p>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($doctors as $doctor): ?>
                        <div class="col-md-6">
                            <div class="staff-card">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1">
                                            Dr. <?= htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']) ?>
                                        </h6>
                                        <small class="text-muted">
                                            <i class="fas fa-id-badge"></i> <?= htmlspecialchars($doctor['doctor_number']) ?>
                                        </small>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-stethoscope"></i> <?= htmlspecialchars($doctor['specialization']) ?>
                                        </small>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-envelope"></i> <?= htmlspecialchars($doctor['email']) ?>
                                        </small>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-phone"></i> <?= htmlspecialchars($doctor['phone']) ?>
                                        </small>
                                    </div>
                                    <div>
                                        <button class="btn btn-sm btn-danger" onclick="confirmDelete('Dr. <?= htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']) ?>', <?= $doctor['id'] ?>, 'doctor')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Receptionists -->
        <div class="content-card">
            <h5 class="mb-4">
                <i class="fas fa-desktop text-info"></i> Receptionists 
                <span class="badge bg-info"><?= count($receptionists) ?></span>
            </h5>
            <?php if (empty($receptionists)): ?>
                <p class="text-muted">No receptionists registered yet.</p>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($receptionists as $receptionist): ?>
                        <div class="col-md-6">
                            <div class="staff-card">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1">
                                            <?= htmlspecialchars($receptionist['first_name'] . ' ' . $receptionist['last_name']) ?>
                                        </h6>
                                        <small class="text-muted">
                                            <i class="fas fa-envelope"></i> <?= htmlspecialchars($receptionist['email']) ?>
                                        </small>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-phone"></i> <?= htmlspecialchars($receptionist['phone']) ?>
                                        </small>
                                    </div>
                                    <div>
                                        <button class="btn btn-sm btn-danger" onclick="confirmDelete('<?= htmlspecialchars($receptionist['first_name'] . ' ' . $receptionist['last_name']) ?>', <?= $receptionist['id'] ?>, 'receptionist')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pharmacists -->
        <?php if (!empty($pharmacists)): ?>
        <div class="content-card">
            <h5 class="mb-4">
                <i class="fas fa-pills text-primary"></i> Pharmacists 
                <span class="badge bg-primary"><?= count($pharmacists) ?></span>
            </h5>
            <div class="row">
                <?php foreach ($pharmacists as $pharmacist): ?>
                    <div class="col-md-6">
                        <div class="staff-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1">
                                        <?= htmlspecialchars($pharmacist['first_name'] . ' ' . $pharmacist['last_name']) ?>
                                    </h6>
                                    <small class="text-muted">
                                        <i class="fas fa-envelope"></i> <?= htmlspecialchars($pharmacist['email']) ?>
                                    </small>
                                    <br>
                                    <small class="text-muted">
                                        <i class="fas fa-phone"></i> <?= htmlspecialchars($pharmacist['phone']) ?>
                                    </small>
                                </div>
                                <div>
                                    <button class="btn btn-sm btn-danger" onclick="confirmDelete('<?= htmlspecialchars($pharmacist['first_name'] . ' ' . $pharmacist['last_name']) ?>', <?= $pharmacist['id'] ?>, 'pharmacist')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


        <?php
        // Display messages
        if (isset($_SESSION['success_message'])) {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
            echo htmlspecialchars($_SESSION['success_message']);
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
            echo '</div>';
            unset($_SESSION['success_message']);
        }
        if (isset($_SESSION['error_message'])) {
            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
            echo htmlspecialchars($_SESSION['error_message']);
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
            echo '</div>';
            unset($_SESSION['error_message']);
        }
        ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmDelete(name, userId, role) {
            if (confirm('Are you sure you want to delete ' + name + '? This action cannot be undone.')) {
                window.location.href = 'delete-staff.php?id=' + userId + '&role=' + role;
            }
        }
    </script>
