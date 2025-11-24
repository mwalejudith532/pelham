<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'admin') {
    redirect('../authentication/login.php');
}

// Get success/error messages
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Get all patients
try {
    $patients = $pdo->query("
        SELECT p.*, u.first_name, u.last_name, u.email, u.phone 
        FROM patients p 
        JOIN users u ON p.user_id = u.id 
        ORDER BY p.created_at DESC
    ")->fetchAll();
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>All Patients | Admin | Pelham Clinic</title>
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
        .patient-card {
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .patient-card:hover {
            border-color: #7FFFD4;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        /* Force button visibility */
        .btn-danger, .btn-info {
            display: inline-block !important;
            visibility: visible !important;
            opacity: 1 !important;
        }
        
        .action-buttons {
            min-width: 150px;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h2><i class="fas fa-users"></i> Patient Management</h2>
            <p>View and manage all registered patients - DELETE BUTTONS ENABLED</p>
        </div>

        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="content-card">
            <div class="alert alert-info d-flex justify-content-between align-items-center">
                <div>
                    <strong>Note:</strong> Each patient row has VIEW and DELETE buttons in the Actions column on the right.
                </div>
                <div>
                    <button class="btn btn-sm btn-info me-2"><i class="fas fa-eye"></i> Test View Button</button>
                    <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Test Delete Button</button>
                </div>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">
                    Registered Patients 
                    <span class="badge bg-primary"><?= count($patients) ?></span>
                </h5>
                <div>
                    <input type="text" id="searchPatient" class="form-control" placeholder="Search patients...">
                </div>
            </div>

            <?php if (empty($patients)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-users fa-4x text-muted mb-3"></i>
                    <p class="text-muted">No patients registered yet</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Patient #</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Gender</th>
                                <th>Date of Birth</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="patientTable">
                            <?php foreach ($patients as $patient): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($patient['patient_number']) ?></strong></td>
                                    <td><?= htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']) ?></td>
                                    <td><?= htmlspecialchars($patient['email']) ?></td>
                                    <td><?= htmlspecialchars($patient['phone']) ?></td>
                                    <td><?= ucfirst($patient['gender']) ?></td>
                                    <td><?= date('M d, Y', strtotime($patient['date_of_birth'])) ?></td>
                                    <td><?= date('M d, Y', strtotime($patient['created_at'])) ?></td>
                                    <td class="action-buttons" style="white-space: nowrap; min-width: 150px;">
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-info" 
                                                    onclick="viewPatient(<?= $patient['id'] ?>)" 
                                                    title="View Details">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger delete-btn" 
                                                    data-patient-id="<?= $patient['id'] ?>"
                                                    data-patient-name="<?= htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']) ?>"
                                                    data-patient-number="<?= htmlspecialchars($patient['patient_number']) ?>"
                                                    title="Delete Patient">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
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
        // Search functionality
        document.getElementById('searchPatient').addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#patientTable tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        function viewPatient(patientId) {
            alert('Patient details view coming soon. Patient ID: ' + patientId);
        }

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
