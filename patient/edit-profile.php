<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'patient') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];

// === FETCH PATIENT DATA ===
$stmt = $pdo->prepare("
    SELECT p.*, u.first_name, u.last_name, u.email, u.phone 
    FROM patients p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.user_id = ?
");
$stmt->execute([$user_id]);
$patient = $stmt->fetch();

if (!$patient) {
    session_destroy();
    redirect('../authentication/pages/login.php');
}

// === UPLOAD CONFIG ===
$upload_dir = __DIR__ . '/../uploads/avatars/';  // Absolute path
$relative_path = 'uploads/avatars/';
$default_avatar = 'uploads/avatars/default.png';

// Create folder if missing
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
    // Set full permissions
    chmod($upload_dir, 0777);
}

// === HANDLE FORM ===
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $email      = trim($_POST['email']);
    $phone      = trim($_POST['phone'] ?? '');
    $address    = trim($_POST['address']);

    $avatar_path = $patient['avatar'] ?? $default_avatar;

    // === AVATAR UPLOAD ===
    if (!empty($_FILES['avatar']['name'])) {
        $file = $_FILES['avatar'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($ext, $allowed) && $file['size'] <= 2 * 1024 * 1024) {
            $filename = 'avatar_' . $user_id . '.' . $ext;
            $destination = $upload_dir . $filename;

            // Delete old avatar if exists and not default
            if ($patient['avatar'] && $patient['avatar'] !== $default_avatar && file_exists($upload_dir . basename($patient['avatar']))) {
                unlink($upload_dir . basename($patient['avatar']));
            }

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $avatar_path = $relative_path . $filename;
            } else {
                $message = '<div class="alert alert-danger">Upload failed. Check folder permissions.</div>';
            }
        } else {
            $message = '<div class="alert alert-warning">Invalid file. Use JPG/PNG/GIF ≤ 2MB.</div>';
        }
    }

    // === UPDATE DB ===
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ? WHERE id = ?");
        $stmt->execute([$first_name, $last_name, $email, $phone, $user_id]);

        $stmt = $pdo->prepare("UPDATE patients SET address = ?, avatar = ? WHERE user_id = ?");
        $stmt->execute([$address, $avatar_path, $user_id]);

        $pdo->commit();

        $message = '<div class="alert alert-success">Profile updated!</div>';

        // Refresh data
        $patient['first_name'] = $first_name;
        $patient['last_name'] = $last_name;
        $patient['email'] = $email;
        $patient['phone'] = $phone;
        $patient['address'] = $address;
        $patient['avatar'] = $avatar_path;
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}

date_default_timezone_set('Africa/Lusaka');
$zm_time = date('H:i');
$zm_date = date('l, F j, Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Edit Profile | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
    <style>
        :root {
            --primary: #7FFFD4;
            --secondary: #808080;
            --dark: #2c3e50;
            --success: #28a745;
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

        .container {
            padding-left: 15px;
            padding-right: 15px;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary), #66f7c8);
            color: var(--dark);
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
            margin-top: 0;
        }

        .profile-card {
            background: white;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: visible;
        }

        .avatar-section {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            margin-bottom: 2rem;
        }

        .avatar-img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            border-radius: 50%;
            margin-bottom: 1rem;
        }

        .form-control, .form-select {
            border-radius: 12px;
            padding: 12px;
            border: 1px solid #ddd;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(127, 255, 212, 0.25);
        }

        .btn-save {
            background: var(--secondary);
            color: white;
            border-radius: 50px;
            padding: 12px 32px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-save:hover {
            background: #555;
            color: white;
            transform: translateY(-2px);
        }

        .form-section {
            margin-bottom: 2rem;
        }

        .form-section h6 {
            color: var(--dark);
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--primary);
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?> 

<div class="page-header text-center">
    <div class="container">
        <h2>Edit Profile</h2>
        <p class="lead">Update your personal information</p>

    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="profile-card">
                <div class="card-body p-4 p-md-5">
                    
                    <?= $message ?>

                    <form method="POST" enctype="multipart/form-data">
                        
                        <!-- Avatar Section -->
                        <div class="avatar-section">
                            <img src="../<?= htmlspecialchars($patient['avatar'] ?? $default_avatar) ?>" 
                                 alt="Profile Avatar" class="avatar-img">
                            <h5 class="mb-3"><?= htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']) ?></h5>
                            
                            <div class="mt-3">
                                <label class="form-label fw-bold">
                                    <i class="fas fa-camera"></i> Update Profile Picture
                                </label>
                                <input type="file" name="avatar" class="form-control" accept="image/*">
                                <small class="text-muted">JPG, PNG, GIF — Maximum 2MB</small>
                            </div>
                        </div>

                        <!-- Personal Information -->
                        <div class="form-section">
                            <h6><i class="fas fa-user"></i> Personal Information</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">First Name</label>
                                    <input type="text" name="first_name" class="form-control" 
                                           value="<?= htmlspecialchars($patient['first_name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Last Name</label>
                                    <input type="text" name="last_name" class="form-control" 
                                           value="<?= htmlspecialchars($patient['last_name']) ?>" required>
                                </div>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div class="form-section">
                            <h6><i class="fas fa-address-book"></i> Contact Information</h6>
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= htmlspecialchars($patient['email']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="text" name="phone" class="form-control" 
                                       value="<?= htmlspecialchars($patient['phone'] ?? '') ?>"
                                       placeholder="0979918045">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Home Address</label>
                                <textarea name="address" class="form-control" rows="3" required 
                                          placeholder="Enter your full address..."><?= htmlspecialchars($patient['address']) ?></textarea>
                            </div>
                        </div>

                        <!-- Patient Information -->
                        <div class="form-section">
                            <h6><i class="fas fa-id-card"></i> Patient Information</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Patient ID</label>
                                    <input type="text" class="form-control" 
                                           value="<?= htmlspecialchars($patient['patient_number']) ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Date of Birth</label>
                                    <input type="text" class="form-control" 
                                           value="<?= date('d M Y', strtotime($patient['date_of_birth'])) ?>" readonly>
                                </div>
                            </div>
                        </div>

                        <div class="text-center">
                            <button type="submit" class="btn btn-save btn-lg">
                                <i class="fas fa-save"></i> Save Changes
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
<script>
    setInterval(() => {
        const now = new Date();
        const opts = { timeZone: 'Africa/Lusaka', hour: '2-digit', minute: '2-digit', hour12: false };
        document.getElementById('live-time').textContent = now.toLocaleTimeString('en-GB', opts);
    }, 1000);
</script>
</body>
</html>