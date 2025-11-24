<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

// Check if user is logged in and is a receptionist (only existing receptionists can add new ones)
// OR allow access if no receptionist exists yet
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'receptionist'");
$receptionist_count = $stmt->fetchColumn();

if ($receptionist_count > 0) {
    if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
        redirect('../receptionist-access.php');
    }
}

$message = '';

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = trim($_POST['phone']);
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $message = '<div class="alert alert-danger">All fields are required!</div>';
    } elseif ($password !== $confirm_password) {
        $message = '<div class="alert alert-danger">Passwords do not match!</div>';
    } elseif (strlen($password) < 8) {
        $message = '<div class="alert alert-danger">Password must be at least 8 characters long!</div>';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $message = '<div class="alert alert-danger">Email already exists!</div>';
        } else {
            try {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("
                    INSERT INTO users (first_name, last_name, email, password_hash, phone, role) 
                    VALUES (?, ?, ?, ?, ?, 'receptionist')
                ");
                
                if ($stmt->execute([$first_name, $last_name, $email, $hashed_password, $phone])) {
                    $message = '<div class="alert alert-success">
                        <h5>✅ Receptionist Account Created Successfully!</h5>
                        <p><strong>Email:</strong> ' . htmlspecialchars($email) . '</p>
                        <p><strong>Password:</strong> (as entered)</p>
                        <p class="mb-0"><a href="../receptionist-access.php" class="btn btn-primary btn-sm">Login Now</a></p>
                    </div>';
                } else {
                    $message = '<div class="alert alert-danger">Error creating account. Please try again.</div>';
                }
            } catch (PDOException $e) {
                $message = '<div class="alert alert-danger">Database error: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        }
    }
}

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Receptionist | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body {
            background: #ffffff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .register-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 600px;
            width: 100%;
        }
        .register-header {
            background: linear-gradient(135deg, #7FFFD4, #66f7c8);
            color: #2c3e50;
            padding: 2rem;
            text-align: center;
        }
        .register-header h2 {
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .register-form {
            padding: 2rem;
        }
        .form-control {
            border: 2px solid #eee;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #7FFFD4;
            box-shadow: 0 0 0 0.2rem rgba(127, 255, 212, 0.25);
        }
        .btn-register {
            background: linear-gradient(135deg, #808080, #999999);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 600;
            font-size: 1.1rem;
            width: 100%;
            transition: all 0.3s ease;
        }
        .btn-register:hover {
            background: linear-gradient(135deg, #666666, #808080);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }
        .form-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }
        .back-link {
            position: absolute;
            top: 20px;
            left: 20px;
            color: #2c3e50;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .back-link:hover {
            color: #7FFFD4;
        }
    </style>
</head>
<body>
    <a href="../receptionist-access.php" class="back-link">
        <i class="fas fa-arrow-left"></i> Back to Login
    </a>

    <div class="register-container">
        <div class="register-header">
            <div style="font-size: 3rem; margin-bottom: 1rem;">
                <i class="fas fa-user-plus"></i>
            </div>
            <h2>Register Receptionist</h2>
            <p>Create a new receptionist account</p>
        </div>
        
        <div class="register-form">
            <?= $message ?>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">First Name *</label>
                        <input type="text" name="first_name" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Last Name *</label>
                        <input type="text" name="last_name" class="form-control" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Phone Number</label>
                    <input type="tel" name="phone" class="form-control" placeholder="+260...">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control" required>
                    <small class="text-muted">Minimum 8 characters</small>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Confirm Password *</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                
                <button type="submit" class="btn btn-register">
                    <i class="fas fa-user-plus"></i> Create Receptionist Account
                </button>
            </form>
            
            <div class="text-center mt-3">
                <p class="text-muted mb-0">
                    Already have an account? 
                    <a href="../receptionist-access.php" style="color: #7FFFD4; text-decoration: none;">Login here</a>
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
