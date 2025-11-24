<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// === 1. AUTH & ROLE CHECK ===
if (!is_logged_in() || $_SESSION['role'] !== 'admin') {
    redirect('../authentication/login.php');
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $license_number = trim($_POST['license_number']);
    $specialization = trim($_POST['specialization'] ?? '');
    $prescribing_authority = isset($_POST['prescribing_authority']) ? 1 : 0;

    try {
        $pdo->beginTransaction();

        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            throw new Exception("Email already exists");
        }

        // Insert User
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, 'pharmacist', ?, ?, ?)");
        $stmt->execute([$email, $password, $first_name, $last_name, $phone]);
        $user_id = $pdo->lastInsertId();

        // Generate Pharmacist Number
        $stmt = $pdo->query("SELECT COUNT(*) FROM pharmacists");
        $count = $stmt->fetchColumn();
        $pharmacist_number = 'PH' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);

        // Insert Pharmacist
        $stmt = $pdo->prepare("INSERT INTO pharmacists (user_id, pharmacist_number, license_number, specialization, prescribing_authority) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $pharmacist_number, $license_number, $specialization, $prescribing_authority]);

        $pdo->commit();
        redirect('dashboard.php?success=pharmacist_added&number=' . $pharmacist_number);
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = '<div class="alert alert-danger" style="border-radius: 15px;"><i class="fas fa-exclamation-circle me-2"></i>Error: ' . $e->getMessage() . '</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Add Pharmacist | Admin | Pelham Clinic</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.1/dist/aos.css" />

    <style>
        :root {
            --primary: #7FFFD4;
            --primary-dark: #5FE0B4;
            --secondary: #808080;
            --dark: #2c3e50;
        }
        * { 
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #7FFFD4 0%, #20B2AA 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
            overflow-x: hidden;
        }
        body::before {
            content: '';
            position: absolute;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(127, 255, 212, 0.3) 0%, transparent 70%);
            border-radius: 50%;
            top: -250px;
            right: -250px;
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        .form-container {
            max-width: 1200px;
            width: 100%;
            background: white;
            border-radius: 30px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            position: relative;
            z-index: 1;
            animation: slideUp 0.8s ease-out;
            display: flex;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(50px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .form-left {
            flex: 1;
            background: linear-gradient(135deg, #7FFFD4 0%, #00CED1 100%);
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        .form-left::before {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            top: -150px;
            left: -150px;
            animation: float 6s ease-in-out infinite;
        }
        .medical-illustration {
            position: relative;
            z-index: 1;
            text-align: center;
            color: white;
        }
        .medical-illustration img {
            max-width: 100%;
            height: auto;
            filter: drop-shadow(0 20px 40px rgba(0,0,0,0.3));
            animation: floatImage 3s ease-in-out infinite;
        }
        @keyframes floatImage {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        .medical-illustration h3 {
            font-size: 2rem;
            font-weight: 700;
            margin-top: 30px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        .medical-illustration p {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-top: 15px;
        }
        .feature-list {
            margin-top: 30px;
            text-align: left;
        }
        .feature-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            color: white;
        }
        .feature-item i {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1.2rem;
        }
        .form-right {
            flex: 1;
            padding: 60px 50px;
        }
        .form-right h2 {
            color: var(--dark);
            font-weight: 700;
            font-size: 2rem;
            margin-bottom: 10px;
        }
        .form-right p {
            color: var(--secondary);
            margin-bottom: 30px;
        }
        .form-body {
            padding: 40px;
        }
        .form-label {
            color: var(--dark);
            font-weight: 600;
            margin-bottom: 10px;
            display: block;
        }
        .form-control {
            width: 100%;
            padding: 14px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 5px 20px rgba(127, 255, 212, 0.2);
        }
        .form-check {
            display: flex;
            align-items: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 15px;
            margin-top: 10px;
        }
        .form-check-input {
            width: 20px;
            height: 20px;
            margin-right: 10px;
            cursor: pointer;
        }
        .form-check-label {
            color: var(--dark);
            font-weight: 500;
            cursor: pointer;
        }
        .btn-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #7FFFD4 0%, #00CED1 100%);
            color: #2c3e50;
            border: none;
            border-radius: 15px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px rgba(127, 255, 212, 0.5);
            background: linear-gradient(135deg, #66f7c8 0%, #00B8B8 100%);
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: var(--secondary);
            text-decoration: none;
            transition: color 0.3s;
        }
        .back-link a:hover {
            color: #00CED1;
        }
        @media (max-width: 992px) {
            .form-container {
                flex-direction: column;
            }
            .form-left {
                padding: 40px 30px;
            }
            .medical-illustration h3 {
                font-size: 1.5rem;
            }
            .form-right {
                padding: 40px 30px;
            }
        }
    </style>
</head>
<body>

<div class="form-container">
    <!-- Left Side - Medical Illustration -->
    <div class="form-left" data-aos="fade-right">
        <div class="medical-illustration">
            <!-- Using Font Awesome pharmacy icons as illustration -->
            <div style="font-size: 8rem; margin-bottom: 20px;">
                <i class="fas fa-pills" style="color: rgba(255,255,255,0.9);"></i>
            </div>
            <h3>Welcome New Pharmacist!</h3>
            <p>Join our pharmacy team</p>
            
            <div class="feature-list">
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Prescription Management</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Drug Interaction Alerts</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Medication Reviews</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Inventory Management</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Side - Form -->
    <div class="form-right" data-aos="fade-left">
        <h2><i class="fas fa-pills" style="color: #7FFFD4;"></i> Add New Pharmacist</h2>
        <p>Register a new pharmacist in the system</p>

        <?= $message ?>

        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">First Name</label>
                    <input type="text" name="first_name" class="form-control" placeholder="Enter first name" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Last Name</label>
                    <input type="text" name="last_name" class="form-control" placeholder="Enter last name" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="pharmacist@pelhamclinic.com" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-control" placeholder="+260 XXX XXX XXX" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Create a secure password" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Pharmacy License Number</label>
                <input type="text" name="license_number" class="form-control" placeholder="Enter license number" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Specialization (Optional)</label>
                <input type="text" name="specialization" class="form-control" placeholder="e.g., Clinical Pharmacy, Oncology">
            </div>
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" name="prescribing_authority" id="prescribing_authority" class="form-check-input">
                    <label class="form-check-label" for="prescribing_authority">
                        Has Prescribing Authority
                    </label>
                </div>
            </div>
            <button type="submit" class="btn-submit">
                <i class="fas fa-user-plus me-2"></i>Add Pharmacist to System
            </button>
        </form>

        <div class="back-link">
            <a href="index.php">
                <i class="fas fa-arrow-left me-2"></i>Back to Admin Dashboard
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
    AOS.init({
        duration: 800,
        once: true
    });
</script>
</body>
</html>
