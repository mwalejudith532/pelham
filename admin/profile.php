<?php
// === CORRECT PATHS ===
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

// === 1. AUTH & ROLE CHECK ===
if (!is_logged_in() || $_SESSION['role'] !== 'admin') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];

// === 2. CHECK IF AVATAR COLUMN EXISTS ===
$has_avatar_column = false;
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'");
    $has_avatar_column = $stmt->rowCount() > 0;
} catch (Exception $e) {
    $has_avatar_column = false;
}

// === 3. FETCH USER ===
$sql = "SELECT id, email, password_hash, role, first_name, last_name, phone";
$sql .= $has_avatar_column ? ", avatar" : "";
$sql .= " FROM users WHERE id = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    redirect('../authentication/login.php');
}

// === 4. AVATAR PATH ===
$default_avatar = '../uploads/avatars/default.png';
$avatar_path = $default_avatar;

if ($has_avatar_column && !empty($user['avatar'])) {
    $avatar_file = '../uploads/avatars/' . basename($user['avatar']);
    if (file_exists($avatar_file)) {
        $avatar_path = $avatar_file;
    }
}

// === 5. HANDLE PROFILE UPDATE ===
$errors = [];
$success = false;

if (isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    // Validation
    if (empty($first_name)) $errors[] = "First name is required.";
    if (empty($last_name)) $errors[] = "Last name is required.";
    if (empty($email)) $errors[] = "Email is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";

    // Email uniqueness
    if ($email !== $user['email']) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) $errors[] = "Email already in use.";
    }

    // === AVATAR UPLOAD ===
    $new_avatar = $has_avatar_column ? ($user['avatar'] ?? null) : null;

    if ($has_avatar_column && isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['avatar'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($ext, $allowed)) {
            $errors[] = "Only JPG, PNG, GIF allowed.";
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = "Image must be < 2MB.";
        } else {
            $upload_dir = '../uploads/avatars/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

            $filename = "admin_{$user_id}_" . time() . ".$ext";
            $dest = $upload_dir . $filename;

            if (move_uploaded_file($file['tmp_name'], $dest)) {
                if (!empty($user['avatar'])) {
                    $old = $upload_dir . basename($user['avatar']);
                    if (file_exists($old)) unlink($old);
                }
                $new_avatar = "uploads/avatars/$filename";
                $avatar_path = $dest;
            } else {
                $errors[] = "Failed to upload image.";
            }
        }
    }

    // === SAVE PROFILE ===
    if (empty($errors)) {
        $fields = [
            'first_name' => $first_name,
            'last_name'  => $last_name,
            'email'      => $email,
            'phone'      => $phone
        ];
        if ($has_avatar_column) $fields['avatar'] = $new_avatar;

        $sets = [];
        $params = [];
        foreach ($fields as $k => $v) {
            $sets[] = "$k = ?";
            $params[] = $v;
        }
        $params[] = $user_id;

        $sql = "UPDATE users SET " . implode(', ', $sets) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        log_activity($pdo, $user_id, "Updated profile");
        $success = true;

        foreach ($fields as $k => $v) {
            $user[$k] = $v;
        }
    }
}

// === 6. CHANGE PASSWORD ===
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify($current, $user['password_hash'])) {
        $errors[] = "Current password is incorrect.";
    } elseif ($new !== $confirm) {
        $errors[] = "Passwords do not match.";
    } elseif (strlen($new) < 6) {
        $errors[] = "New password must be at least 6 characters.";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$hash, $user_id]);
        log_activity($pdo, $user_id, "Changed password");
        $success = true;
    }
}

// === 7. ZAMBIA TIME (CAT) ===
date_default_timezone_set('Africa/Lusaka');
$zm_time = date('h:i A');  // e.g., 05:16 PM
$zm_date = date('l, F j, Y'); // e.g., Tuesday, November 11, 2025
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Profile | Admin | Pelham Clinic</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

    <style>
        .profile-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .avatar-section {
            text-align: center;
            padding: 30px;
            background: linear-gradient(135deg, #7FFFD4 0%, #00CED1 100%);
            border-radius: 20px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        .avatar-section::before {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
            border-radius: 50%;
            top: -100px;
            right: -100px;
        }
        .avatar-img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            border-radius: 50%;
            position: relative;
            z-index: 1;
        }
        .avatar-section h3 {
            color: white;
            font-weight: 700;
            margin-top: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }
        .avatar-section .badge {
            font-size: 1rem;
            padding: 8px 20px;
        }
        .nav-tabs {
            border-bottom: 2px solid #e0e0e0;
        }
        .nav-tabs .nav-link {
            border: none;
            color: #808080;
            font-weight: 600;
            padding: 15px 25px;
            transition: all 0.3s;
        }
        .nav-tabs .nav-link:hover {
            color: #7FFFD4;
        }
        .nav-tabs .nav-link.active {
            color: #7FFFD4;
            border-bottom: 3px solid #7FFFD4;
            background: transparent;
        }
        .tab-content {
            padding: 30px 0;
        }
        .form-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }
        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 12px 15px;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: #7FFFD4;
            box-shadow: 0 0 0 0.2rem rgba(127, 255, 212, 0.25);
        }
        .btn-save {
            background: linear-gradient(135deg, #7FFFD4 0%, #00CED1 100%);
            color: #2c3e50;
            font-weight: 700;
            padding: 12px 30px;
            border-radius: 12px;
            border: none;
            transition: all 0.3s;
        }
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(127, 255, 212, 0.4);
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h2><i class="fas fa-user-circle"></i> My Profile</h2>
            <p>Manage your account and security settings</p>
        </div>

        <div class="row">
            <div class="col-lg-4">
                <!-- Avatar Section -->
                <div class="avatar-section">
                    <img src="<?= htmlspecialchars($avatar_path) ?>" alt="Avatar" class="avatar-img">
                    <h3><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h3>
                    <span class="badge bg-light text-dark">Administrator</span>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="profile-card">

                <!-- Messages -->
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        Changes saved successfully!
                    </div>
                <?php endif; ?>
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $e): ?>
                                <li><?= htmlspecialchars($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Tabs -->
                <ul class="nav nav-tabs mb-4">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#personal">Personal Info</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#password">Change Password</button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Personal Info -->
                    <div class="tab-pane fade show active" id="personal">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label>First Name</label>
                                    <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($user['first_name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label>Last Name</label>
                                    <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($user['last_name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label>Email</label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label>Phone</label>
                                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                                </div>
                                <?php if ($has_avatar_column): ?>
                                <div class="col-12">
                                    <label>Avatar (JPG, PNG, GIF < 2MB)</label>
                                    <input type="file" name="avatar" class="form-control" accept="image/*">
                                </div>
                                <?php endif; ?>
                                <div class="col-12 text-end">
                                    <button type="submit" name="update_profile" class="btn btn-save">
                                        <i class="fas fa-save me-2"></i>Save Changes
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Change Password -->
                    <div class="tab-pane fade" id="password">
                        <form method="POST">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label>Current Password</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label>New Password</label>
                                    <input type="password" name="new_password" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label>Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>
                                <div class="col-12 text-end">
                                    <button type="submit" name="change_password" class="btn btn-save">
                                        <i class="fas fa-key me-2"></i>Change Password
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>