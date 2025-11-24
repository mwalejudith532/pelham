<?php
// Doctor portal access page with registration and login
require_once 'includes/config.php';
require_once 'authentication/includes/functions.php';

// Check if user is already logged in
if (is_logged_in()) {
    // If logged in as doctor, go to doctor portal
    if ($_SESSION['role'] === 'doctor') {
        header('Location: doctor/index.php');
        exit();
    }
    // If logged in as another role, redirect to their portal
    else {
        $role = $_SESSION['role'];
        header("Location: {$role}/index.php");
        exit();
    }
}

$message = '';

// Handle doctor registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $specialization = trim($_POST['specialization']);
    $license_number = trim($_POST['license_number']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $message = '<div class="alert alert-danger">Please fill in all required fields.</div>';
    } elseif ($password !== $confirm_password) {
        $message = '<div class="alert alert-danger">Passwords do not match.</div>';
    } elseif (strlen($password) < 6) {
        $message = '<div class="alert alert-danger">Password must be at least 6 characters long.</div>';
    } else {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $message = '<div class="alert alert-danger">Email already exists. Please use a different email.</div>';
            } else {
                // Start transaction
                $pdo->beginTransaction();
                
                // Create user account
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (first_name, last_name, email, phone, password_hash, role) 
                    VALUES (?, ?, ?, ?, ?, 'doctor')
                ");
                $stmt->execute([$first_name, $last_name, $email, $phone, $password_hash]);
                $user_id = $pdo->lastInsertId();
                
                // Generate doctor number
                $doctor_number = 'DR' . str_pad($user_id, 4, '0', STR_PAD_LEFT);
                
                // Create doctor record
                $stmt = $pdo->prepare("
                    INSERT INTO doctors (user_id, doctor_number, specialization, license_number)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$user_id, $doctor_number, $specialization, $license_number]);
                
                $pdo->commit();
                $message = '<div class="alert alert-success">Registration successful! You can now login with your credentials.</div>';
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = '<div class="alert alert-danger">Registration failed. Please try again.</div>';
        }
    }
}

// Handle doctor login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $message = '<div class="alert alert-danger">Please fill in all fields.</div>';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'doctor'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['first_name'] . ' ' . $user['last_name'];
                
                header('Location: doctor/index.php');
                exit();
            } else {
                $message = '<div class="alert alert-danger">Invalid email or password, or you are not registered as a doctor.</div>';
            }
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Login error. Please try again.</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Portal Access | Pelham Clinic</title>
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
        
        * { font-family: 'Poppins', sans-serif; }
        
        body {
            background: linear-gradient(135deg, #f0f8ff, #e6f9f5);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .access-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            padding: 3rem;
            text-align: center;
            max-width: 600px;
            width: 100%;
        }
        
        .doctor-icon {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--success), #20c997);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            font-size: 3rem;
            color: white;
        }
        
        .btn-access {
            background: linear-gradient(135deg, var(--success), #20c997);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 15px 30px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
        }
        
        .btn-access:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(40, 167, 69, 0.3);
            color: white;
        }
        
        .nav-pills .nav-link {
            color: var(--secondary);
            border-radius: 50px;
        }
        
        .nav-pills .nav-link.active {
            background: var(--success);
        }
        
        .form-control:focus {
            border-color: var(--success);
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }
        
        .form-select:focus {
            border-color: var(--success);
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }
    </style>
</head>
<body>
    <div class="access-card">
        <img src="https://images.unsplash.com/photo-1666214280391-8ff5bd3c0bf0?w=600&h=200&fit=crop&q=80" 
             alt="Doctor Portal" 
             class="img-fluid rounded-3 mb-3"
             style="max-height: 150px; width: 100%; object-fit: cover;">
        
        <div class="doctor-icon">
            <i class="fas fa-user-md"></i>
        </div>
        
        <h2>Doctor Portal</h2>
        <p class="text-muted mb-4">Healthcare Professional Access</p>
        
        <?= $message ?>
        
        <?php if (is_logged_in()): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                You are logged in as <?= ucfirst($_SESSION['role']) ?>, but need doctor access.
            </div>
            <a href="authentication/logout.php" class="btn btn-secondary">
                <i class="fas fa-sign-out-alt"></i> Logout First
            </a>
        <?php else: ?>
            
            <!-- Navigation Tabs -->
            <ul class="nav nav-pills nav-justified mb-4" id="accessTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="login-tab" data-bs-toggle="pill" data-bs-target="#login" type="button" role="tab">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="register-tab" data-bs-toggle="pill" data-bs-target="#register" type="button" role="tab">
                        <i class="fas fa-user-plus"></i> Register
                    </button>
                </li>
            </ul>
            
            <div class="tab-content" id="accessTabsContent">
                <!-- Login Tab -->
                <div class="tab-pane fade show active" id="login" role="tabpanel">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" name="login" class="btn-access w-100">
                            <i class="fas fa-sign-in-alt"></i> Login to Doctor Portal
                        </button>
                    </form>
                </div>
                
                <!-- Register Tab -->
                <div class="tab-pane fade" id="register" role="tabpanel">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">First Name *</label>
                                    <input type="text" name="first_name" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Last Name *</label>
                                    <input type="text" name="last_name" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email Address *</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" placeholder="+260 97 123 4567">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Specialization</label>
                            <select name="specialization" class="form-select">
                                <option value="">Select Specialization</option>
                                <option value="General Practitioner">General Practitioner</option>
                                <option value="Internal Medicine">Internal Medicine</option>
                                <option value="Pediatrics">Pediatrics</option>
                                <option value="Cardiology">Cardiology</option>
                                <option value="Dermatology">Dermatology</option>
                                <option value="Orthopedics">Orthopedics</option>
                                <option value="Gynecology">Gynecology</option>
                                <option value="Psychiatry">Psychiatry</option>
                                <option value="Surgery">Surgery</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Medical License Number</label>
                            <input type="text" name="license_number" class="form-control" placeholder="e.g., MD12345">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Password *</label>
                                    <input type="password" name="password" class="form-control" required minlength="6">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Confirm Password *</label>
                                    <input type="password" name="confirm_password" class="form-control" required minlength="6">
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" name="register" class="btn-access w-100">
                            <i class="fas fa-user-plus"></i> Register as Doctor
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="mt-4">
            <a href="index.php" class="text-muted">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </div>
    </div>
</body>
</html>