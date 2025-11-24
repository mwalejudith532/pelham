<?php require_once 'includes/header.php'; ?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-lg border-0" style="border-radius: 16px;">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <div class="mb-3">
                            <i class="fas fa-user-plus fa-3x text-primary"></i>
                        </div>
                        <h3 class="text-secondary mb-2">Patient Registration</h3>
                        <p class="text-muted">Join Pelham Clinic for comprehensive healthcare management</p>
                    </div>

                    <?php
                    $errors = [];
                    $success = false;

                    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                        // Personal Information
                        $first_name = trim($_POST['first_name']);
                        $last_name = trim($_POST['last_name']);
                        $email = trim($_POST['email']);
                        $phone = trim($_POST['phone']);
                        $password = $_POST['password'];
                        $confirm_password = $_POST['confirm_password'];
                        $dob = $_POST['dob'];
                        $gender = $_POST['gender'];
                        $address = trim($_POST['address']);
                        
                        // Additional fields
                        $national_id = trim($_POST['national_id'] ?? '');
                        $marital_status = $_POST['marital_status'] ?? '';
                        $alt_phone = trim($_POST['alt_phone'] ?? '');
                        $emergency_name = trim($_POST['emergency_name'] ?? '');
                        $emergency_relationship = $_POST['emergency_relationship'] ?? '';
                        $emergency_phone = trim($_POST['emergency_phone'] ?? '');
                        $blood_type = $_POST['blood_type'] ?? '';
                        $occupation = trim($_POST['occupation'] ?? '');
                        $allergies = trim($_POST['allergies'] ?? '');
                        $current_medications = trim($_POST['current_medications'] ?? '');
                        $medical_history = trim($_POST['medical_history'] ?? '');
                        $terms_accepted = isset($_POST['terms_accepted']);

                        // Validation
                        if (empty($first_name)) $errors[] = "First name is required.";
                        if (empty($last_name)) $errors[] = "Last name is required.";
                        if (empty($email)) $errors[] = "Email is required.";
                        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
                        if (empty($phone)) $errors[] = "Phone number is required.";
                        if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
                        if ($password !== $confirm_password) $errors[] = "Passwords do not match.";
                        if (empty($dob)) $errors[] = "Date of birth is required.";
                        if (empty($gender)) $errors[] = "Gender is required.";
                        if (empty($address)) $errors[] = "Address is required.";
                        if (!$terms_accepted) $errors[] = "You must accept the terms and conditions.";
                        
                        // Validate date of birth (must be at least 1 year old and not in future)
                        if (!empty($dob)) {
                            $birth_date = new DateTime($dob);
                            $today = new DateTime();
                            $age = $today->diff($birth_date)->y;
                            if ($birth_date > $today) {
                                $errors[] = "Date of birth cannot be in the future.";
                            } elseif ($age > 120) {
                                $errors[] = "Please enter a valid date of birth.";
                            }
                        }

                        // Check if email already exists
                        if (empty($errors)) {
                            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                            $stmt->execute([$email]);
                            if ($stmt->fetch()) {
                                $errors[] = "Email address is already registered. Please use a different email.";
                            }
                        }

                        // If no errors, proceed with registration
                        if (empty($errors)) {
                            try {
                                $pdo->beginTransaction();

                                // Hash password
                                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                                // Generate unique Patient Number
                                $patient_number = null;
                                $attempts = 0;
                                while ($patient_number === null && $attempts < 10) {
                                    $stmt = $pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(patient_number, 2) AS UNSIGNED)), 0) + 1 FROM patients");
                                    $next_number = $stmt->fetchColumn();
                                    $temp_patient_number = 'P' . str_pad($next_number, 6, '0', STR_PAD_LEFT);
                                    
                                    // Check if this number already exists
                                    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE patient_number = ?");
                                    $check_stmt->execute([$temp_patient_number]);
                                    
                                    if ($check_stmt->fetchColumn() == 0) {
                                        $patient_number = $temp_patient_number;
                                    }
                                    $attempts++;
                                }
                                
                                if ($patient_number === null) {
                                    throw new Exception("Unable to generate unique patient number");
                                }

                                // Insert User
                                $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, 'patient', ?, ?, ?)");
                                $stmt->execute([$email, $password_hash, $first_name, $last_name, $phone]);
                                $user_id = $pdo->lastInsertId();

                                // Insert Patient with all fields
                                $stmt = $pdo->prepare("
                                    INSERT INTO patients (
                                        user_id, patient_number, date_of_birth, gender, address,
                                        national_id, marital_status, alt_phone, emergency_name,
                                        emergency_relationship, emergency_phone, blood_type, occupation,
                                        allergies, current_medications, medical_history
                                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                                ");
                                $stmt->execute([
                                    $user_id, $patient_number, $dob, $gender, $address,
                                    $national_id ?: null, $marital_status ?: null, $alt_phone ?: null, 
                                    $emergency_name ?: null, $emergency_relationship ?: null, 
                                    $emergency_phone ?: null, $blood_type ?: null, $occupation ?: null,
                                    $allergies ?: null, $current_medications ?: null, $medical_history ?: null
                                ]);

                                $pdo->commit();
                                // Redirect to login page after successful registration
                                header("Location: login.php?registered=1");
                                exit();
                            } catch (Exception $e) {
                                $pdo->rollBack();
                                $errors[] = "Registration failed. Please try again. Error: " . $e->getMessage();
                            }
                        }
                    }

                    // Display errors
                    if (!empty($errors)) {
                        echo '<div class="alert alert-danger"><ul class="mb-0">';
                        foreach ($errors as $error) {
                            echo '<li>' . htmlspecialchars($error) . '</li>';
                        }
                        echo '</ul></div>';
                    }
                    ?>

                    <form method="POST">
                        <!-- Personal Information -->
                        <h5 class="text-primary mb-3"><i class="fas fa-user"></i> Personal Information</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>First Name *</label>
                                <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Last Name *</label>
                                <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Date of Birth *</label>
                                <input type="date" name="dob" class="form-control" value="<?= htmlspecialchars($_POST['dob'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Gender *</label>
                                <select name="gender" class="form-select" required>
                                    <option value="">Select Gender</option>
                                    <option value="male" <?= ($_POST['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                                    <option value="female" <?= ($_POST['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                                    <option value="other" <?= ($_POST['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>National ID/Passport</label>
                                <input type="text" name="national_id" class="form-control" value="<?= htmlspecialchars($_POST['national_id'] ?? '') ?>" placeholder="e.g., 123456/78/9">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Marital Status</label>
                                <select name="marital_status" class="form-select">
                                    <option value="">Select Status</option>
                                    <option value="single" <?= ($_POST['marital_status'] ?? '') === 'single' ? 'selected' : '' ?>>Single</option>
                                    <option value="married" <?= ($_POST['marital_status'] ?? '') === 'married' ? 'selected' : '' ?>>Married</option>
                                    <option value="divorced" <?= ($_POST['marital_status'] ?? '') === 'divorced' ? 'selected' : '' ?>>Divorced</option>
                                    <option value="widowed" <?= ($_POST['marital_status'] ?? '') === 'widowed' ? 'selected' : '' ?>>Widowed</option>
                                </select>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <h5 class="text-primary mb-3 mt-4"><i class="fas fa-phone"></i> Contact Information</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Primary Phone *</label>
                                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder="e.g., 0979918045" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Alternative Phone</label>
                                <input type="text" name="alt_phone" class="form-control" value="<?= htmlspecialchars($_POST['alt_phone'] ?? '') ?>" placeholder="Optional">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label>Email Address *</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label>Physical Address *</label>
                            <textarea name="address" class="form-control" rows="2" required placeholder="House number, street, area, city"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                        </div>

                        <!-- Emergency Contact -->
                        <h5 class="text-primary mb-3 mt-4"><i class="fas fa-user-friends"></i> Emergency Contact</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Emergency Contact Name</label>
                                <input type="text" name="emergency_name" class="form-control" value="<?= htmlspecialchars($_POST['emergency_name'] ?? '') ?>" placeholder="Full name">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Relationship</label>
                                <select name="emergency_relationship" class="form-select">
                                    <option value="">Select Relationship</option>
                                    <option value="spouse" <?= ($_POST['emergency_relationship'] ?? '') === 'spouse' ? 'selected' : '' ?>>Spouse</option>
                                    <option value="parent" <?= ($_POST['emergency_relationship'] ?? '') === 'parent' ? 'selected' : '' ?>>Parent</option>
                                    <option value="child" <?= ($_POST['emergency_relationship'] ?? '') === 'child' ? 'selected' : '' ?>>Child</option>
                                    <option value="sibling" <?= ($_POST['emergency_relationship'] ?? '') === 'sibling' ? 'selected' : '' ?>>Sibling</option>
                                    <option value="friend" <?= ($_POST['emergency_relationship'] ?? '') === 'friend' ? 'selected' : '' ?>>Friend</option>
                                    <option value="other" <?= ($_POST['emergency_relationship'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label>Emergency Contact Phone</label>
                            <input type="text" name="emergency_phone" class="form-control" value="<?= htmlspecialchars($_POST['emergency_phone'] ?? '') ?>" placeholder="e.g., 0979918045">
                        </div>

                        <!-- Medical Information -->
                        <h5 class="text-primary mb-3 mt-4"><i class="fas fa-heartbeat"></i> Medical Information</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Blood Type</label>
                                <select name="blood_type" class="form-select">
                                    <option value="">Select Blood Type</option>
                                    <option value="A+" <?= ($_POST['blood_type'] ?? '') === 'A+' ? 'selected' : '' ?>>A+</option>
                                    <option value="A-" <?= ($_POST['blood_type'] ?? '') === 'A-' ? 'selected' : '' ?>>A-</option>
                                    <option value="B+" <?= ($_POST['blood_type'] ?? '') === 'B+' ? 'selected' : '' ?>>B+</option>
                                    <option value="B-" <?= ($_POST['blood_type'] ?? '') === 'B-' ? 'selected' : '' ?>>B-</option>
                                    <option value="AB+" <?= ($_POST['blood_type'] ?? '') === 'AB+' ? 'selected' : '' ?>>AB+</option>
                                    <option value="AB-" <?= ($_POST['blood_type'] ?? '') === 'AB-' ? 'selected' : '' ?>>AB-</option>
                                    <option value="O+" <?= ($_POST['blood_type'] ?? '') === 'O+' ? 'selected' : '' ?>>O+</option>
                                    <option value="O-" <?= ($_POST['blood_type'] ?? '') === 'O-' ? 'selected' : '' ?>>O-</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Occupation</label>
                                <input type="text" name="occupation" class="form-control" value="<?= htmlspecialchars($_POST['occupation'] ?? '') ?>" placeholder="e.g., Teacher, Engineer">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label>Known Allergies</label>
                            <textarea name="allergies" class="form-control" rows="2" placeholder="List any known allergies (medications, food, environmental)"><?= htmlspecialchars($_POST['allergies'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label>Current Medications</label>
                            <textarea name="current_medications" class="form-control" rows="2" placeholder="List any medications you are currently taking"><?= htmlspecialchars($_POST['current_medications'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label>Medical History</label>
                            <textarea name="medical_history" class="form-control" rows="2" placeholder="Brief summary of major medical conditions or surgeries"><?= htmlspecialchars($_POST['medical_history'] ?? '') ?></textarea>
                        </div>

                        <!-- Account Security -->
                        <h5 class="text-primary mb-3 mt-4"><i class="fas fa-lock"></i> Account Security</h5>
                        <div class="mb-3">
                            <label>Password (minimum 6 characters) *</label>
                            <input type="password" name="password" class="form-control" required>
                            <small class="text-muted">Use a strong password with letters, numbers, and symbols</small>
                        </div>
                        <div class="mb-3">
                            <label>Confirm Password *</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>

                        <!-- Terms and Conditions -->
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="terms_accepted" id="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="#" target="_blank">Terms and Conditions</a> and <a href="#" target="_blank">Privacy Policy</a> *
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-custom w-100 py-3">
                            <i class="fas fa-user-plus"></i> Register Patient Account
                        </button>
                        
                        <div class="text-center mt-3">
                            <p class="text-muted">Already have an account? <a href="login.php">Login here</a></p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Password confirmation validation
document.addEventListener('DOMContentLoaded', function() {
    const password = document.querySelector('input[name="password"]');
    const confirmPassword = document.querySelector('input[name="confirm_password"]');
    
    function validatePassword() {
        if (password.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity("Passwords don't match");
        } else {
            confirmPassword.setCustomValidity('');
        }
    }
    
    password.addEventListener('change', validatePassword);
    confirmPassword.addEventListener('keyup', validatePassword);
    
    // Phone number formatting (basic)
    const phoneInputs = document.querySelectorAll('input[name="phone"], input[name="alt_phone"], input[name="emergency_phone"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            // Remove non-digits
            let value = e.target.value.replace(/\D/g, '');
            // Format as needed (basic formatting)
            if (value.length > 0) {
                e.target.value = value;
            }
        });
    });
    
    // Age calculation from DOB
    const dobInput = document.querySelector('input[name="dob"]');
    if (dobInput) {
        dobInput.addEventListener('change', function() {
            const dob = new Date(this.value);
            const today = new Date();
            const age = Math.floor((today - dob) / (365.25 * 24 * 60 * 60 * 1000));
            
            if (age < 0) {
                this.setCustomValidity('Date of birth cannot be in the future');
            } else if (age > 120) {
                this.setCustomValidity('Please enter a valid date of birth');
            } else {
                this.setCustomValidity('');
            }
        });
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>