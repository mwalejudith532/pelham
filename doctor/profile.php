<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// === 1. AUTHENTICATION & AUTHORIZATION ===
if (!is_logged_in() || $_SESSION['role'] !== 'doctor') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];

// === 2. HANDLE FORM SUBMISSIONS ===
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $specialization = trim($_POST['specialization']);
    $license_number = trim($_POST['license_number']);
    
    try {
        // Update user table
        $stmt = $pdo->prepare("
            UPDATE users 
            SET first_name = ?, last_name = ?, email = ?, phone = ? 
            WHERE id = ?
        ");
        $stmt->execute([$first_name, $last_name, $email, $phone, $user_id]);
        
        // Update doctor table
        $stmt = $pdo->prepare("
            UPDATE doctors 
            SET specialization = ?, license_number = ? 
            WHERE user_id = ?
        ");
        $stmt->execute([$specialization, $license_number, $user_id]);
        
        $message = '<div class="alert alert-success">Profile updated successfully!</div>';
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Error updating profile. Please try again.</div>';
    }
}

// === 3. FETCH DOCTOR DATA ===
$stmt = $pdo->prepare("
    SELECT u.*, d.specialization, d.license_number, d.doctor_number
    FROM users u
    JOIN doctors d ON u.id = d.user_id
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$doctor = $stmt->fetch();

if (!$doctor) {
    session_destroy();
    redirect('../authentication/login.php');
}

date_default_timezone_set('Africa/Lusaka');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>My Profile | Doctor Portal</title>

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

        .profile-card {
            background: white;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .profile-header {
            background: linear-gradient(135deg, var(--info), #20c997);
            color: white;
            padding: 2rem;
            text-align: center;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 3rem;
        }

        .form-section {
            padding: 2rem;
        }

        .section-title {
            color: var(--dark);
            font-weight: 600;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--primary);
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(127, 255, 212, 0.25);
        }

        .btn-update {
            background: var(--success);
            color: white;
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 600;
            border: none;
        }

        .btn-update:hover {
            background: #218838;
            color: white;
        }

        .info-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Page Header -->
<div class="page-header text-center">
    <div class="container">
        <h2><i class="fas fa-user-edit"></i> My Profile</h2>
        <p class="lead">Manage your professional information</p>
    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            
            <?= $message ?>
            
            <div class="profile-card">
                <!-- Profile Header -->
                <div class="profile-header">
                    <div class="profile-avatar">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <h3><?= htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']) ?></h3>
                    <p class="mb-0"><?= htmlspecialchars($doctor['specialization'] ?? 'General Practitioner') ?></p>
                    <small>License: <?= htmlspecialchars($doctor['license_number'] ?? 'Not specified') ?></small>
                </div>
                
                <!-- Profile Form -->
                <div class="form-section">
                    <form method="POST">
                        <!-- Personal Information -->
                        <h5 class="section-title">
                            <i class="fas fa-user"></i> Personal Information
                        </h5>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">First Name</label>
                                    <input type="text" name="first_name" class="form-control" 
                                           value="<?= htmlspecialchars($doctor['first_name']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Last Name</label>
                                    <input type="text" name="last_name" class="form-control" 
                                           value="<?= htmlspecialchars($doctor['last_name']) ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" name="email" class="form-control" 
                                           value="<?= htmlspecialchars($doctor['email']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" name="phone" class="form-control" 
                                           value="<?= htmlspecialchars($doctor['phone'] ?? '') ?>" 
                                           placeholder="e.g., +260 97 123 4567">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Professional Information -->
                        <h5 class="section-title">
                            <i class="fas fa-stethoscope"></i> Professional Information
                        </h5>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Specialization</label>
                                    <select name="specialization" class="form-select">
                                        <option value="">Select Specialization</option>
                                        <option value="General Practitioner" <?= $doctor['specialization'] === 'General Practitioner' ? 'selected' : '' ?>>General Practitioner</option>
                                        <option value="Internal Medicine" <?= $doctor['specialization'] === 'Internal Medicine' ? 'selected' : '' ?>>Internal Medicine</option>
                                        <option value="Pediatrics" <?= $doctor['specialization'] === 'Pediatrics' ? 'selected' : '' ?>>Pediatrics</option>
                                        <option value="Cardiology" <?= $doctor['specialization'] === 'Cardiology' ? 'selected' : '' ?>>Cardiology</option>
                                        <option value="Dermatology" <?= $doctor['specialization'] === 'Dermatology' ? 'selected' : '' ?>>Dermatology</option>
                                        <option value="Orthopedics" <?= $doctor['specialization'] === 'Orthopedics' ? 'selected' : '' ?>>Orthopedics</option>
                                        <option value="Gynecology" <?= $doctor['specialization'] === 'Gynecology' ? 'selected' : '' ?>>Gynecology</option>
                                        <option value="Psychiatry" <?= $doctor['specialization'] === 'Psychiatry' ? 'selected' : '' ?>>Psychiatry</option>
                                        <option value="Surgery" <?= $doctor['specialization'] === 'Surgery' ? 'selected' : '' ?>>Surgery</option>
                                        <option value="Other" <?= $doctor['specialization'] === 'Other' ? 'selected' : '' ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">License Number</label>
                                    <input type="text" name="license_number" class="form-control" 
                                           value="<?= htmlspecialchars($doctor['license_number'] ?? '') ?>" 
                                           placeholder="e.g., MD12345">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Account Information (Read-only) -->
                        <h5 class="section-title">
                            <i class="fas fa-info-circle"></i> Account Information
                        </h5>
                        
                        <div class="info-card">
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-2"><strong>Account Created:</strong> <?= date('d M Y', strtotime($doctor['created_at'])) ?></p>
                                    <p class="mb-0"><strong>Doctor Number:</strong> <?= $doctor['doctor_number'] ?? 'Not assigned' ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-2"><strong>User ID:</strong> <?= $doctor['id'] ?></p>
                                    <p class="mb-0"><strong>Role:</strong> Doctor</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-center">
                            <button type="submit" class="btn btn-update">
                                <i class="fas fa-save"></i> Update Profile
                            </button>
                        </div>
                    </form>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>