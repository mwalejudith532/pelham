<?php
require_once 'includes/config.php';
require_once 'authentication/includes/functions.php';

// Check if user is already logged in
if (is_logged_in()) {
    // Redirect to their respective portal
    $role = $_SESSION['role'];
    header("Location: {$role}/index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Access | Pelham Clinic</title>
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
        
        * { font-family: 'Poppins', sans-serif; }
        
        body {
            background: linear-gradient(135deg, #f0f8ff, #e6f9f5);
            min-height: 100vh;
            padding: 2rem 0;
        }
        
        .portal-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .portal-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
            border-color: var(--primary);
        }
        
        .portal-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 2rem;
            color: white;
        }
        
        .portal-icon.patient { background: linear-gradient(135deg, var(--info), var(--primary)); }
        .portal-icon.doctor { background: linear-gradient(135deg, var(--success), #20c997); }
        .portal-icon.admin { background: linear-gradient(135deg, var(--warning), #fd7e14); }
        
        .btn-portal {
            background: linear-gradient(135deg, var(--secondary), var(--dark));
            color: white;
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-portal:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
            color: white;
        }
        
        .header-section {
            background: linear-gradient(135deg, var(--primary), #66f7c8);
            color: var(--dark);
            padding: 3rem 0;
            border-radius: 20px;
            margin-bottom: 3rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-section text-center">
            <h1><i class="fas fa-clinic-medical"></i> Pelham Clinic Portal Access</h1>
            <p class="lead">Choose your portal to access the healthcare management system</p>
            <small class="text-muted">Woodlands, Lusaka, Zambia | 0979918045</small>
        </div>
        
        <div class="row g-4">
            <!-- Patient Portal -->
            <div class="col-md-4">
                <div class="portal-card">
                    <div class="portal-icon patient">
                        <i class="fas fa-user"></i>
                    </div>
                    <h4>Patient Portal</h4>
                    <p class="text-muted mb-4">Book appointments, view medical records, manage billing</p>
                    <a href="authentication/login.php?role=patient" class="btn-portal">
                        <i class="fas fa-sign-in-alt me-2"></i>Patient Login
                    </a>
                    <div class="mt-3">
                        <small class="text-muted">
                            New patient? <a href="authentication/register.php">Register here</a>
                        </small>
                    </div>
                </div>
            </div>
            
            <!-- Doctor Portal -->
            <div class="col-md-4">
                <div class="portal-card">
                    <div class="portal-icon doctor">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <h4>Doctor Portal</h4>
                    <p class="text-muted mb-4">Manage appointments, patient records, medical history</p>
                    <a href="authentication/login.php?role=doctor" class="btn-portal">
                        <i class="fas fa-stethoscope me-2"></i>Doctor Login
                    </a>
                    <div class="mt-3">
                        <br>
                        <a href="doctor/index.php" class="btn btn-outline-success btn-sm mt-2">
                            <i class="fas fa-arrow-right"></i> Direct Access
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Admin Portal -->
            <div class="col-md-4">
                <div class="portal-card">
                    <img src="https://images.unsplash.com/photo-1666214280557-f1b5022eb634?w=400&h=150&fit=crop&q=80" 
                         alt="Admin Portal" 
                         class="img-fluid rounded-top mb-3"
                         style="max-height: 120px; width: 100%; object-fit: cover;">
                    <div class="portal-icon admin">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h4>Admin Portal</h4>
                    <p class="text-muted mb-4">System administration, user management, reports</p>
                    <a href="authentication/login.php?role=admin" class="btn-portal">
                        <i class="fas fa-cog me-2"></i>Admin Login
                    </a>
                    <div class="mt-3">
                        <small class="text-muted">
                            Administrative access only
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-5">
            <div class="col-12">
                <div class="portal-card">
                    <h5><i class="fas fa-tools me-2"></i>System Setup & Testing</h5>
                    <p class="text-muted">Database setup and testing tools</p>
                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                        <a href="check-database.php" class="btn btn-info btn-sm">
                            <i class="fas fa-database me-1"></i>Check Database
                        </a>
                        <a href="setup-medical-data.php" class="btn btn-success btn-sm">
                            <i class="fas fa-plus me-1"></i>Setup Medical Data
                        </a>
                        <a href="admin/add-doctor.php" class="btn btn-warning btn-sm">
                            <i class="fas fa-user-plus me-1"></i>Add Doctor
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-4">
            <small class="text-muted">
                © 2025 Pelham Clinic ECMS | Woodlands, Lusaka, Zambia
            </small>
        </div>
    </div>
</body>
</html>