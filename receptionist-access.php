<?php
// Simple receptionist portal access page that handles authentication
require_once 'includes/config.php';
require_once 'authentication/includes/functions.php';

// Check if user is already logged in
if (is_logged_in()) {
    // If logged in as receptionist, go to receptionist portal
    if ($_SESSION['role'] === 'receptionist') {
        redirect('receptionist/index.php');
    }
    // If logged in as another role, redirect to their portal
    else {
        $role = $_SESSION['role'];
        redirect("{$role}/index.php");
    }
}

$message = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $message = '<div class="alert alert-danger">Please fill in all fields.</div>';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'receptionist'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['first_name'] . ' ' . $user['last_name'];
                
                redirect('receptionist/index.php');
            } else {
                $message = '<div class="alert alert-danger">Invalid email or password, or you are not authorized as receptionist.</div>';
            }
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Login error. Please try again.</div>';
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
    <title>Receptionist Portal Access | Pelham Clinic</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #FF6B6B;
            --secondary: #4ECDC4;
            --accent: #45B7D1;
            --dark: #2c3e50;
            --light: #f8f9fa;
        }

        * {
            font-family: 'Poppins', sans-serif;
            box-sizing: border-box;
        }

        body {
            background: #ffffff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 900px;
            width: 100%;
        }

        .login-header {
            background: linear-gradient(135deg, #7FFFD4, #66f7c8);
            color: #2c3e50;
            padding: 3rem 2rem;
            text-align: center;
        }

        .login-header h2 {
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .login-header p {
            opacity: 0.9;
            margin-bottom: 0;
        }

        .login-form {
            padding: 3rem 2rem;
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

        .btn-login {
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

        .btn-login:hover {
            background: linear-gradient(135deg, #666666, #808080);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        .form-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }

        .input-group {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            z-index: 10;
        }

        .form-control.with-icon {
            padding-left: 45px;
        }

        .clinic-info {
            background: #f8f9fa;
            padding: 2rem;
            text-align: center;
            border-top: 1px solid #eee;
        }

        .clinic-info h5 {
            color: var(--dark);
            margin-bottom: 1rem;
        }

        .clinic-info p {
            color: #6c757d;
            margin-bottom: 0.5rem;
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

        .portal-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <a href="index.php" class="back-link">
        <i class="fas fa-arrow-left"></i> Back to Home
    </a>

    <div class="login-container">
        <img src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?w=600&h=200&fit=crop&q=80" 
             alt="Receptionist Portal" 
             class="img-fluid rounded-top"
             style="max-height: 150px; width: 100%; object-fit: cover;">
        
        <div class="login-header">
            <div class="portal-icon">
                <i class="fas fa-desktop"></i>
            </div>
            <h2>Receptionist Portal</h2>
            <p>Front Desk Operations & Patient Management</p>
        </div>
        
        <div class="login-form">
            <?= $message ?>
            
            <form method="POST">
                <div class="input-group">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="email" name="email" class="form-control with-icon" 
                           placeholder="Enter your email address" required>
                </div>
                
                <div class="input-group">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="password" class="form-control with-icon" 
                           placeholder="Enter your password" required>
                </div>
                
                <button type="submit" class="btn btn-login">
                    <i class="fas fa-sign-in-alt"></i> Access Reception Portal
                </button>
            </form>
            
            <div class="text-center mt-3">
                <p class="text-muted mb-0">
                    Need to create a receptionist account? 
                    <a href="receptionist/register-staff.php" style="color: #7FFFD4; text-decoration: none; font-weight: 600;">Register here</a>
                </p>
            </div>
        </div>
        
        <div class="clinic-info">
            <h5><i class="fas fa-hospital"></i> Pelham Clinic</h5>
            <p><i class="fas fa-map-marker-alt"></i> Woodlands, Lusaka</p>
            <p><i class="fas fa-phone"></i> +260 979 918 045</p>
            <p><i class="fas fa-clock"></i> Mon-Fri: 8:00 AM - 5:00 PM | Sat: 8:00 AM - 1:00 PM</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>