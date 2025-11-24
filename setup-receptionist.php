<?php
/**
 * Setup Receptionist User
 * This script creates a receptionist user account in the database
 */

require_once 'includes/config.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Setup Receptionist | Pelham Clinic</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>
    <style>
        body { background: #f8f9fa; padding: 50px 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .container { max-width: 800px; }
        .card { border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .card-header { background: linear-gradient(135deg, #FF6B6B, #FF8E8E); color: white; border-radius: 15px 15px 0 0 !important; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .info { background: #e7f3ff; padding: 15px; border-radius: 8px; margin: 15px 0; }
        .credential-box { background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107; margin: 15px 0; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='card'>
            <div class='card-header'>
                <h3 class='mb-0'><i class='fas fa-desktop'></i> Setup Receptionist Account</h3>
            </div>
            <div class='card-body'>";

try {
    // Check if receptionist already exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = 'receptionist@pelham.com'");
    $stmt->execute();
    $existing = $stmt->fetch();
    
    if ($existing) {
        echo "<div class='alert alert-warning'>
                <h5>⚠️ Receptionist Account Already Exists</h5>
                <p>A receptionist account with email <strong>receptionist@pelham.com</strong> already exists in the database.</p>
              </div>";
        
        echo "<div class='credential-box'>
                <h6><i class='fas fa-key'></i> Existing Login Credentials:</h6>
                <p class='mb-1'><strong>Email:</strong> receptionist@pelham.com</p>
                <p class='mb-1'><strong>Password:</strong> password (if not changed)</p>
                <p class='mb-0'><strong>Role:</strong> " . ucfirst($existing['role']) . "</p>
              </div>";
        
        echo "<div class='info'>
                <strong>Note:</strong> If you've forgotten the password, you can reset it through the database or create a new receptionist account with a different email.
              </div>";
    } else {
        // Create new receptionist user
        $first_name = 'Sarah';
        $last_name = 'Johnson';
        $email = 'receptionist@pelham.com';
        $password = 'password';
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = 'receptionist';
        
        $stmt = $pdo->prepare("
            INSERT INTO users (first_name, last_name, email, password_hash, role, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        if ($stmt->execute([$first_name, $last_name, $email, $hashed_password, $role])) {
            echo "<div class='alert alert-success'>
                    <h5>✅ Receptionist Account Created Successfully!</h5>
                    <p>A new receptionist user has been added to the database.</p>
                  </div>";
            
            echo "<div class='credential-box'>
                    <h6><i class='fas fa-key'></i> Login Credentials:</h6>
                    <p class='mb-1'><strong>Name:</strong> $first_name $last_name</p>
                    <p class='mb-1'><strong>Email:</strong> $email</p>
                    <p class='mb-1'><strong>Password:</strong> $password</p>
                    <p class='mb-0'><strong>Role:</strong> Receptionist</p>
                  </div>";
            
            echo "<div class='alert alert-info'>
                    <h6><i class='fas fa-info-circle'></i> Important Security Note:</h6>
                    <ul class='mb-0'>
                        <li>Please change the default password after first login</li>
                        <li>Go to Profile → Change Password in the receptionist portal</li>
                        <li>Use a strong password with at least 8 characters</li>
                    </ul>
                  </div>";
            
            echo "<div class='text-center mt-4'>
                    <a href='receptionist-access.php' class='btn btn-primary btn-lg'>
                        <i class='fas fa-sign-in-alt'></i> Login to Receptionist Portal
                    </a>
                  </div>";
        } else {
            echo "<div class='alert alert-danger'>
                    <h5>❌ Error Creating Account</h5>
                    <p>Failed to create receptionist account. Please check your database connection.</p>
                  </div>";
        }
    }
    
    // Show additional info
    echo "<hr class='my-4'>";
    echo "<h5>📋 Quick Access Links:</h5>
          <div class='list-group'>
            <a href='receptionist-access.php' class='list-group-item list-group-item-action'>
                <i class='fas fa-desktop'></i> Receptionist Portal Login
            </a>
            <a href='index.php' class='list-group-item list-group-item-action'>
                <i class='fas fa-home'></i> Homepage
            </a>
            <a href='doctor-access.php' class='list-group-item list-group-item-action'>
                <i class='fas fa-user-md'></i> Doctor Portal
            </a>
            <a href='authentication/login.php' class='list-group-item list-group-item-action'>
                <i class='fas fa-user'></i> Patient Portal
            </a>
          </div>";
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>
            <h5>❌ Database Error</h5>
            <p>Error: " . htmlspecialchars($e->getMessage()) . "</p>
          </div>";
}

echo "      </div>
        </div>
        
        <div class='text-center mt-4'>
            <p class='text-muted'>
                <small>Pelham Clinic ECMS | Woodlands, Lusaka, Zambia</small>
            </p>
        </div>
    </div>
    
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css'>
    <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js'></script>
</body>
</html>";
?>
